<?php
/**
 * The clinical record of a visit, for the endpoints in api/notes and api/items.
 *
 * Notes: one row per visit. Items: any number of rows per visit.
 * Both lists below map the names used in requests to database columns, in the
 * order in which the tables on screen show them.
 */

require_once __DIR__ . '/visits.php';

const NOTES = array(
    'complaints' => array('table' => 'complaints', 'fields' => array(
        'complaint' => 'Complaint', 'frequency' => 'Frequency', 'duration' => 'Duration',
    )),
    'vital_signs' => array('table' => 'vital_signs', 'fields' => array(
        'temp' => 'Temp', 'gcs' => 'GCS', 'pulse' => 'Pulse', 'resp' => 'Resp', 'bp_sys' => 'BP_sys', 'bp_dia' => 'BP_dia',
    )),
    'treatment_plan' => array('table' => 'treatment_plan', 'fields' => array(
        'plan' => 'Plan', 'advice' => 'Advice',
    )),
    'examination' => array('table' => 'examinations', 'fields' => array(
        'dental' => 'Dental', 'intra_oral' => 'Intra_oral', 'extra_oral' => 'extra_oral', 'findings' => 'dental_findings',
        'procedures' => 'dental_procedures', 'omfs' => 'OMFS', 'orthodontic' => 'Orthodontic',
    )),
    'social_history' => array('table' => 'soc_hist', 'fields' => array(
        'family' => 'Family', 'status' => 'soc', 'travel' => 'travel',
    )),
    'medical_history' => array('table' => 'med_hist', 'fields' => array(
        'medication' => 'Medication', 'allergies' => 'Allergies',
    )),
);

const ITEMS = array(
    'diagnosis' => array('table' => 'diagnosis', 'columns' => array('tooth', 'diagnosis', 'Comment')),
    'management' => array('table' => 'surgeries', 'columns' => array('tooth', 'surgery', 'price', 'Comment')),
    'prescription' => array('table' => 'prescription', 'columns' => array('medicine', 'mg', 'dose', 'Comment')),
);

/** The entry of NOTES or ITEMS that the request asks for. */
function requested_kind(array $kinds)
{
    $kind = in_text(input(), 'kind', 30);
    if (!isset($kinds[$kind])) {
        fail('Unknown part of the record.');
    }
    return $kinds[$kind] + array('kind' => $kind);
}

// Notes ----------------------------------------------------------------------------

/** Notes for all visits of a patient, oldest first; the visit id comes last. */
function show_notes()
{
    $user = require_role(ROLE_DENTIST);
    $note = requested_kind(NOTES);
    $patientId = in_id(input(), 'patientId', 'Patient');
    require_patient_access($user, $patientId);
    $list = 'n.`' . implode('`, n.`', $note['fields']) . '`';
    json_out(db_rows(
        "SELECT v.start, $list, v.id
         FROM `{$note['table']}` n JOIN visits v ON v.id = n.Visit_ID
         WHERE n.Patient_ID = ? ORDER BY v.id",
        array($patientId)
    ));
}

/** Save the note of a visit, replacing the previous one. */
function save_note()
{
    $user = require_role_post(ROLE_DENTIST);
    $note = requested_kind(NOTES);
    $visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));

    $values = array();
    foreach ($note['fields'] as $key => $column) {
        $values[$column] = in_text(input(), $key, 60000, $column);
    }
    if (implode('', $values) === '') {
        fail('There is nothing to save.');
    }

    $columns = array_keys($values);
    $updates = array();
    foreach ($columns as $column) {
        $updates[] = "`$column` = VALUES(`$column`)";
    }
    $sql = "INSERT INTO `{$note['table']}` (`Patient_ID`, `Visit_ID`, `" . implode('`, `', $columns) . '`)
            VALUES (?, ?' . str_repeat(', ?', count($columns)) . ')
            ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);
    // The patient comes from the visit, so a note can never be misfiled.
    $params = array_merge(array($visit['patientId'], $visit['id']), array_values($values));
    db_transaction(function () use ($sql, $params, $visit) {
        db_run($sql, $params);
        mark_done($visit['id']);
    });
    json_out(array('ok' => true));
}

// Items ----------------------------------------------------------------------------

/** Rows of a visit in the order they were added; the row id comes last. */
function show_items()
{
    $user = require_role(ROLE_DENTIST);
    $item = requested_kind(ITEMS);
    $visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));
    json_out(db_rows(
        'SELECT `' . implode('`, `', $item['columns']) . "`, id FROM `{$item['table']}` WHERE visitId = ? ORDER BY id",
        array($visit['id'])
    ));
}

/** Check the fields of a new row. Returns column => value. */
function item_values($kind, array $in)
{
    $comment = in_text($in, 'comment', 60000, 'Comment');
    if ($kind === 'diagnosis') {
        return array(
            'tooth' => in_text($in, 'tooth', 22, 'Tooth'),
            'diagnosis' => in_required($in, 'diagnosis', 512, 'Diagnosis'),
            'price' => 0.0,
            'Comment' => $comment,
        );
    }
    if ($kind === 'management') {
        return array(
            'tooth' => in_text($in, 'tooth', 512, 'Tooth'),
            'surgery' => in_required($in, 'management', 512, 'Management'),
            'price' => in_money($in, 'price', 'Price'),
            'Comment' => $comment,
        );
    }
    $mg = in_text($in, 'mg', 11, 'mg');
    // The column holds whole numbers. Never round a dose silently.
    if ($mg !== '' && filter_var($mg, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0, 'max_range' => 2147483647))) === false) {
        fail('mg must be a whole number. Put other strengths in the dose or comment.');
    }
    return array(
        'medicine' => in_required($in, 'medicine', 120, 'Medicine'),
        'mg' => (int) $mg,
        'dose' => in_text($in, 'dose', 200, 'Dose'),
        'Comment' => $comment,
    );
}

function add_item()
{
    $user = require_role_post(ROLE_DENTIST);
    $item = requested_kind(ITEMS);
    $values = item_values($item['kind'], input());
    $visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));
    $id = db_transaction(function () use ($item, $visit, $values) {
        $statement = db_run(
            "INSERT INTO `{$item['table']}` (`visitId`, `" . implode('`, `', array_keys($values)) . '`) VALUES (?' . str_repeat(', ?', count($values)) . ')',
            array_merge(array($visit['id']), array_values($values))
        );
        mark_done($visit['id']);
        return $statement->insert_id;
    });
    json_out(array('ok' => true, 'id' => $id));
}

/** Delete exactly one row, by id, from a visit the dentist may edit. */
function delete_item()
{
    $user = require_role_post(ROLE_DENTIST);
    $item = requested_kind(ITEMS);
    $id = in_id(input(), 'id', 'Row');
    $visitId = db_value("SELECT visitId FROM `{$item['table']}` WHERE id = ?", array($id));
    if ($visitId === null) {
        fail('This row was already deleted.', 404);
    }
    visit_for($user, $visitId);
    db_run("DELETE FROM `{$item['table']}` WHERE id = ?", array($id));
    json_out(array('ok' => true));
}

function clear_items()
{
    $user = require_role_post(ROLE_DENTIST);
    $item = requested_kind(ITEMS);
    $visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));
    db_run("DELETE FROM `{$item['table']}` WHERE visitId = ?", array($visit['id']));
    json_out(array('ok' => true));
}

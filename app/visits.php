<?php
/** Visits: who may see them, and how calendars show them. */

require_once __DIR__ . '/bootstrap.php';

// Access ----------------------------------------------------------------------------

/** Load a visit, making sure a dentist only reaches their own. */
function visit_for($user, $visitId)
{
    $visit = db_one('SELECT id, patientId, dentistId FROM visits WHERE id = ?', array($visitId));
    if (!$visit) {
        fail('This visit no longer exists.', 404);
    }
    if ($user['type'] === ROLE_DENTIST && (int) $visit['dentistId'] !== $user['id']) {
        fail('This visit belongs to another dentist.', 403);
    }
    return $visit;
}

/** A dentist may see the history of any patient who has a visit with them. */
function require_patient_access($user, $patientId)
{
    if ($user['type'] === ROLE_DENTIST
        && !db_value('SELECT 1 FROM visits WHERE patientId = ? AND dentistId = ? LIMIT 1', array($patientId, $user['id']))) {
        fail('This patient has no visits with you.', 403);
    }
}

// Calendar --------------------------------------------------------------------------

/**
 * Visits as calendar events. FullCalendar sends the range on screen as
 * start/end; without one, every matching visit is returned.
 */
function visit_events($where, array $params, $title)
{
    $start = isset($_POST['start']) ? parse_date(substr(in_text($_POST, 'start', 40), 0, 10)) : null;
    $end = isset($_POST['end']) ? parse_date(substr(in_text($_POST, 'end', 40), 0, 10)) : null;
    if ($start !== null && $end !== null) {
        $where .= ' AND v.start < ? AND (v.start >= ? OR v.end > ?)';
        array_push($params, $end, $start, $start);
    }
    $rows = db_all(
        "SELECT v.id, v.patientId, v.dentistId, v.start, v.end, v.done, v.payment, v.Comment,
                p.name AS patient, s.name AS dentist
         FROM visits v
         JOIN patients p ON p.id = v.patientId
         JOIN staff s ON s.id = v.dentistId
         WHERE $where
         ORDER BY v.id",
        $params
    );
    $events = array();
    foreach ($rows as $row) {
        $events[] = array(
            'id' => $row['id'],
            'title' => $title === 'both' ? $row['patient'] . " \u{b7} " . $row['dentist'] : $row[$title],
            'start' => $row['start'],
            // Older versions could store an end before the start.
            'end' => $row['end'] > $row['start'] ? $row['end'] : substr($row['start'], 0, 10) . ' 23:59:59',
            'patient' => $row['patient'],
            'dentist' => $row['dentistId'],
            'dentistName' => $row['dentist'],
            'done' => $row['done'],
            'payment' => $row['payment'],
            'comment' => $row['Comment'],
            'pid' => $row['patientId'],
        );
    }
    return $events;
}

/** Recording anything clinical means the visit has taken place. */
function mark_done($visitId)
{
    db_run('UPDATE visits SET done = 1 WHERE id = ?', array($visitId));
}

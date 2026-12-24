<?php
/** Visits of one patient. Dentists get those with them, including what was done. */
require __DIR__ . '/../../app/visits.php';

$user = require_role(ROLE_RECEPTIONIST, ROLE_DENTIST);
$patientId = in_id(input(), 'patientId', 'Patient');
if ($user['type'] === ROLE_RECEPTIONIST) {
    json_out(visit_events('v.patientId = ?', array($patientId), 'dentist'));
}

$events = visit_events('v.patientId = ? AND v.dentistId = ?', array($patientId, $user['id']), 'patient');
$surgeries = array();
$rows = db_all(
    'SELECT s.visitId, s.tooth, s.surgery, s.Comment AS comment
     FROM surgeries s JOIN visits v ON v.id = s.visitId
     WHERE v.patientId = ? AND v.dentistId = ? ORDER BY s.id',
    array($patientId, $user['id'])
);
foreach ($rows as $row) {
    $visitId = $row['visitId'];
    unset($row['visitId']);
    $surgeries[$visitId][] = $row;
}
foreach ($events as &$event) {
    $event['surgeries'] = isset($surgeries[$event['id']]) ? $surgeries[$event['id']] : array();
}
unset($event);
json_out($events);

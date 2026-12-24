<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role_post(ROLE_DENTIST);
$in = input();
$visit = visit_for($user, in_id($in, 'visitId', 'Visit'));
db_run(
    'DELETE FROM complaints WHERE Patient_ID = ? AND Visit_ID = ? AND Complaint = ?',
    array($visit['patientId'], $visit['id'], in_text($in, 'complaint'))
);
json_out(array('ok' => true));

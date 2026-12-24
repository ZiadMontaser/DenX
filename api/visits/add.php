<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role_post(ROLE_RECEPTIONIST, ROLE_DENTIST);
$in = input();
$patientId = in_id($in, 'patientId', 'Patient');
$dentistId = $user['type'] === ROLE_DENTIST ? $user['id'] : in_id($in, 'dentistId', 'Dentist');
list($start, $end) = in_visit_times($in);
$payment = in_money($in, 'payment', 'Entry fee');
$comment = in_text($in, 'comment', 60000, 'Comment');

require_patient_access($user, $patientId);
if (!db_value('SELECT 1 FROM patients WHERE id = ?', array($patientId))) {
    fail('This patient no longer exists.', 404);
}
if (!db_value('SELECT 1 FROM staff WHERE id = ? AND type = ? AND hidden = 0', array($dentistId, ROLE_DENTIST))) {
    fail('This dentist is not available.', 404);
}
$statement = db_run(
    'INSERT INTO visits (patientId, dentistId, `start`, `end`, done, payment, Comment) VALUES (?, ?, ?, ?, 0, ?, ?)',
    array($patientId, $dentistId, $start, $end, $payment, $comment)
);
json_out(array('ok' => true, 'id' => $statement->insert_id));

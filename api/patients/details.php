<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role(ROLE_DENTIST);
$patientId = in_id(input(), 'patientId', 'Patient');
require_patient_access($user, $patientId);
$patient = db_one(
    'SELECT id, name, ssn AS phone, sn AS ssn, sex, birthdate, address, nationality, Comment AS comment
     FROM patients WHERE id = ?',
    array($patientId)
);
if (!$patient) {
    fail('This patient no longer exists.', 404);
}
if ($patient['birthdate'] === '0000-00-00') {
    $patient['birthdate'] = '';
}
json_out($patient);

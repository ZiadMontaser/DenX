<?php
require __DIR__ . '/../../app/patients.php';

require_role_post(ROLE_RECEPTIONIST);
$in = input();
$id = in_id($in, 'id', 'Patient');
$fields = patient_fields($in);
save_patient(
    'UPDATE patients SET `' . implode('` = ?, `', array_keys($fields)) . '` = ? WHERE id = ?',
    array_merge(array_values($fields), array($id))
);
json_out(array('ok' => true));

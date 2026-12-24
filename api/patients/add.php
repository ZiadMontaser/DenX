<?php
require __DIR__ . '/../../app/patients.php';

require_role_post(ROLE_RECEPTIONIST);
$fields = patient_fields(input());
$statement = save_patient(
    'INSERT INTO patients (`' . implode('`, `', array_keys($fields)) . '`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    array_values($fields)
);
json_out($statement->insert_id);

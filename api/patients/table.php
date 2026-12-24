<?php
/** The searchable patient list. Dentists only find people who have a visit with them. */
require __DIR__ . '/../../app/tables.php';

$user = require_role(ROLE_ADMIN, ROLE_SUPER, ROLE_RECEPTIONIST, ROLE_DENTIST);
table_out(
    'patients',
    array('id', 'name', 'ssn', 'sex', 'birthdate', 'address', 'nationality', 'sn', 'Comment'),
    $user['type'] === ROLE_DENTIST ? 'id IN (SELECT patientId FROM visits WHERE dentistId = ' . (int) $user['id'] . ')' : null,
    array('birthdate' => 'blank_zero_date')
);

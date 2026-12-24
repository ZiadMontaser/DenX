<?php
require __DIR__ . '/../../app/tables.php';

require_role(ROLE_SUPER);
// Passwords are deliberately not part of this list.
table_out(
    'staff',
    array('id', 'name', 'type', 'sex', 'birthdate', 'address', 'nationality', 'phone', 'ssn', 'hidden'),
    'type <> ' . ROLE_ADMIN,
    array(
        'type' => function ($type) {
            $names = array(ROLE_RECEPTIONIST => 'receptionist', ROLE_DENTIST => 'dentist', ROLE_SUPER => 'super admin');
            return isset($names[(int) $type]) ? $names[(int) $type] : (string) $type;
        },
        'birthdate' => 'blank_zero_date',
        'hidden' => function ($hidden) {
            return $hidden ? 'blocked' : 'active';
        },
    )
);

<?php
require __DIR__ . '/../../app/staff.php';

require_role_post(ROLE_SUPER);
$in = input();
$type = in_id($in, 'type', 'Staff type');
if (!in_array($type, array(ROLE_RECEPTIONIST, ROLE_DENTIST), true)) {
    fail('Unknown staff type.');
}
$keys = array('name', 'sex', 'birthdate', 'address', 'nationality', 'phone', 'ssn');
$fields = staff_fields($in, array_combine($keys, $keys));
$id = create_staff($type, $fields, isset($in['password']) ? (string) $in['password'] : '');
json_out(array('ok' => true, 'id' => $id));

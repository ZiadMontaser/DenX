<?php
require __DIR__ . '/../../app/staff.php';

require_role_post(ROLE_SUPER);
$in = input();
$id = in_id($in, 'id', 'Staff member');
if (!db_value('SELECT 1 FROM staff WHERE id = ? AND type <> ?', array($id, ROLE_ADMIN))) {
    fail('This staff member no longer exists.', 404);
}
$keys = array('name', 'sex', 'birthdate', 'address', 'nationality', 'phone', 'ssn');
$fields = staff_fields($in, array_combine($keys, $keys));
require_free_name($fields['name'], $id);

// An empty password box means "keep the current password".
$password = isset($in['password']) ? (string) $in['password'] : '';
if ($password !== '') {
    $fields['password'] = password_hash(check_new_password($password), PASSWORD_DEFAULT);
}
db_run(
    'UPDATE staff SET `' . implode('` = ?, `', array_keys($fields)) . '` = ? WHERE id = ?',
    array_merge(array_values($fields), array($id))
);
json_out(array('ok' => true));

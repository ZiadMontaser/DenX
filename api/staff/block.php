<?php
/** Block or unblock an account; a blocked person is signed out at once. */
require __DIR__ . '/../../app/staff.php';

$user = require_role_post(ROLE_SUPER);
$id = in_id(input(), 'id', 'Staff member');
$blocked = in_required(input(), 'blocked', 1, 'Blocked') === '1';
if ($blocked && $id === $user['id']) {
    fail('You cannot block your own account.');
}
db_run('UPDATE staff SET hidden = ? WHERE id = ? AND type <> ?', array($blocked ? 1 : 0, $id, ROLE_ADMIN));
json_out(array('ok' => true));

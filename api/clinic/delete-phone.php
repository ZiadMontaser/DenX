<?php
require __DIR__ . '/../../app/bootstrap.php';

require_role_post(ROLE_SUPER);
db_run('DELETE FROM phones WHERE id = ?', array(in_id(input(), 'id', 'Phone')));
json_out(array('ok' => true));

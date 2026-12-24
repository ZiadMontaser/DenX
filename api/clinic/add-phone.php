<?php
require __DIR__ . '/../../app/bootstrap.php';

require_role_post(ROLE_SUPER);
$in = input();
db_run('INSERT INTO phones (phone, description) VALUES (?, ?)', array(
    in_required($in, 'phone', 60, 'Phone'),
    in_text($in, 'description', 1000, 'Description'),
));
json_out(array('ok' => true));

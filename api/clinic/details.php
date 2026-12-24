<?php
require __DIR__ . '/../../app/bootstrap.php';

require_role(ROLE_SUPER);
json_out(db_one('SELECT cr, code, box, name FROM fd LIMIT 1') ?: array('cr' => '', 'code' => '', 'box' => '', 'name' => ''));

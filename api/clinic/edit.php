<?php
require __DIR__ . '/../../app/bootstrap.php';

require_role_post(ROLE_SUPER);
$in = input();
$values = array();
foreach (array('cr', 'code', 'box', 'name') as $key) {
    $values[] = in_text($in, $key, 1000);
}
if (db_value('SELECT COUNT(*) FROM fd')) {
    db_run('UPDATE fd SET cr = ?, code = ?, box = ?, name = ?', $values);
} else {
    db_run('INSERT INTO fd (cr, code, box, name) VALUES (?, ?, ?, ?)', $values);
}
json_out(array('ok' => true));

<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role_post(ROLE_RECEPTIONIST);
$visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));
db_transaction(function () use ($visit) {
    // Databases created by older versions may lack the cascading constraints.
    foreach (array('diagnosis', 'surgeries', 'prescription') as $table) {
        db_run("DELETE FROM `$table` WHERE visitId = ?", array($visit['id']));
    }
    db_run('DELETE FROM visits WHERE id = ?', array($visit['id']));
});
json_out(array('ok' => true));

<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role(ROLE_RECEPTIONIST, ROLE_DENTIST);
$visit = visit_for($user, in_id(input(), 'visitId', 'Visit'));
json_out(db_value(
    'SELECT (SELECT IFNULL(SUM(price), 0) FROM diagnosis WHERE visitId = ?)
          + (SELECT IFNULL(SUM(price), 0) FROM surgeries WHERE visitId = ?)',
    array($visit['id'], $visit['id'])
));

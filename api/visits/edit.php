<?php
require __DIR__ . '/../../app/visits.php';

$user = require_role_post(ROLE_RECEPTIONIST, ROLE_DENTIST);
$in = input();
$visit = visit_for($user, in_id($in, 'visitId', 'Visit'));
list($start, $end) = in_visit_times($in);
$sql = 'UPDATE visits SET `start` = ?, `end` = ?, Comment = ?';
$params = array($start, $end, in_text($in, 'comment', 60000, 'Comment'));
// The entry fee is the receptionist's to change; dentists only see it.
if ($user['type'] === ROLE_RECEPTIONIST) {
    $sql .= ', payment = ?';
    $params[] = in_money($in, 'payment', 'Entry fee');
}
$params[] = $visit['id'];
db_run($sql . ' WHERE id = ?', $params);
json_out(array('ok' => true));

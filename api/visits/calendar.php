<?php
/** Visits for the calendars. Dentists get their own; reception all, or those of one dentist. */
require __DIR__ . '/../../app/visits.php';

$user = require_role(ROLE_RECEPTIONIST, ROLE_DENTIST);
if ($user['type'] === ROLE_DENTIST) {
    $dentistId = $user['id']; // whatever the request says
} elseif (isset(input()['dentistId'])) {
    $dentistId = in_id(input(), 'dentistId', 'Dentist');
} else {
    json_out(visit_events('1 = 1', array(), 'both'));
}
json_out(visit_events('v.dentistId = ?', array($dentistId), 'patient'));

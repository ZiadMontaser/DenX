<?php
require __DIR__ . '/../../app/reports.php';

require_role(ROLE_ADMIN, ROLE_SUPER);
list($start, $end) = in_date_range($_GET);

$labels = array();
$counts = array();
foreach (nationality_groups() as $nationalityName => $nationality) {
    foreach (array('Male', 'Female') as $sex) {
        foreach (age_groups() as $ageName => $age) {
            $labels[] = "$nationalityName $sex $ageName";
            $counts[] = count_if("$nationality AND p.sex = '$sex' AND $age");
        }
    }
}
$rows = db_rows(
    'SELECT ' . implode(', ', $counts) . '
     FROM visits v JOIN patients p ON p.id = v.patientId
     WHERE v.start >= ? AND v.end <= ?',
    array($start, $end)
);
$report = array(array('From ' . substr($start, 0, 10) . ' to ' . substr($end, 0, 10), ''));
foreach ($labels as $i => $label) {
    $report[] = array($label, $rows[0][$i]);
}
json_out($report);

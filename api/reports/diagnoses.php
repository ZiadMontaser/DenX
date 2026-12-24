<?php
require __DIR__ . '/../../app/reports.php';

require_role(ROLE_ADMIN, ROLE_SUPER);
list($start, $end) = in_date_range($_GET);

// Each row: diagnosis, then Omani and Non-Omani counts for every age group.
$counts = array();
foreach (nationality_groups() as $nationality) {
    foreach (age_groups() as $age) {
        $counts[] = count_if("$nationality AND $age");
    }
}
json_out(db_rows(
    'SELECT d.diagnosis, ' . implode(', ', $counts) . '
     FROM diagnosis d
     JOIN visits v ON v.id = d.visitId
     JOIN patients p ON p.id = v.patientId
     WHERE v.start >= ? AND v.end <= ?
     GROUP BY d.diagnosis
     ORDER BY COUNT(*) DESC, d.diagnosis',
    array($start, $end)
));

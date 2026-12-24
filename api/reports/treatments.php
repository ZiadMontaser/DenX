<?php
require __DIR__ . '/../../app/reports.php';

require_role(ROLE_ADMIN, ROLE_SUPER);
list($start, $end) = in_date_range($_GET);
json_out(db_rows(
    'SELECT s.surgery, COUNT(*)
     FROM surgeries s JOIN visits v ON v.id = s.visitId
     WHERE v.start >= ? AND v.end <= ?
     GROUP BY s.surgery
     ORDER BY COUNT(*) DESC, s.surgery',
    array($start, $end)
));

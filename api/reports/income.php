<?php
require __DIR__ . '/../../app/bootstrap.php';

require_role(ROLE_SUPER);
list($start, $end) = in_date_range(input());
json_out(db_value(
    'SELECT (SELECT IFNULL(SUM(s.price), 0) FROM visits v JOIN surgeries s ON s.visitId = v.id
             WHERE v.start >= ? AND v.end <= ?)
          + (SELECT IFNULL(SUM(payment), 0) FROM visits WHERE start >= ? AND end <= ?)',
    array($start, $end, $start, $end)
));

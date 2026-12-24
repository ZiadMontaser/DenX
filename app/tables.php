<?php
/** Server-side processing for the searchable tables (DataTables). */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/vendor/ssp.class.php';

/** Answer a DataTables request. $columns lists database columns in order. */
function table_out($table, array $columns, $where = null, array $formatters = array())
{
    $spec = array();
    foreach ($columns as $index => $column) {
        $spec[$index] = array('db' => $column, 'dt' => $index);
        if (isset($formatters[$column])) {
            $spec[$index]['formatter'] = $formatters[$column];
        }
    }
    json_out(SSP::complex($_GET, db_pdo(), $table, 'id', $spec, null, $where));
}

function blank_zero_date($date)
{
    return $date === '0000-00-00' ? '' : $date;
}

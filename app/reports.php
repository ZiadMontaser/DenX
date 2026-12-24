<?php
/** Shared by the diagnosis and visits reports. */

require_once __DIR__ . '/bootstrap.php';

/**
 * SQL conditions for the reported age groups, by age today. People whose
 * birthdate is unknown are counted in 15-59.
 */
function age_groups()
{
    $days = 'DATEDIFF(NOW(), p.birthdate)';
    return array(
        '0-4' => "$days < 5 * 365",
        '5-14' => "$days >= 5 * 365 AND $days < 15 * 365",
        '15-59' => "(($days >= 15 * 365 AND $days < 60 * 365) OR p.birthdate = '0000-00-00')",
        '60+' => "$days >= 60 * 365",
    );
}

function nationality_groups()
{
    return array('Omani' => "p.nationality = 'omani'", 'Non-Omani' => "p.nationality <> 'omani'");
}

function count_if($condition)
{
    return "CAST(IFNULL(SUM(CASE WHEN $condition THEN 1 ELSE 0 END), 0) AS SIGNED)";
}

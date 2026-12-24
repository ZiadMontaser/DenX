<?php
/** Patient fields shared by the add and edit endpoints. */

require_once __DIR__ . '/bootstrap.php';

/** Note the historical column names: `ssn` is the phone, `sn` is the SSN. */
function patient_fields(array $in)
{
    return array(
        'name' => in_required($in, 'name', 200, 'Patient name'),
        'ssn' => in_required($in, 'phone', 20, 'Patient phone'),
        'Comment' => in_text($in, 'comment', 60000, 'Comment'),
        'sex' => in_text($in, 'sex', 22, 'Sex'),
        'birthdate' => in_birthdate($in, 'birthdate'),
        'address' => in_text($in, 'address', 512, 'Address'),
        'nationality' => in_text($in, 'nationality', 120, 'Nationality'),
        'sn' => in_text($in, 'ssn', 60, 'SSN'),
    );
}

function save_patient($sql, array $params)
{
    try {
        return db_run($sql, $params);
    } catch (mysqli_sql_exception $e) {
        if (is_duplicate_key($e)) {
            fail('Another patient is already registered with this phone number.', 409);
        }
        throw $e;
    }
}

<?php
/** Suggestions while typing: the official codes, and what the clinic typed before. */
require __DIR__ . '/../app/bootstrap.php';

/** Lines of a code list, whatever line endings the file has. */
function code_list($file)
{
    return array_filter(array_map('trim', file(__DIR__ . '/../app/data/' . $file)), 'strlen');
}

function used_values($table, $column)
{
    return array_column(db_rows("SELECT DISTINCT `$column` FROM `$table` WHERE `$column` <> '' ORDER BY `$column`"), 0);
}

require_role(ROLE_DENTIST);
switch (in_text(input(), 'for', 20)) {
    case 'medicine':
        $values = used_values('prescription', 'medicine');
        break;
    case 'diagnosis':
        $values = array_merge(code_list('dental_diagnosis_codes.txt'), used_values('diagnosis', 'diagnosis'));
        break;
    case 'management':
        // Skip values starting with D: those are (older spellings of) the CDT codes.
        $typed = array_filter(used_values('surgeries', 'surgery'), function ($name) {
            return $name[0] !== 'D';
        });
        $values = array_merge(code_list('cdt_codes.txt'), $typed);
        break;
    case 'tooth':
        $values = array_merge(used_values('surgeries', 'tooth'), used_values('diagnosis', 'tooth'));
        break;
    default:
        fail('Unknown kind of suggestion.');
}

// Without repeats, ignoring case and spaces.
$list = array();
foreach ($values as $value) {
    $key = str_replace(' ', '', strtolower($value));
    if (!isset($list["k$key"])) {
        $list["k$key"] = $value;
    }
}
json_out(array_values($list));

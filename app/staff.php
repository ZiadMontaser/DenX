<?php
/** Staff accounts and passwords. */

require_once __DIR__ . '/bootstrap.php';

const MIN_PASSWORD_LENGTH = 6;

function is_password_hash($stored)
{
    return !empty(password_get_info($stored)['algo']);
}

/**
 * Check a password. Older versions stored passwords as plain text and compared
 * them ignoring case, so those are still accepted that way once; the caller
 * then replaces them with a hash of what the person typed.
 */
function password_matches($typed, $stored)
{
    if (is_password_hash($stored)) {
        return password_verify($typed, $stored);
    }
    return $stored !== '' && hash_equals(strtolower(rtrim($stored)), strtolower(rtrim($typed)));
}

function set_password($staffId, $password)
{
    db_run('UPDATE staff SET password = ? WHERE id = ?', array(password_hash($password, PASSWORD_DEFAULT), $staffId));
}

function check_new_password($password)
{
    if (text_length($password) < MIN_PASSWORD_LENGTH) {
        fail('The password must have at least ' . MIN_PASSWORD_LENGTH . ' characters.');
    }
    return $password;
}

/** Return the staff row for a correct name and password, else null. */
function sign_in($name, $password)
{
    $rows = db_all('SELECT id, type, name, password, hidden FROM staff WHERE name = ?', array($name));
    foreach ($rows as $row) {
        if (password_matches($password, $row['password'])) {
            if (!is_password_hash($row['password']) || password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                set_password($row['id'], $password);
            }
            return $row;
        }
    }
    return null;
}

function staff_fields(array $in, array $keys)
{
    return array(
        'name' => in_required($in, $keys['name'], 200, 'Name'),
        'sex' => in_text($in, $keys['sex'], 22, 'Sex'),
        'birthdate' => in_birthdate($in, $keys['birthdate']),
        'address' => in_text($in, $keys['address'], 512, 'Address'),
        'nationality' => in_text($in, $keys['nationality'], 120, 'Nationality'),
        'phone' => in_text($in, $keys['phone'], 60, 'Phone'),
        'ssn' => in_text($in, $keys['ssn'], 60, 'Passport no.'),
    );
}

/** People sign in by name, so two accounts must not share one. */
function require_free_name($name, $exceptId = 0)
{
    if (db_value('SELECT 1 FROM staff WHERE name = ? AND id <> ?', array($name, $exceptId))) {
        fail('This username already exists.', 409);
    }
}

function create_staff($type, array $fields, $password)
{
    require_free_name($fields['name']);
    check_new_password($password);
    $tables = array(
        ROLE_ADMIN => 'admins', ROLE_SUPER => 'admins',
        ROLE_RECEPTIONIST => 'receptionists', ROLE_DENTIST => 'dentists',
    );
    $fields['type'] = $type;
    $fields['password'] = password_hash($password, PASSWORD_DEFAULT);
    return db_transaction(function () use ($fields, $tables, $type) {
        $id = db_run(
            'INSERT INTO staff (`' . implode('`, `', array_keys($fields)) . '`) VALUES (?' . str_repeat(', ?', count($fields) - 1) . ')',
            array_values($fields)
        )->insert_id;
        db_run("INSERT INTO `{$tables[$type]}` (id) VALUES (?)", array($id));
        return $id;
    });
}

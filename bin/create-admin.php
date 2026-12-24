<?php
/**
 * Create a super admin, or reset the password of an existing staff member.
 *
 *   php bin/create-admin.php            asks for a name and a password
 *   php bin/create-admin.php <name>     asks for the password only
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/staff.php';

function ask($question)
{
    echo $question;
    $line = fgets(STDIN);
    return $line === false ? '' : rtrim($line, "\r\n");
}

$name = isset($argv[1]) ? trim($argv[1]) : trim(ask('Username: '));
if ($name === '') {
    fail('A username is required.');
}
$existing = db_one('SELECT id FROM staff WHERE name = ?', array($name));
echo $existing ? "$name exists: this will replace the password.\n" : "Creating super admin $name.\n";
$password = check_new_password(ask('Password: '));

if ($existing) {
    set_password($existing['id'], $password);
    echo "Password changed.\n";
} else {
    create_staff(ROLE_SUPER, array('name' => $name), $password);
    echo "Done. You can now log in as $name.\n";
}

<?php
/**
 * Bring an existing database up to date. Safe to run more than once.
 *
 *   php bin/migrate.php
 *   php bin/migrate.php --hash-passwords
 *
 * Passwords stored as plain text by older versions are normally replaced by a
 * hash when each person next logs in. --hash-passwords replaces all of them now.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/schema.php';
require __DIR__ . '/../app/staff.php';

// The old pages answered without a login: they must not stay on the server.
$old = array_filter(array('connect-mysql.php', 'load-all.php', 'patients.php', 'ssp.class.php'), function ($file) {
    return file_exists(__DIR__ . "/../$file");
});
if ($old) {
    echo 'WARNING: files of an older version are still here (' . implode(', ', $old) . ").\n"
        . "They give access without a password. Install into an empty folder, see README.md.\n\n";
}

$changes = denx_migrate();
foreach ($changes as $change) {
    echo "$change\n";
}
echo $changes ? "Database updated.\n" : "Database is already up to date.\n";

$plain = array_filter(db_all('SELECT id, password FROM staff'), function ($row) {
    return $row['password'] !== '' && !is_password_hash($row['password']);
});
if (in_array('--hash-passwords', $argv, true)) {
    foreach ($plain as $row) {
        set_password($row['id'], $row['password']);
    }
    echo count($plain) . " plain-text password(s) hashed.\n";
} elseif ($plain) {
    echo count($plain) . " password(s) are still plain text; they are hashed at the next login, or now with --hash-passwords.\n";
}

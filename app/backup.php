<?php
/** Database backup and restore through the mysql command-line tools. */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/schema.php';

function mysql_tool($name)
{
    $exe = $name . (DIRECTORY_SEPARATOR === '\\' ? '.exe' : '');
    if (config('mysql_bin') !== '') {
        return rtrim(config('mysql_bin'), '/\\') . DIRECTORY_SEPARATOR . $exe;
    }
    // XAMPP: xampp/htdocs/DenX/lib -> xampp/mysql/bin
    $xampp = __DIR__ . '/../../../mysql/bin/' . $exe;
    return is_file($xampp) ? realpath($xampp) : $exe;
}

function backup_dir()
{
    $dir = config('backup_dir') !== '' ? rtrim(config('backup_dir'), '/\\') : __DIR__ . '/../backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
        throw new RuntimeException("Cannot create the backup folder $dir");
    }
    // Backups contain every patient record: keep the web server from serving them.
    if (!is_file("$dir/.htaccess")) {
        file_put_contents("$dir/.htaccess", "Require all denied\n");
    }
    return $dir;
}

/**
 * Run mysql or mysqldump with input and output connected to files. The password
 * goes through a private temporary file, not the command line, where other
 * users of the computer could read it.
 */
function run_mysql_tool($name, array $arguments, $inputFile, $outputFile)
{
    $quote = function ($value) {
        return '"' . addcslashes($value, "\\\"") . '"';
    };
    $options = tempnam(sys_get_temp_dir(), 'denx');
    $errors = tempnam(sys_get_temp_dir(), 'denx');
    chmod($options, 0600);
    file_put_contents($options, "[client]\nhost=" . $quote(config('db_host')) . "\nuser=" . $quote(config('db_user'))
        . "\npassword=" . $quote(config('db_pass'))
        // Newer clients refuse servers without a certificate; PHP connects to
        // the same server without one. "loose" = ignored where unknown.
        . "\nloose-ssl-verify-server-cert=0\n");
    try {
        $command = escapeshellarg(mysql_tool($name)) . ' ' . escapeshellarg('--defaults-extra-file=' . $options);
        foreach ($arguments as $argument) {
            $command .= ' ' . escapeshellarg($argument);
        }
        $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $process = proc_open($command, array(
            0 => array('file', $inputFile ?: $null, 'r'),
            1 => array('file', $outputFile ?: $null, 'w'),
            2 => array('file', $errors, 'w'),
        ), $pipes, null, null, array('bypass_shell' => true));
        $status = is_resource($process) ? proc_close($process) : -1;
        if ($status !== 0) {
            throw new RuntimeException("$name failed with status $status: " . trim((string) file_get_contents($errors)));
        }
    } finally {
        unlink($options);
        unlink($errors);
    }
}

/** Write a complete backup to the backup folder and return its path. */
function create_backup($prefix)
{
    $file = backup_dir() . '/' . $prefix . '-' . date('Y-m-d-His') . '.sql';
    try {
        run_mysql_tool('mysqldump', array('--single-transaction', config('db_name')), null, $file);
        if (filesize($file) === 0) {
            throw new RuntimeException('mysqldump produced an empty file');
        }
    } catch (Exception $e) {
        if (is_file($file)) {
            unlink($file);
        }
        throw $e;
    }
    return $file;
}

/** Reject anything that is clearly not a complete backup of this application. */
function check_backup_file($file)
{
    $needed = array('patients' => true, 'visits' => true, 'staff' => true);
    $handle = fopen($file, 'rb');
    while ($needed && ($line = fgets($handle)) !== false) {
        if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?`(\w+)`/', $line, $m)) {
            unset($needed[$m[1]]);
        }
    }
    fclose($handle);
    if ($needed) {
        fail('This file is not a DenX backup. Nothing was changed.');
    }
}

/**
 * Replace the database with a backup. The current data is saved first, and the
 * result is upgraded in case the backup came from an older version.
 */
function restore_backup($file)
{
    check_backup_file($file);
    $safety = create_backup('before-restore');
    try {
        run_mysql_tool('mysql', array(config('db_name')), $file, null);
        denx_migrate();
    } catch (Exception $e) {
        error_log('DenX: restore failed: ' . $e->getMessage());
        try {
            run_mysql_tool('mysql', array(config('db_name')), $safety, null);
        } catch (Exception $again) {
            error_log('DenX: could not put the previous data back: ' . $again->getMessage());
            fail('The restore failed and the database may be incomplete. The previous data is saved in ' . basename($safety) . '.', 500);
        }
        fail('The restore failed. The previous data was put back.', 500);
    }
    return $safety;
}

<?php
/**
 * Shared foundation: configuration, database, sessions, permissions, input
 * validation and JSON responses. Every PHP entry point includes this file.
 *
 * Written for PHP 7.2 and later (the version XAMPP shipped with this app).
 */

const ROLE_ADMIN = 1;
const ROLE_RECEPTIONIST = 2;
const ROLE_DENTIST = 3;
const ROLE_SUPER = 4;

/** An error that is safe to show to the person using the app. */
class ApiError extends Exception
{
}

// Configuration ---------------------------------------------------------------

function config($key)
{
    static $config = null;
    if ($config === null) {
        $config = array(
            'db_host' => 'localhost', 'db_user' => 'root', 'db_pass' => '', 'db_name' => 'denx',
            'db_charset' => '', 'mysql_bin' => '', 'backup_dir' => '',
        );
        $file = __DIR__ . '/../config/config.php';
        if (is_file($file)) {
            $config = array_merge($config, require $file);
        }
        // Environment variables win (DENX_DB_HOST, DENX_DB_PASS, ...).
        foreach ($config as $name => $value) {
            $env = getenv('DENX_' . strtoupper($name));
            if ($env !== false) {
                $config[$name] = $env;
            }
        }
    }
    return $config[$key];
}

// Errors ------------------------------------------------------------------------

/** Log the real problem, show a short message. Never leaks SQL or paths. */
function handle_exception($e)
{
    $status = 500;
    $message = 'Something went wrong. Please try again.';
    if ($e instanceof ApiError) {
        $status = $e->getCode() ?: 400;
        $message = $e->getMessage();
    } else {
        error_log('DenX: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, ($e instanceof ApiError ? $message : $e->getMessage()) . "\n");
        exit(1);
    }
    if (defined('DENX_PAGE')) {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<p>' . h($message) . '</p>';
        exit;
    }
    json_out(array('error' => $message), $status);
}
set_exception_handler('handle_exception');

function fail($message, $status = 400)
{
    throw new ApiError($message, $status);
}

function json_out($data, $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    // One badly encoded name must not blank out a whole list.
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Database ------------------------------------------------------------------------

/**
 * Session SQL mode, pinned so every machine behaves the same whatever its
 * my.ini says. Existing data uses 0000-00-00 for "birthdate unknown", which the
 * stricter modes reject.
 */
const DENX_SQL_MODE = "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'";

function db()
{
    static $db = null;
    if ($db === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $db = new mysqli(config('db_host'), config('db_user'), config('db_pass'), config('db_name'));
        } catch (mysqli_sql_exception $e) {
            error_log('DenX: cannot connect to the database: ' . $e->getMessage());
            fail('Cannot connect to the database. Check config/config.php and that MySQL is running.', 503);
        }
        if (config('db_charset') !== '') {
            $db->set_charset(config('db_charset'));
        }
        $db->query(DENX_SQL_MODE);
    }
    return $db;
}

/** Run a prepared statement. Values always go in $params, never in $sql. */
function db_run($sql, array $params = array())
{
    $statement = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
        }
        $statement->bind_param($types, ...array_values($params));
    }
    $statement->execute();
    return $statement;
}

function db_all($sql, array $params = array())
{
    return db_run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Rows as plain numbered arrays, the shape DataTables expects. */
function db_rows($sql, array $params = array())
{
    return db_run($sql, $params)->get_result()->fetch_all(MYSQLI_NUM);
}

function db_one($sql, array $params = array())
{
    return db_run($sql, $params)->get_result()->fetch_assoc();
}

function db_value($sql, array $params = array())
{
    $row = db_run($sql, $params)->get_result()->fetch_row();
    return $row ? $row[0] : null;
}

/** Run $work in a transaction: either all of its writes happen or none do. */
function db_transaction($work)
{
    db()->begin_transaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
}

function is_duplicate_key($e)
{
    return $e instanceof mysqli_sql_exception && $e->getCode() === 1062;
}

/** Connection for app/vendor/ssp.class.php, which works with PDO. */
function db_pdo()
{
    $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . config('db_name');
    if (config('db_charset') !== '') {
        $dsn .= ';charset=' . config('db_charset');
    }
    try {
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    } catch (PDOException $e) {
        error_log('DenX: cannot connect to the database: ' . $e->getMessage());
        fail('Cannot connect to the database. Check config/config.php and that MySQL is running.', 503);
    }
    $pdo->exec(DENX_SQL_MODE);
    return $pdo;
}

// Sessions and permissions ------------------------------------------------------------

function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Keep people signed in for a working day.
    ini_set('session.gc_maxlifetime', '43200');
    ini_set('session.use_strict_mode', '1');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array('path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'));
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
    }
    session_name('DENXSESSID');
    session_start();
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid()
{
    $sent = '';
    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'];
    } elseif (isset($_POST['csrf']) && is_string($_POST['csrf'])) {
        $sent = $_POST['csrf'];
    }
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/** The signed-in staff member, or null. Blocking an account applies at once. */
function current_user()
{
    static $user = false;
    if ($user === false) {
        start_session();
        $user = null;
        if (!empty($_SESSION['id'])) {
            $row = db_one('SELECT id, type, name, hidden FROM staff WHERE id = ?', array((int) $_SESSION['id']));
            if ($row && !$row['hidden']) {
                $user = array('id' => (int) $row['id'], 'type' => (int) $row['type'], 'name' => $row['name']);
            }
        }
    }
    return $user;
}

/** Guard for data endpoints. Lets the given roles through, stops all others. */
function require_role(...$roles)
{
    $user = current_user();
    if (!$user) {
        fail('Your session has ended. Please log in again.', 401);
    }
    if (!in_array($user['type'], $roles, true)) {
        fail('You do not have permission to do that.', 403);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
        fail('This page is out of date. Please reload it and try again.', 403);
    }
    // Release the session lock so parallel requests do not queue behind it.
    session_write_close();
    return $user;
}

/** Same, for endpoints that change data: these must also be POST. */
function require_role_post(...$roles)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        fail('Use POST.', 405);
    }
    return require_role(...$roles);
}

function home_page($type)
{
    $pages = array(
        ROLE_ADMIN => 'admin.php',
        ROLE_RECEPTIONIST => 'receptionist.php',
        ROLE_DENTIST => 'dentist.php',
        ROLE_SUPER => 'admin_super.php',
    );
    return isset($pages[$type]) ? $pages[$type] : 'login.php';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Guard for full pages: sends people to the login page or their own page. */
function require_page($role)
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    if ($user['type'] !== $role) {
        redirect(home_page($user['type']));
    }
    csrf_token();
    page_headers();
    return $user;
}

function page_headers()
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

/** URL of one of our own files, versioned so browsers pick up new releases. */
function asset($path)
{
    return $path . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

// Input ----------------------------------------------------------------------------------

/** Fields sent with the request. */
function input()
{
    return $_POST;
}

function text_length($text)
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

/** Text field. Fails instead of letting the database cut the end off. */
function in_text(array $in, $key, $max = 60000, $label = null)
{
    $value = isset($in[$key]) && is_scalar($in[$key]) ? trim((string) $in[$key]) : '';
    if (text_length($value) > $max) {
        fail(($label ?: ucfirst($key)) . " is too long (at most $max characters).");
    }
    return $value;
}

function in_required(array $in, $key, $max, $label)
{
    $value = in_text($in, $key, $max, $label);
    if ($value === '') {
        fail("$label is required.");
    }
    return $value;
}

function in_id(array $in, $key, $label)
{
    $id = isset($in[$key]) ? filter_var($in[$key], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
    if ($id === false) {
        fail("$label is missing.");
    }
    return $id;
}

/** Amount of money; empty means 0. */
function in_money(array $in, $key, $label)
{
    $value = in_text($in, $key, 30, $label);
    if ($value === '') {
        return 0.0;
    }
    if (!is_numeric($value) || $value < 0 || $value > 1e9) {
        fail("$label must be a positive number.");
    }
    return (float) $value;
}

function parse_date($value)
{
    if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
}

/** Birthdate. Unknown is allowed and stored as 0000-00-00, as it always was. */
function in_birthdate(array $in, $key)
{
    $value = in_text($in, $key, 20, 'Birthdate');
    if ($value === '' || $value === 'yyyy-mm-dd' || $value === '0000-00-00') {
        return '0000-00-00';
    }
    $date = parse_date($value);
    if ($date === null) {
        fail('Birthdate must look like 1990-12-31.');
    }
    return $date;
}

/** Report range from start/end, as full-day bounds. */
function in_date_range(array $in)
{
    $start = parse_date(in_text($in, 'start', 20));
    $end = parse_date(in_text($in, 'end', 20));
    if ($start === null || $end === null) {
        fail('Please choose a start date and an end date.');
    }
    return array("$start 00:00:00", "$end 23:59:59");
}

/**
 * Visit times. A visit without a usable end time runs to the end of its day;
 * the calendar cannot display visits that end before they start.
 */
function in_visit_times(array $in)
{
    $parts = preg_split('/[ T]+/', in_text($in, 'start', 30));
    $date = parse_date($parts[0]);
    $time = isset($parts[1]) ? $parts[1] : '';
    if ($date === null || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
        fail('Please choose a valid visit date and start time.');
    }
    $start = $date . ' ' . (strlen($time) === 5 ? "$time:00" : $time);

    $parts = preg_split('/[ T]+/', in_text($in, 'end', 30));
    $endDate = parse_date($parts[0]);
    $time = isset($parts[1]) ? $parts[1] : '';
    $end = "$date 23:59:59";
    if ($endDate !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
        $candidate = $endDate . ' ' . (strlen($time) === 5 ? "$time:00" : $time);
        if ($candidate > $start) {
            $end = $candidate;
        }
    }
    return array($start, $end);
}

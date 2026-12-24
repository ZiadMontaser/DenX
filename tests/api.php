<?php
/**
 * End-to-end tests for the server side.
 *
 *   php tests/api.php
 *
 * Uses the connection from config/config.php (or DENX_DB_* variables) but its
 * own database, "<name>_test", which it deletes and recreates. The real
 * database is never touched. Backup tests need mysql and mysqldump.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/staff.php';
require __DIR__ . '/../app/backup.php';
require __DIR__ . '/../app/records.php';

const PORT = 18999;
$testDb = preg_replace('/_test$/', '', config('db_name')) . '_test';
$backups = sys_get_temp_dir() . '/denx-test-' . getmypid();
$passed = 0;
$failed = 0;

function check($name, $ok, $detail = null)
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        return;
    }
    $failed++;
    echo "FAIL  $name\n";
    if ($detail !== null) {
        echo '      got: ' . substr(is_string($detail) ? $detail : json_encode($detail), 0, 400) . "\n";
    }
}

function same($name, $expected, $actual)
{
    check($name, $expected === $actual, $actual);
}

/** One browser: keeps cookies and the request token. */
class Client
{
    public $status;
    public $headers;
    public $body;
    public $token = '';
    private $cookies = array();

    public function request($method, $path, array $fields = array(), array $headers = array())
    {
        foreach ($this->cookies as $name => $value) {
            $headers[] = "Cookie: $name=$value";
        }
        $http = array('method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20);
        if ($method === 'POST') {
            if ($this->token !== '') {
                $headers[] = 'X-CSRF-Token: ' . $this->token;
            }
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $http['content'] = http_build_query($fields);
        } elseif ($fields) {
            $path .= '?' . http_build_query($fields);
        }
        return $this->send($path, $http, $headers);
    }

    public function upload($path, $field, $content)
    {
        $boundary = 'denx' . bin2hex(random_bytes(8));
        $headers = array("Content-Type: multipart/form-data; boundary=$boundary", 'X-CSRF-Token: ' . $this->token);
        foreach ($this->cookies as $name => $value) {
            $headers[] = "Cookie: $name=$value";
        }
        return $this->send($path, array(
            'method' => 'POST', 'ignore_errors' => true, 'timeout' => 60,
            'content' => "--$boundary\r\nContent-Disposition: form-data; name=\"$field\"; filename=\"b.sql\"\r\n\r\n$content\r\n--$boundary--\r\n",
        ), $headers);
    }

    private function send($path, array $http, array $headers)
    {
        $http['header'] = implode("\r\n", $headers);
        $this->body = file_get_contents('http://127.0.0.1:' . PORT . '/' . $path, false, stream_context_create(array('http' => $http)));
        $this->headers = implode("\n", $http_response_header);
        preg_match('/^HTTP\S+ (\d+)/', $this->headers, $m);
        $this->status = (int) $m[1];
        preg_match_all('/^Set-Cookie: ([^=]+)=([^;]*)/mi', $this->headers, $all, PREG_SET_ORDER);
        foreach ($all as $cookie) {
            $this->cookies[$cookie[1]] = $cookie[2];
        }
        return json_decode((string) $this->body, true);
    }

    public function post($path, array $fields = array())
    {
        return $this->request('POST', $path, $fields);
    }

    public function get($path, array $fields = array())
    {
        return $this->request('GET', $path, $fields);
    }

    /** Log in through the real form. Returns the page people land on. */
    public function login($name, $password)
    {
        $this->get('login.php');
        preg_match('/name="csrf" value="(\w+)"/', $this->body, $m);
        $this->token = '';
        $this->post('login.php', array('csrf' => $m[1], 'uname' => $name, 'psw' => $password));
        if (!preg_match('/^Location: (\S+)/mi', $this->headers, $to)) {
            return null;
        }
        $this->get($to[1]);
        if (preg_match('/csrf-token" content="(\w+)"/', $this->body, $m)) {
            $this->token = $m[1];
        }
        return $to[1];
    }
}

function table_request($search = '', $columns = 9)
{
    $list = array();
    for ($i = 0; $i < $columns; $i++) {
        $list[] = array('data' => (string) $i, 'searchable' => 'true', 'orderable' => 'true', 'search' => array('value' => ''));
    }
    return array('draw' => 1, 'start' => 0, 'length' => 50, 'search' => array('value' => $search), 'columns' => $list, 'order' => array(array('column' => 0, 'dir' => 'asc')));
}

function count_rows($table, $where = '1 = 1')
{
    return (int) db_value("SELECT COUNT(*) FROM `$table` WHERE $where");
}

// Set up ---------------------------------------------------------------------------

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$setup = new mysqli(config('db_host'), config('db_user'), config('db_pass'));
$setup->query("DROP DATABASE IF EXISTS `$testDb`");
$setup->multi_query(str_replace('`denx`', "`$testDb`", file_get_contents(__DIR__ . '/../database/denx.sql')));
while ($setup->more_results()) {
    $setup->next_result();
}
$setup->close();

// From here on this process and the web server below both use the test database.
$environment = array_merge(getenv(), array('DENX_BACKUP_DIR' => $backups, 'DENX_DB_NAME' => $testDb));
foreach (array('host', 'user', 'pass', 'charset') as $key) {
    $environment['DENX_DB_' . strtoupper($key)] = config('db_' . $key);
}
if (config('db_name') !== $testDb) {
    // config() was already read; start again with the right name.
    $process = proc_open(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__), array(STDIN, STDOUT, STDERR), $pipes, null, $environment, array('bypass_shell' => true));
    exit(proc_close($process));
}

$server = proc_open(
    (DIRECTORY_SEPARATOR === '/' ? 'exec ' : '') . escapeshellarg(PHP_BINARY) . ' -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:' . PORT . ' -t ' . escapeshellarg(dirname(__DIR__)),
    array(1 => array('file', "$backups.log", 'w'), 2 => array('file', "$backups.log", 'w')),
    $pipes, null, $environment, array('bypass_shell' => true)
);
register_shutdown_function(function () use ($server, $backups, $testDb) {
    proc_terminate($server);
    db()->query("DROP DATABASE IF EXISTS `$testDb`");
    foreach (array_merge(glob("$backups/*"), array("$backups/.htaccess", "$backups.log")) as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    if (is_dir($backups)) {
        rmdir($backups);
    }
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORT); $i++) {
    usleep(100000);
}

create_staff(ROLE_SUPER, array('name' => 'boss'), 'boss-pass');
create_staff(ROLE_ADMIN, array('name' => 'admin'), 'admin-pass');
create_staff(ROLE_RECEPTIONIST, array('name' => 'desk'), 'desk-pass');
$omar = create_staff(ROLE_DENTIST, array('name' => 'omar'), 'omar-pass');
$lina = create_staff(ROLE_DENTIST, array('name' => 'lina'), 'lina-pass');

// Without logging in -----------------------------------------------------------------

$nobody = new Client();
$root = dirname(__DIR__) . '/';
foreach (array('admin.php', 'admin_super.php', 'dentist.php', 'receptionist.php') as $page) {
    $nobody->get($page);
    check("$page redirects to login", $nobody->status === 302 && strpos($nobody->headers, 'login.php') !== false);
    same("$page sends no content before login", '', $nobody->body);
}
$endpoints = array_merge(glob($root . 'api/*.php'), glob($root . 'api/*/*.php'));
check('endpoints were found', count($endpoints) > 30, count($endpoints));
foreach ($endpoints as $file) {
    $name = substr($file, strlen($root));
    $nobody->get($name);
    check("GET $name needs a login", in_array($nobody->status, array(401, 405), true), $nobody->status);
    $nobody->post($name, array('patientId' => 1, 'visitId' => 1, 'id' => 1, 'kind' => 'diagnosis'));
    same("POST $name needs a login", 401, $nobody->status);
}

// Logging in ---------------------------------------------------------------------------

$desk = new Client();
same('wrong password is refused', null, $desk->login('desk', 'wrong'));
check('and explained', strpos($desk->body, 'not correct') !== false);
same('injection in the login form', null, $desk->login("desk' OR '1'='1", "x' OR '1'='1"));
same('receptionist lands on their page', 'receptionist.php', $desk->login('desk', 'desk-pass'));
$dentist = new Client();
same('dentist lands on their page', 'dentist.php', $dentist->login('omar', 'omar-pass'));
$other = new Client();
$other->login('lina', 'lina-pass');
$super = new Client();
same('super admin lands on their page', 'admin_super.php', $super->login('boss', 'boss-pass'));
$admin = new Client();
same('admin lands on their page', 'admin.php', $admin->login('admin', 'admin-pass'));
$desk->get('dentist.php');
check('other pages redirect home', $desk->status === 302 && strpos($desk->headers, 'receptionist.php') !== false);

db_run("INSERT INTO staff (type, name, password) VALUES (2, 'legacy', 'OldPlain1')");
$legacy = new Client();
same('old plain-text password works, ignoring case as before', 'receptionist.php', $legacy->login('legacy', 'oldplain1'));
check('and is replaced by a hash', is_password_hash(db_value("SELECT password FROM staff WHERE name = 'legacy'")));
same('the new hash works', 'receptionist.php', (new Client())->login('legacy', 'oldplain1'));
same('and is no longer case-insensitive', null, (new Client())->login('legacy', 'OLDPLAIN1'));
$legacy->get('logout.php');
$legacy->get('receptionist.php');
same('logging out ends the session', 302, $legacy->status);

// Permissions and request forgery ---------------------------------------------------------

foreach (array('api/staff/table.php', 'api/reports/income.php', 'api/backup/download.php', 'api/reports/diagnoses.php') as $file) {
    $desk->get($file);
    same("receptionist may not use $file", 403, $desk->status);
}
$admin->get('api/staff/table.php', table_request('', 10));
same('admin may not list staff', 403, $admin->status);
$token = $desk->token;
$desk->token = 'forged';
$desk->post('api/patients/add.php', array('name' => 'Forged', 'phone' => '1'));
same('a wrong token is refused', 403, $desk->status);
$desk->token = $token;
$desk->get('api/visits/delete.php', array('visitId' => 1));
same('changes need POST', 405, $desk->status);

// Patients and visits ------------------------------------------------------------------------

$nasty = "O'Brien \"<b>\" \\ '; DROP TABLE visits; --";
$p1 = $desk->post('api/patients/add.php', array('name' => $nasty, 'phone' => '111', 'sex' => 'Male', 'birthdate' => '1990-1-5', 'nationality' => 'omani', 'ssn' => 'S1'));
check('patient added', is_int($p1), $desk->body);
$row = db_one('SELECT * FROM patients WHERE id = ?', array($p1));
same('special characters are stored exactly', $nasty, $row['name']);
same('birthdate is normalised', '1990-01-05', $row['birthdate']);
$p2 = $desk->post('api/patients/add.php', array('name' => 'Second', 'phone' => '222', 'birthdate' => 'yyyy-mm-dd'));
same('unknown birthdate is allowed', '0000-00-00', db_value('SELECT birthdate FROM patients WHERE id = ?', array($p2)));
$answer = $desk->post('api/patients/add.php', array('name' => 'Third', 'phone' => '111'));
check('duplicate phone is explained', $desk->status === 409 && strpos($answer['error'], 'phone') !== false, $answer);
$desk->post('api/patients/add.php', array('name' => '', 'phone' => '333'));
same('name is required', 400, $desk->status);
$desk->post('api/patients/add.php', array('name' => str_repeat('x', 201), 'phone' => '333'));
same('too long is refused, not cut off', 400, $desk->status);
$desk->post('api/patients/edit.php', array('id' => $p2, 'name' => 'Second B', 'phone' => '222', 'nationality' => 'indian', 'ssn' => 'S2', 'comment' => 'hi'));
same('patient edited', array('Second B', 'indian', 'hi'), array_values(db_one('SELECT name, nationality, Comment FROM patients WHERE id = ?', array($p2))));

$today = date('Y-m-d');
$visit = function ($patient, $dentistId, $day = null) use ($desk, $today) {
    $day = $day ?: $today;
    $answer = $desk->post('api/visits/add.php', array('patientId' => $patient, 'dentistId' => $dentistId, 'start' => "$day 09:00", 'end' => "$day 23:59:59", 'payment' => '5', 'comment' => 'c'));
    return $answer['id'];
};
$v1 = $visit($p1, $omar);
$v2 = $visit($p2, $lina);
$desk->post('api/visits/add.php', array('patientId' => -1, 'dentistId' => $omar, 'start' => "$today 09:00"));
same('visit without a patient is refused', 400, $desk->status);
$desk->post('api/visits/add.php', array('patientId' => $p1, 'dentistId' => 9999, 'start' => "$today 09:00"));
same('visit with an unknown dentist is refused', 404, $desk->status);
$desk->post('api/visits/add.php', array('patientId' => $p1, 'dentistId' => $omar, 'start' => ' 09:00'));
same('visit without a date is refused', 400, $desk->status);
$dentist->post('api/visits/add.php', array('patientId' => $p2, 'start' => "$today 09:00"));
same('dentist cannot book patients of others', 403, $dentist->status);
$own = $dentist->post('api/visits/add.php', array('patientId' => $p1, 'dentistId' => $lina, 'start' => "$today 10:00", 'end' => "$today "));
$row = db_one('SELECT dentistId, `end` FROM visits WHERE id = ?', array($own['id']));
same('a dentist books for themselves only, until the end of the day', array($omar, "$today 23:59:59"), array_values($row));

$dentist->post('api/visits/edit.php', array('visitId' => $v1, 'start' => "$today 09:30", 'end' => "$today 23:59", 'payment' => '999', 'comment' => 'seen'));
same('dentist saving a visit keeps the entry fee', array(5, 'seen'), array((int) db_value('SELECT payment FROM visits WHERE id = ?', array($v1)), db_value('SELECT Comment FROM visits WHERE id = ?', array($v1))));
$desk->post('api/visits/edit.php', array('visitId' => $v1, 'start' => "$today 09:30", 'end' => "$today 23:59", 'payment' => '7.5', 'comment' => 'seen'));
same('receptionist can change it', 7.5, (float) db_value('SELECT payment FROM visits WHERE id = ?', array($v1)));

// Calendar ---------------------------------------------------------------------------------------

$old = $visit($p1, $omar, '2020-02-02');
same('all visits without a range', 4, count($desk->post('api/visits/calendar.php')));
$events = $desk->post('api/visits/calendar.php', array('start' => '2020-02-01', 'end' => '2020-03-01'));
same('only the days on screen with one', array($old), array_column($events, 'id'));
same('not done yet is the number 0', 0, $events[0]['done']);
db_run("UPDATE visits SET `end` = '2020-02-02 00:00:00' WHERE id = ?", array($old));
$events = $desk->post('api/visits/calendar.php', array('start' => '2020-02-01', 'end' => '2020-03-01'));
same('old visits ending before they start are repaired on screen', '2020-02-02 23:59:59', $events[0]['end']);
same('reception can look at one dentist', array($lina), array_values(array_unique(array_column($desk->post('api/visits/calendar.php', array('dentistId' => $lina)), 'dentist'))));
same('and at one patient', 3, count($desk->post('api/visits/of-patient.php', array('patientId' => $p1))));
$events = $dentist->post('api/visits/calendar.php', array('dentistId' => $lina));
check('dentist only sees their own calendar', $events && array_unique(array_column($events, 'dentist')) === array($omar), $events);

// Clinical records ----------------------------------------------------------------------------------

foreach (NOTES as $kind => $note) {
    $text = array();
    foreach (array('first', "it's \"2nd\"") as $prefix) {
        foreach (array_keys($note['fields']) as $key) {
            $text[$key] = "$prefix $key";
        }
        $fields = $text + array('kind' => $kind, 'visitId' => $v1);
        $dentist->post('api/notes/save.php', $fields);
        same("$kind saves", 200, $dentist->status);
    }
    $rows = $dentist->post('api/notes/list.php', array('kind' => $kind, 'patientId' => $p1));
    $expected = array_merge(array("$today 09:30:00"), array_values($text), array($v1));
    same("$kind shows the latest text in column order", array($expected), $rows);
    $stored = db_one("SELECT * FROM `{$note['table']}` WHERE Visit_ID = ?", array($v1));
    foreach ($note['fields'] as $key => $column) {
        same("$kind stores $key in its own column", $text[$key], $stored[$column]);
    }
    $other->post('api/notes/save.php', $fields);
    same("$kind of another dentist's visit cannot be saved", 403, $other->status);
    $other->post('api/notes/list.php', array('kind' => $kind, 'patientId' => $p1));
    same("$kind of another dentist's patient cannot be read", 403, $other->status);
}
same('recording something marks the visit as done', 1, db_value('SELECT done FROM visits WHERE id = ?', array($v1)));
foreach (array('api/notes/save.php', 'api/notes/list.php', 'api/items/add.php', 'api/items/list.php', 'api/items/clear.php') as $file) {
    $dentist->post($file, array('kind' => 'staff', 'visitId' => $v1, 'patientId' => $p1));
    same("$file refuses unknown kinds", 400, $dentist->status);
}

$items = array(
    'diagnosis' => array(array('tooth' => '11', 'diagnosis' => 'CARIES', 'comment' => 'x'), array('11', 'CARIES', 'x')),
    'management' => array(array('tooth' => '12', 'management' => 'Filling', 'price' => '12.5', 'comment' => 'x'), array('12', 'Filling', 12.5, 'x')),
    'prescription' => array(array('medicine' => 'Ibuprofen', 'mg' => '400', 'dose' => '1x2', 'comment' => 'x'), array('Ibuprofen', 400, '1x2', 'x')),
);
foreach ($items as $kind => $item) {
    list($fields, $expected) = $item;
    $table = ITEMS[$kind]['table'];
    $fields['kind'] = $kind;
    $mine = $fields + array('visitId' => $v1);
    $first = $dentist->post('api/items/add.php', $mine);
    $dentist->post('api/items/add.php', $mine);
    $foreign = $other->post('api/items/add.php', $fields + array('visitId' => $v2));
    same("$kind lists rows with their id", array_merge($expected, array($first['id'])), $dentist->post('api/items/list.php', $mine)[0]);
    $dentist->post('api/items/delete.php', array('kind' => $kind, 'id' => $foreign['id']));
    same("$kind of another dentist cannot be deleted", 403, $dentist->status);
    $dentist->post('api/items/delete.php', array('kind' => $kind, 'id' => $first['id']));
    same("$kind deletes one row, not every identical one", 2, count_rows($table));
    $dentist->post('api/items/clear.php', $mine);
    same("$kind clears this visit only", array($foreign['id']), array_column(db_all("SELECT id FROM `$table`"), 'id'));
    $dentist->post('api/items/add.php', $mine);
}
$dentist->post('api/items/add.php', array('kind' => 'prescription', 'visitId' => $v1, 'medicine' => 'X', 'mg' => '2.5'));
same('a fractional mg is refused, never rounded', 400, $dentist->status);
same('treatment total', 12.5, (float) $dentist->post('api/visits/total.php', array('visitId' => $v1)));
$dentist->post('api/notes/delete-complaint.php', array('visitId' => $v1, 'complaint' => "it's \"2nd\" complaint"));
same('complaint deleted', 0, count_rows('complaints'));

$patient = $dentist->post('api/patients/details.php', array('patientId' => $p1));
same('patient details name each field', array($nasty, '111', 'S1'), array($patient['name'], $patient['phone'], $patient['ssn']));
$dentist->post('api/patients/details.php', array('patientId' => $p2));
same("another dentist's patient is private", 403, $dentist->status);
$history = $dentist->post('api/visits/of-patient.php', array('patientId' => $p1));
same('history includes what was done', array(array('tooth' => '12', 'surgery' => 'Filling', 'comment' => 'x')), $history[0]['surgeries']);
foreach (array('medicine' => 'Ibuprofen', 'diagnosis' => 'CARIES', 'management' => 'Filling', 'tooth' => '12') as $kind => $value) {
    $list = $dentist->post('api/suggestions.php', array('for' => $kind));
    check("$kind suggests values used before", in_array($value, $list, true) && count($list) === count(array_unique($list)));
}

// Tables ------------------------------------------------------------------------------------------------

$answer = $desk->get('api/patients/table.php', table_request("O'Brien"));
same('patient search', array(2, 1), array($answer['recordsTotal'], $answer['recordsFiltered']));
$answer = $dentist->get('api/patients/table.php', table_request('Second'));
same("search never reaches other dentists' patients", array(1, 0), array($answer['recordsTotal'], $answer['recordsFiltered']));
$answer = $super->get('api/staff/table.php', table_request('', 10));
check('staff list never contains passwords', $answer['recordsTotal'] > 0 && strpos($super->body, '$2y$') === false && count($answer['data'][0]) === 10);

// Reports --------------------------------------------------------------------------------------------------

$range = array('start' => '1900-01-01', 'end' => '2999-12-31');
$report = $super->get('api/reports/visits.php', $range);
same('visits report has 16 groups', 17, count($report));
same('visits are counted by age and sex', array('Omani Male 15-59', 3), $report[3]);
same('diagnosis report', array('CARIES', 0, 0, 1, 0, 0, 0, 1, 0), $admin->get('api/reports/diagnoses.php', $range)[0]);
same('treatment report', array(array('Filling', 2)), $admin->get('api/reports/treatments.php', $range));
same('profit is entry fees plus treatments', 7.5 + 5 + 0 + 5 + 25, (float) $super->post('api/reports/income.php', $range));
$super->post('api/reports/income.php', array('start' => "1' OR 1=1 -- ", 'end' => '2020-01-01'));
same('dates are validated', 400, $super->status);

// Staff ---------------------------------------------------------------------------------------------------------

$new = array('type' => 3, 'name' => 'new dentist', 'password' => 'secret-1', 'sex' => 'Female', 'birthdate' => '1985-02-03');
$answer = $super->post('api/staff/add.php', $new);
same('new dentist can take visits', 1, count_rows('dentists', 'id = ' . (int) $answer['id']));
$super->post('api/staff/add.php', $new);
same('usernames are unique', 409, $super->status);
$super->post('api/staff/add.php', array('type' => 4, 'name' => 'x', 'password' => 'secret-1'));
same('super admins cannot be made from the web', 400, $super->status);
$before = db_value('SELECT password FROM staff WHERE id = ?', array($lina));
$super->post('api/staff/edit.php', array('id' => $lina, 'name' => 'lina', 'password' => '', 'phone' => '5'));
same('an empty password keeps the current one', $before, db_value('SELECT password FROM staff WHERE id = ?', array($lina)));
$super->post('api/staff/edit.php', array('id' => $lina, 'name' => 'lina', 'password' => 'changed-1'));
same('a new password works', 'dentist.php', (new Client())->login('lina', 'changed-1'));
$super->post('api/staff/block.php', array('blocked' => 1, 'id' => $lina));
$other->post('api/visits/calendar.php');
same('blocking signs the person out at once', 401, $other->status);
same('and stops them logging in', null, (new Client())->login('lina', 'changed-1'));
$super->post('api/staff/block.php', array('blocked' => 0, 'id' => $lina));
$other->post('api/visits/calendar.php');
same('unblocking restores access', 200, $other->status);
$super->post('api/staff/block.php', array('blocked' => 1, 'id' => 1));
same('nobody can block themselves', 400, $super->status);

$super->post('api/clinic/edit.php', array('cr' => '1', 'code' => '2', 'box' => '3', 'name' => "Al 'Kamil"));
same('clinic information', "Al 'Kamil", $super->post('api/clinic/details.php')['name']);
$super->post('api/clinic/add-phone.php', array('phone' => '123', 'description' => 'desk'));
$super->post('api/clinic/add-phone.php', array('phone' => '123', 'description' => 'desk'));
$phones = $super->get('api/clinic/phones.php', table_request('', 2));
$super->post('api/clinic/delete-phone.php', array('id' => $phones['data'][0][2]));
same('one phone deleted', 1, count_rows('phones'));

// Older databases can lack this constraint.
db()->query('ALTER TABLE prescription DROP FOREIGN KEY prescription_ibfk_3');
$desk->post('api/visits/delete.php', array('visitId' => $v1));
same('also without cascading constraints', 0, count_rows('prescription', "visitId = $v1"));
same('deleting a visit removes its records', array(0, 0), array(count_rows('visits', "id = $v1"), count_rows('med_hist')));

// Backup, restore and upgrade --------------------------------------------------------------------------------------

try {
    run_mysql_tool('mysqldump', array('--version'), null, null);
    $hasTools = true;
} catch (Exception $e) {
    $hasTools = false;
}
if ($hasTools) {
    $super->get('api/backup/download.php');
    $dump = $super->body;
    check('backup is a complete dump', $super->status === 200 && strpos($dump, 'CREATE TABLE `patients`') !== false && strpos($dump, 'Dump completed') !== false);
    db_run('UPDATE patients SET name = ? WHERE id = ?', array('changed', $p1));
    $super->upload('api/backup/restore.php', 'backup', 'DROP TABLE patients;');
    check('a file that is not a backup changes nothing', $super->status === 400 && count_rows('patients') === 2, $super->body);
    $broken = str_replace('INSERT INTO `visits`', 'INSERT INTO `no_such_table`', $dump);
    $super->upload('api/backup/restore.php', 'backup', $broken);
    check('a broken backup is reported and rolled back', $super->status === 500 && db_value('SELECT name FROM patients WHERE id = ?', array($p1)) === 'changed', $super->body);
    // As if the backup came from a version without this column.
    $answer = $super->upload('api/backup/restore.php', 'backup', $dump . "\nALTER TABLE patients DROP COLUMN sn;\n");
    same('restore succeeds', 200, $super->status);
    same('restore brings the data back', $nasty, db_value('SELECT name FROM patients WHERE id = ?', array($p1)));
    check('restore upgrades old backups', denx_column_exists('patients', 'sn'));
    check('restore saved the previous data', isset($answer['safety']) && is_file("$backups/" . $answer['safety']));
} else {
    echo "SKIP  backup tests: mysqldump not found\n";
}

same('a fresh install needs no upgrade', array(), denx_migrate());
db()->query('DROP TABLE complaints');
db()->query('ALTER TABLE staff DROP COLUMN hidden');
db()->query('ALTER TABLE visits DROP INDEX visits_start');
same('upgrade adds what is missing', 3, count(denx_migrate()));
same('and is safe to repeat', array(), denx_migrate());

$log = (string) file_get_contents("$backups.log");
preg_match_all('/PHP (?:Warning|Notice|Deprecated|Fatal error).*/', $log, $problems);
same('no PHP warnings on the server', array(), array_values(array_unique($problems[0])));

echo "$passed passed, $failed failed\n";
exit($failed ? 1 : 0);

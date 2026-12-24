<?php
/** Shared page header: libraries, styles and the request token. */

define('DENX_PAGE', true);
require_once __DIR__ . '/../bootstrap.php';

/** Print everything inside <head>. $extra lists more scripts to load. */
function page_head($title, array $extra = array())
{
    $css = array(
        'assets/vendor/fullcalendar/fullcalendar.css', 'assets/vendor/lib/bootstrap.min.css',
        'assets/vendor/lib/jquery-ui/jquery-ui.css', 'assets/vendor/datatable/datatables.min.css',
        'assets/vendor/datatable/select.dataTables.min.css', 'assets/css/app.css',
    );
    $js = array_merge(array(
        'assets/vendor/lib/jquery.min.js', 'assets/vendor/lib/jquery-ui/jquery-ui.min.js', 'assets/vendor/lib/moment.min.js',
        'assets/vendor/fullcalendar/fullcalendar.js', 'assets/vendor/lib/bootstrap.min.js',
        'assets/vendor/datatable/datatables.min.js', 'assets/vendor/datatable/dataTables.select.min.js',
        'assets/vendor/lib/print.min.js',
    ), $extra, array(
        'assets/js/shared/core.js', 'assets/js/shared/dialogs.js', 'assets/js/shared/tables.js', 'assets/js/shared/calendars.js',
    ));

    echo '    <meta charset="utf-8">', "\n";
    echo '    <meta name="viewport" content="width=device-width, initial-scale=1">', "\n";
    echo '    <meta name="csrf-token" content="', h(csrf_token()), '">', "\n";
    echo '    <title>', h($title), ' - DenX</title>', "\n";
    echo '    <link rel="icon" href="assets/img/ClinicLog.png">', "\n";
    foreach ($css as $file) {
        echo '    <link rel="stylesheet" href="', h(asset($file)), '">', "\n";
    }
    foreach ($js as $file) {
        echo '    <script src="', h(asset($file)), '"></script>', "\n";
    }
}

const ROLE_NAMES = array(ROLE_ADMIN => 'Admin', ROLE_RECEPTIONIST => 'Reception', ROLE_DENTIST => 'Dentist', ROLE_SUPER => 'Super admin');

/** Bar at the top of every page: logo, the page's buttons, who is logged in. */
function app_bar(array $user, $buttons)
{
    return '<header class="app-bar"><div class="app-brand"><img src="assets/img/ClinicLog.png" alt=""><span>DenX</span></div>'
        . '<nav class="app-nav" aria-label="Main">' . $buttons . '</nav>'
        . '<div class="app-user"><span class="app-user-name" dir="auto">' . h($user['name']) . '</span><span class="app-user-role">'
        . h(ROLE_NAMES[$user['type']]) . '</span></div><a class="btn btn-default" href="logout.php">Log out</a></header>';
}

/** Button that opens a dialog. */
function dialog_button($dialog, $icon, $label, $class = 'nav-item')
{
    return '<button type="button" class="' . $class . '" data-toggle="modal" data-target="#' . $dialog . '">' . icon($icon) . h($label) . '</button>';
}

function icon($name)
{
    return '<span class="glyphicon glyphicon-' . $name . '" aria-hidden="true"></span> ';
}

/** Title and close button of a dialog. */
function dialog_header($id, $title)
{
    return '<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>'
        . '<h4 class="modal-title" id="' . $id . '" dir="auto">' . h($title) . '</h4></div>';
}

/** Heading row of a table. */
function table_heads(array $names)
{
    return '<thead><tr><th>' . implode('</th><th>', array_map('h', $names)) . '</th></tr></thead>';
}

/** A labelled form field. $type is an input type, "textarea" or "sex". */
function field($id, $label, $type = 'text', $attributes = '')
{
    $common = 'id="' . h($id) . '" class="form-control"' . ($attributes !== '' ? ' ' . $attributes : '');
    if ($type === 'textarea') {
        $control = "<textarea rows=\"2\" $common></textarea>";
    } elseif ($type === 'sex') {
        $control = "<select $common><option>Male</option><option>Female</option><option>Other</option></select>";
    } elseif ($type === 'date') {
        // Text box with the jQuery UI calendar, see assets/js/shared/dialogs.js.
        $control = '<input type="text" placeholder="yyyy-mm-dd" autocomplete="off" '
            . str_replace('class="form-control"', 'class="form-control date"', $common) . '>';
    } else {
        $control = '<input type="' . h($type) . "\" $common>";
    }
    return '<div class="form-group"><label for="' . h($id) . '">' . h($label) . "</label>$control</div>\n";
}

/** Name, phone, sex, ... of a patient; $prefix keeps the ids apart. */
function patient_form($prefix)
{
    $fields = array(
        array('name', 'Name', 'text', 'maxlength="200"'), array('phone', 'Phone', 'text', 'maxlength="20"'),
        array('sex', 'Sex', 'sex', ''), array('birthdate', 'Birthdate', 'date', ''),
        array('address', 'Address', 'text', 'maxlength="512"'), array('ssn', 'SSN', 'text', 'maxlength="60"'),
        array('nationality', 'Nationality', 'text', 'maxlength="120"'), array('comment', 'Comment', 'text', ''),
    );
    return two_columns($prefix, $fields);
}

/** Name, password, sex, ... of a staff member. */
function staff_form($prefix, $passwordLabel)
{
    return two_columns($prefix, array(
        array('name', 'Username', 'text', 'maxlength="200"'), array('password', $passwordLabel, 'password', 'autocomplete="new-password"'),
        array('sex', 'Sex', 'sex', ''), array('birthdate', 'Birthdate', 'date', ''),
        array('address', 'Address', 'text', 'maxlength="512"'), array('nationality', 'Nationality', 'text', 'maxlength="120"'),
        array('phone', 'Phone', 'text', 'maxlength="60"'), array('ssn', 'Passport no.', 'text', 'maxlength="60"'),
    ));
}

function two_columns($prefix, array $fields)
{
    $html = '';
    foreach (array_chunk($fields, 2) as $pair) {
        $html .= '<div class="row">';
        foreach ($pair as $f) {
            $html .= '<div class="col-xs-6">' . field($prefix . '-' . $f[0], $f[1], $f[2], $f[3]) . '</div>';
        }
        $html .= "</div>\n";
    }
    return $html;
}

const PATIENT_COLUMNS = array('ID', 'Name', 'Phone', 'Sex', 'Birthdate', 'Address', 'Nationality', 'SSN');

/** Today's visits beside the calendar, filled by assets/js/shared/calendars.js. */
function today_panel()
{
    return '<aside class="today" aria-labelledby="today-title"><h2 id="today-title">Today <span id="today-count"></span></h2><div id="today"></div></aside>';
}

function calendar_legend()
{
    $html = '<div class="legend" aria-label="Visits shown">';
    foreach (array('upcoming' => 'Upcoming', 'now' => 'Waiting today', 'missed' => 'Not seen', 'done' => 'Done') as $state => $label) {
        $html .= "<span class=\"visit-$state\">$label <b data-count=\"visit-$state\"></b></span>";
    }
    return $html . '</div>';
}

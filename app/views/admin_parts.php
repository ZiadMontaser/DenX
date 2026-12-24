<?php
/** Page parts shared by admin.php and admin_super.php. */

require_once __DIR__ . '/page.php';

function admin_head($title)
{
    page_head($title, array('assets/vendor/lib/chart.js'));
    foreach (array('assets/js/admin.js', 'assets/js/reports.js') as $file) {
        echo '    <script src="', h(asset($file)), '"></script>', "\n";
    }
}

/** Buttons at the top: section id => array(icon, label). The first one starts active. */
function admin_bar(array $user, array $sections)
{
    $html = '';
    foreach ($sections as $id => $section) {
        $html .= '<button type="button" class="nav-item' . ($id === key($sections) ? ' active' : '') . '" data-section="' . h($id) . '">'
            . icon($section[0]) . h($section[1]) . '</button>';
    }
    return app_bar($user, $html);
}

/** Tabs of the statistics section: id => array(icon, label). */
function stats_nav(array $tabs)
{
    $html = '<ul class="nav nav-tabs" role="tablist">';
    foreach ($tabs as $id => $tab) {
        $html .= '<li role="presentation"' . ($id === key($tabs) ? ' class="active"' : '') . '><a href="#' . $id . '" aria-controls="' . $id
            . '" role="tab" data-toggle="tab"><span class="glyphicon glyphicon-' . $tab[0] . '"></span> ' . h($tab[1]) . '</a></li>';
    }
    return $html . '</ul>';
}

/** Open a white box with a title. Close it with </section>. */
function card($title, $class = '')
{
    return '<section class="card ' . $class . '"><h3 class="card-title">' . h($title) . '</h3>';
}

function patients_panel()
{
    return card('Patients') . '<table id="patients" class="display" style="width:100%">' . table_heads(PATIENT_COLUMNS) . '</table></section>';
}

/** Buttons that fill in two date boxes, handled in assets/js/admin.js. */
function range_buttons($start, $end)
{
    $html = '<div class="btn-group" role="group" aria-label="Period">';
    foreach (array('month' => 'This month', 'last-month' => 'Last month', 'year' => 'This year', 'all' => 'All') as $range => $label) {
        $html .= '<button type="button" class="btn btn-default" data-range="' . $range . '" data-start="#' . $start . '" data-end="#' . $end . '">' . $label . '</button>';
    }
    return $html . '</div>';
}

/** Period and print button above a report. $name is the prefix of the date boxes, $table what is printed. */
function report_filter($name, $table)
{
    return '<div class="card report-filter">'
        . '<div class="form-group"><label for="' . $name . '_start">From</label><input type="date" id="' . $name . '_start" class="form-control"></div>'
        . '<div class="form-group"><label for="' . $name . '_end">To</label><input type="date" id="' . $name . '_end" class="form-control"></div>'
        . range_buttons($name . '_start', $name . '_end')
        . '<button type="button" class="btn btn-primary report-print" data-action="print-table" data-table="' . $table . '">' . icon('print') . 'Print report</button></div>';
}

function backup_section()
{
    return '<div id="app_data" class="admin-section" style="display:none"><div class="row"><div class="col-md-6">'
        . card('Back up')
        . '<p>Download a copy of all data. Keep it somewhere safe: it contains every patient record.</p>
        <button type="button" class="btn btn-primary" data-action="backup">' . icon('download-alt') . 'Back Up</button></section>
        </div><div class="col-md-6">' . card('Restore')
        . '<p>Replace all current data with an earlier backup.</p>
        <div class="form-group"><input type="file" id="sql_backup" accept=".sql" aria-label="Backup file"></div>
        <button type="button" class="btn btn-danger" data-action="restore">Restore</button></section>
    </div></div></div>';
}

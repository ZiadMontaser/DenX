<?php
require __DIR__ . '/app/views/page.php';

$user = require_page(ROLE_DENTIST);
$dentistName = ucwords(strtolower($user['name']));

/** Menu of the visit dialog: headings, and target, label, footer, optional action on opening. */
$tabs = array(
    'Visit',
    array('piz', 'Visit data', 'se'),
    array('tabAllVisits', 'Previous Visits', '', 'earlierVisits'),
    'Notes',
    array('comp_tab', 'Complaints', 'comp'),
    array('vit_tab', 'Vital Signs', 'vit'),
    array('tp_tab', 'Treatment Plan', 'tp'),
    array('exa_tab', 'Examination', 'exa'),
    array('soc_hist_tab', 'Social History', 'soc_hist'),
    array('med_hist_tab', 'Medical History', 'med_hist'),
    'Treatment',
    array('viz', 'Diagnosis', 'diag'),
    array('piz2', 'Managements', 'surg'),
    array('viz2', 'Prescriptions', 'pres'),
    'Documents',
    array('viz3', 'Sick leave', 'pres3', 'sickLeave'),
    array('viz5', 'Attendance', 'ap', 'attendance'),
    array('viz4', 'Visit report', 'pres4', 'report'),
);

/** Top of a printed page: logo, watermark, registration number and title. */
function document_top($title)
{
    return '<img class="logo" src="assets/img/ClinicLog.png" alt=""><img class="watermark" src="assets/img/ClinicLog.png" alt="">'
        . '<h4 style="margin-top: 15px">C.R no. :1268338</h4><br><h2 class="page_head">' . h($title) . '</h2><br>';
}

/** Bottom of a printed page: who signs it. */
function document_signature($dentistName)
{
    return '<br><br><br>Dentist name: ' . h($dentistName) . '<br><br>Sign and stamp' . str_repeat('&#160;', 20) . 'clinic stamp';
}

function clinical_table($id, array $columns)
{
    return '<table id="' . $id . '" class="display" style="width:100%">' . table_heads($columns) . '</table>';
}
?>
<!doctype html>
<html lang="en">

<head>
<?php page_head('Dentist'); ?>
    <link rel="stylesheet" href="<?php echo h(asset('assets/css/print_page.css')); ?>">
    <script src="<?php echo h(asset('assets/js/dentist.js')); ?>"></script>
</head>

<body>
    <?php echo app_bar($user, dialog_button('addModal', 'plus', 'New visit', 'btn btn-primary') . dialog_button('pModal', 'user', 'Patients')); ?>
    <main class="workspace">
        <section class="calendar-page">
            <div id="calendar"></div>
            <?php echo calendar_legend(); ?>
        </section>
        <?php echo today_panel(); ?>
    </main>

    <!-- One day -->
    <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-label="Visits of one day">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-body">
                    <div id="modal-calendar"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- New visit -->
    <div class="modal fade" id="addModal" tabindex="-1" role="dialog" aria-labelledby="add-title">
        <div class="modal-dialog modal-wide">
            <div class="modal-content">
                <?php echo dialog_header('add-title', 'New visit'); ?>
                <div class="modal-body">
                    <div class="row">
                        <section class="col-md-8">
                            <div class="step-head"><h4>Patient: <span id="chosen-patient" class="chosen" dir="auto">none</span></h4></div>
                            <table id="patients" class="display" style="width:100%"><?php echo table_heads(PATIENT_COLUMNS); ?></table>
                            <p class="hint">New patients are registered at reception.</p>
                        </section>
                        <section class="col-md-4 side-section">
                            <div class="step-head"><h4>Visit</h4></div>
                            <div class="row">
                                <div class="col-xs-6"><?php echo field('date', 'Date', 'date'); ?></div>
                                <div class="col-xs-6"><?php echo field('start', 'Start', 'time'); ?></div>
                            </div>
                            <p class="hint">Leave both empty for a visit starting now.</p>
                            <?php echo field('comment', 'Comment'); ?>
                        </section>
                    </div>
                </div>
                <div class="modal-footer">
                    <span id="booking-summary" class="booking-summary" aria-live="polite" dir="auto"></span>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-action="add-visit">Save Visit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Patients and their visits -->
    <div class="modal fade" id="pModal" tabindex="-1" role="dialog" aria-labelledby="patients-title">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <?php echo dialog_header('patients-title', 'Patients'); ?>
                <div class="modal-body">
                    <div id="patient-visits" style="display:none"><div id="disp-patient-calendar"></div></div>
                    <div id="pt">
                        <table id="disp-patients" class="display" style="width:100%"><?php echo table_heads(PATIENT_COLUMNS); ?></table>
                        <p class="hint">Click a patient to see their visits.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-action="patient-list" id="patient-back" style="display:none">Back</button>
                    <button type="button" class="btn btn-primary pull-left" data-action="book-listed" id="patient-book" style="display:none"><?php echo icon('plus'); ?>New visit</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- The clinical record of one visit -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="visit-title">
        <div class="modal-dialog modal-wide">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="visit-title" dir="auto"></h4>
                    <div id="visit-meta" class="visit-meta"></div>
                    <div id="locked-note" class="locked-note" style="display:none"><?php echo icon('lock'); ?>This visit is more than two days old: read-only.</div>
                </div>
                <div class="modal-body visit-layout">
                    <ul class="nav visit-nav" role="tablist">
                        <?php foreach ($tabs as $tab) {
                            if (is_string($tab)) { ?>
                        <li class="visit-nav-group" role="presentation"><?php echo h($tab); ?></li>
                            <?php continue;
                            } ?>
                        <li role="presentation" <?php echo $tab[0] === 'piz' ? 'class="active"' : ''; ?>><a href="#<?php echo $tab[0]; ?>" aria-controls="<?php echo $tab[0]; ?>" role="tab" data-toggle="tab" data-footer="<?php echo $tab[2]; ?>"<?php echo isset($tab[3]) ? ' data-show="' . $tab[3] . '"' : ''; ?>><?php echo h($tab[1]); ?></a></li>
                        <?php } ?>
                    </ul>
                    <div class="tab-content">
                        <div role="tabpanel" class="tab-pane active" id="piz">
                            <div class="row">
                                <?php
                                $patientFields = array(
                                    array('name', 'Name'), array('phone', 'Phone'), array('sex', 'Sex'), array('birthdate', 'Birthdate'),
                                    array('address', 'Address'), array('ssn', 'SSN'), array('nationality', 'Nationality'), array('comment', 'Comment'),
                                );
                                ?>
                                <div class="col-xs-6">
                                    <?php foreach (array_chunk($patientFields, 2) as $pair) { ?>
                                    <div class="row">
                                        <?php foreach ($pair as $f) { ?>
                                        <div class="col-xs-6"><?php echo str_replace('form-control', 'form-control patient-field', field('pp-' . $f[0], $f[1], 'text', 'disabled')); ?></div>
                                        <?php } ?>
                                    </div>
                                    <?php } ?>
                                </div>
                                <div class="col-xs-6">
                                    <input type="hidden" id="Eend">
                                    <div class="row">
                                        <div class="col-xs-6"><?php echo field('Edate', 'Date', 'date'); ?></div>
                                        <div class="col-xs-6"><?php echo field('Estart', 'Start', 'time'); ?></div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-6"><?php echo field('ent', 'Entry fee', 'number', 'disabled'); ?></div>
                                        <div class="col-xs-6"><?php echo field('Epayment', 'Treatment total', 'number', 'disabled'); ?></div>
                                    </div>
                                    <?php echo field('EComment', 'Comment'); ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="comp_tab">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('tComplaint', 'Complaint', 'textarea'), field('tFrequency', 'Frequency'), field('tDuration', 'Duration'); ?>
                                </div>
                                <div class="col-xs-7">
                                    <?php echo clinical_table('dtcomp', array('Date', 'Complaint', 'Frequency', 'Duration')); ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="vit_tab">
                            <div class="row">
                                <?php foreach (array('tTemp' => 'Temp', 'tGCS' => 'GCS', 'tPulse' => 'Pulse', 'tResp' => 'Resp', 'tBPS' => 'BP sys', 'tBPD' => 'BP dia') as $id => $label) { ?>
                                <div class="col-xs-4"><?php echo field($id, $label, 'text', 'maxlength="60"'); ?></div>
                                <?php } ?>
                            </div>
                            <?php echo clinical_table('dtvit', array('Date', 'Temp', 'GCS', 'Pulse', 'Resp', 'BP sys', 'BP dia')); ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tp_tab">
                            <div class="row">
                                <div class="col-xs-6"><?php echo field('tTP', 'Treatment Plan', 'textarea'); ?></div>
                                <div class="col-xs-6"><?php echo field('tFUA', 'Follow up Advices', 'textarea'); ?></div>
                            </div>
                            <?php echo clinical_table('dttp', array('Date', 'Treatment Plan', 'Follow up Advices')); ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="exa_tab">
                            <div class="row">
                                <?php foreach (array('tDental' => 'Dental', 'tIntra' => 'Intra Oral', 'tExtra' => 'Extra Oral', 'tFindings' => 'Findings', 'tProcedures' => 'Procedures', 'tOMFS' => 'OMFS', 'tOrthodontic' => 'Orthodontic') as $id => $label) { ?>
                                <div class="col-xs-3"><?php echo field($id, $label, 'textarea'); ?></div>
                                <?php } ?>
                            </div>
                            <?php echo clinical_table('dtexa', array('Date', 'Dental', 'Intra Oral', 'Extra Oral', 'Findings', 'Procedures', 'OMFS', 'Orthodontic')); ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="soc_hist_tab">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('tFamily', 'Family', 'textarea'), field('tStatus', 'Status', 'textarea'), field('tTravel', 'Travel', 'textarea'); ?>
                                </div>
                                <div class="col-xs-7"><?php echo clinical_table('dtsoc_hist', array('Date', 'Family', 'Status', 'Travel')); ?></div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="med_hist_tab">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('tMedication', 'Medication', 'textarea'), field('tAllergies', 'Allergies', 'textarea'); ?>
                                </div>
                                <div class="col-xs-7"><?php echo clinical_table('dtmed_hist', array('Date', 'Medication', 'Allergies')); ?></div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="viz">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('tooth', 'Tooth', 'text', 'list="toto1" maxlength="22"'), field('dia', 'Diagnosis', 'text', 'list="diadia" maxlength="512"'), field('dComment', 'Comment'); ?>
                                    <datalist id="toto1"></datalist>
                                    <datalist id="diadia"></datalist>
                                </div>
                                <div class="col-xs-7">
                                    <?php echo clinical_table('dtDiag', array('Tooth', 'Diagnosis', 'Comment')); ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="piz2">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('stooth', 'Tooth', 'text', 'list="toto2" maxlength="512"'), field('sur', 'Management', 'text', 'list="sursur" maxlength="512"'), field('sprice', 'Price', 'number', 'min="0" step="any"'), field('sComment', 'Comment'); ?>
                                    <datalist id="toto2"></datalist>
                                    <datalist id="sursur"></datalist>
                                </div>
                                <div class="col-xs-7">
                                    <?php echo clinical_table('dtSur', array('Tooth', 'Management', 'Price', 'Comment')); ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="viz2">
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('med', 'Medicine', 'text', 'list="medmed" maxlength="120"'), field('mg', 'mg', 'number', 'min="0" step="1"'), field('dose', 'Dose', 'text', 'maxlength="200"'), field('pComment', 'Comment'); ?>
                                    <datalist id="medmed"></datalist>
                                </div>
                                <div class="col-xs-7">
                                    <?php echo clinical_table('dtpres', array('Medicine', 'mg', 'Dose', 'Comment')); ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="viz3" data-no-save>
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('slname', 'Name', 'text', 'data-copy="#sl1"'), field('slsex', 'Sex', 'sex'), field('slwork', 'Place of work', 'text', 'data-copy="#sl2"'), field('sldiag', 'Diagnosis', 'text', 'data-copy="#sl3"'), field('sldn', 'Management', 'text', 'data-copy="#sl7"'), field('sld', 'Duration (days)', 'number', 'min="1" data-copy="#sl4"'); ?>
                                    <div class="row">
                                        <div class="col-xs-6"><?php echo field('slstart', 'Start', 'date', 'data-copy="#sl5"'); ?></div>
                                        <div class="col-xs-6"><?php echo field('slend', 'End', 'text', 'disabled data-copy="#sl6"'); ?></div>
                                    </div>
                                </div>
                                <div class="col-xs-7 paper">
                                    <div id="slfile" style="zoom: 0.6;">
                                        <div class="file">
                                            <div class="line_page_border">
                                                <?php echo document_top('Sick leave'); ?>
                                                <br><br>
                                                <div>Patient name: <span id="sl1"></span><br>
                                                    Place of work: <span id="sl2"></span><br><br>
                                                    Alkamil dental clinic certifies that the above mentioned patient is diagnosed in our clinic
                                                    and <span class="he">he</span> was found suffering from <span id="sl3"></span>,
                                                    <span id="sl7"></span> was done for <span class="him">him</span> and <span class="he">he</span> is eligible to take sick leave for <span id="sl4"></span> days
                                                    from date <span id="sl5"></span> to date <span id="sl6"></span><br>
                                                    <br><br><br>
                                                    <?php echo document_signature($dentistName); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="viz5" data-no-save>
                            <div class="row">
                                <div class="col-xs-5">
                                    <?php echo field('aname', 'Name', 'text', 'data-copy="#a1"'), field('awork', 'Place of work', 'text', 'data-copy="#a2"'); ?>
                                    <div class="row">
                                        <div class="col-xs-6"><?php echo field('astart', 'Start', 'time', 'data-copy="#a4"'); ?></div>
                                        <div class="col-xs-6"><?php echo field('aend', 'End', 'time', 'data-copy="#a5"'); ?></div>
                                    </div>
                                    <?php echo field('adate', 'Date', 'date', 'data-copy="#a3"'); ?>
                                </div>
                                <div class="col-xs-7 paper">
                                    <div id="afile" style="zoom: 0.6;">
                                        <div class="file">
                                            <div class="line_page_border">
                                                <?php echo document_top('Attendance'); ?>
                                                <br><br>
                                                <div>Patient name: <span id="a1"></span><br>
                                                    Place of work: <span id="a2"></span><br><br>
                                                    Alkamil dental clinic certifies that the above mentioned patient was examined in
                                                    our clinic from <span id="a4"></span> to <span id="a5"></span> on <span id="a3"></span><br>
                                                    <br><br><br>
                                                    <?php echo document_signature($dentistName); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="viz4">
                            <div id="vrfile" style="zoom: 0.8;" class="file">
                                <div class="line_page_border">
                                    <?php echo document_top('Medical Visit report'); ?>
                                    <div>
                                        <div id="visr"></div>
                                        <div id="diar"></div>
                                        <div id="manr"></div>
                                        <div id="prer"></div>
                                        <?php echo document_signature($dentistName); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tabAllVisits">
                            <div id="previous-visits-calendar"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" id="se">
                    <button type="button" class="btn btn-primary" data-action="save-visit">Save Visit</button>
                </div>
                <?php
                $noteButtons = array(
                    'comp' => 'Save Complaint', 'vit' => 'Save Vital Signs', 'tp' => 'Save Treatment Plan',
                    'exa' => 'Save Examination', 'soc_hist' => 'Save Social History', 'med_hist' => 'Save Medical History',
                );
                foreach ($noteButtons as $id => $label) { ?>
                <div class="modal-footer" id="<?php echo $id; ?>" style="display:none">
                    <button type="button" class="btn btn-primary" data-action="save-note"><?php echo $label; ?></button>
                </div>
                <?php } ?>
                <div class="modal-footer" id="diag" style="display:none">
                    <button type="button" class="btn btn-default pull-left" data-action="clear-items">Clear Diagnosis</button>
                    <button type="button" class="btn btn-primary" data-action="save-item">Save Diagnosis</button>
                </div>
                <div class="modal-footer" id="surg" style="display:none">
                    <button type="button" class="btn btn-default pull-left" data-action="clear-items">Clear Managements</button>
                    <button type="button" class="btn btn-primary" data-action="save-item">Save Management</button>
                </div>
                <div class="modal-footer" id="pres" style="display:none">
                    <button type="button" class="btn btn-default pull-left" data-action="clear-items">Clear Prescription</button>
                    <button type="button" class="btn btn-default" data-action="print-prescription">Print Prescription</button>
                    <button type="button" class="btn btn-primary" data-action="save-item">Save Medicine</button>
                </div>
                <div class="modal-footer" id="pres3" style="display:none">
                    <button type="button" class="btn btn-default" data-action="clear-sick-leave">Clear</button>
                    <button type="button" class="btn btn-primary" data-action="print-sick-leave">Print</button>
                </div>
                <div class="modal-footer" id="ap" style="display:none">
                    <button type="button" class="btn btn-default" data-action="clear-attendance">Clear</button>
                    <button type="button" class="btn btn-primary" data-action="print-attendance">Print</button>
                </div>
                <div class="modal-footer" id="pres4" style="display:none">
                    <button type="button" class="btn btn-default" data-action="print-payment">Payment Report</button>
                    <button type="button" class="btn btn-primary" data-action="print-report">Print</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Filled in just before printing -->
    <div style="display:none">
        <div id="prpes"></div>
        <table id="payrep" class="table table-bordered"></table>
    </div>
</body>

</html>

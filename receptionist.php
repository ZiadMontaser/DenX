<?php
require __DIR__ . '/app/views/page.php';

$user = require_page(ROLE_RECEPTIONIST);
?>
<!doctype html>
<html lang="en">

<head>
<?php page_head('Reception'); ?>
    <script src="<?php echo h(asset('assets/js/receptionist.js')); ?>"></script>
</head>

<body>
    <?php echo app_bar($user, dialog_button('addModal', 'plus', 'New visit', 'btn btn-primary')
        . dialog_button('pModal', 'user', 'Patients') . dialog_button('dModal', 'briefcase', 'Dentists')); ?>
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
                            <div class="step-head">
                                <h4>Patient: <span id="chosen-patient" class="chosen" dir="auto">none</span></h4>
                                <button type="button" id="toggle-new-patient" class="btn btn-default" data-action="toggle-new-patient">New patient</button>
                            </div>
                            <div id="new-patient-form" style="display:none">
                                <?php echo patient_form('new'); ?>
                            </div>
                            <div id="patient-list">
                                <table id="patients" class="display" style="width:100%"><?php echo table_heads(PATIENT_COLUMNS); ?></table>
                            </div>
                        </section>
                        <section class="col-md-4 side-section">
                            <div class="step-head"><h4>Dentist: <span id="chosen-dentist" class="chosen" dir="auto">none</span></h4></div>
                            <table id="dentists" class="display" style="width:100%"><?php echo table_heads(array('ID', 'Name')); ?></table>
                            <div class="step-head"><h4>Visit</h4></div>
                            <div class="row">
                                <div class="col-xs-6"><?php echo field('date', 'Date', 'date'); ?></div>
                                <div class="col-xs-6"><?php echo field('start', 'Start', 'time'); ?></div>
                            </div>
                            <p class="hint">Leave both empty for a visit starting now.</p>
                            <?php echo field('payment', 'Entry fee', 'number', 'min="0" step="any" placeholder="0"'), field('comment', 'Comment'); ?>
                        </section>
                    </div>
                </div>
                <div class="modal-footer">
                    <span id="booking-summary" class="booking-summary" aria-live="polite" dir="auto"></span>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-action="save-visit">Save Visit</button>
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

    <!-- Dentists and their visits -->
    <div class="modal fade" id="dModal" tabindex="-1" role="dialog" aria-labelledby="dentists-title">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <?php echo dialog_header('dentists-title', 'Dentists'); ?>
                <div class="modal-body">
                    <div id="dentist-visits" style="display:none"><div id="disp-dentist-calendar"></div></div>
                    <div id="dt">
                        <table id="disp-dentists" class="display" style="width:100%"><?php echo table_heads(array('ID', 'Name')); ?></table>
                        <p class="hint">Click a dentist to see their visits.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-action="dentist-list" id="dentist-back" style="display:none">Back</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit a visit -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="visit-title">
        <div class="modal-dialog">
            <div class="modal-content">
                <?php echo dialog_header('visit-title', ''); ?>
                <div class="modal-body">
                    <input type="hidden" id="Eend">
                    <div class="row">
                        <div class="col-xs-6"><?php echo field('Edate', 'Date', 'date'); ?></div>
                        <div class="col-xs-6"><?php echo field('Estart', 'Start', 'time'); ?></div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6"><?php echo field('ent', 'Entry fee', 'number', 'min="0" step="any"'); ?></div>
                        <div class="col-xs-6"><?php echo field('Epayment', 'Treatment total', 'number', 'disabled'); ?></div>
                    </div>
                    <?php echo field('EComment', 'Comment'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger pull-left" data-action="delete-visit">Delete Visit</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-action="save-edit">Save Visit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit a patient -->
    <div class="modal fade" id="patientModal" tabindex="-1" role="dialog" aria-labelledby="patient-title">
        <div class="modal-dialog">
            <div class="modal-content">
                <?php echo dialog_header('patient-title', 'Patient details'); ?>
                <div class="modal-body"><?php echo patient_form('edit'); ?></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-action="save-patient">Save</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>

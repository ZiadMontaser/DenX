<?php
require __DIR__ . '/app/views/admin_parts.php';

$user = require_page(ROLE_SUPER);
?>
<!doctype html>
<html lang="en">

<head>
<?php admin_head('Super admin'); ?>
</head>

<body>
    <?php echo admin_bar($user, array(
        'stats' => array('stats', 'Statistics'), 'den' => array('plus', 'Add Dentist'), 'recep' => array('plus', 'Add Receptionist'),
        'data' => array('home', 'Clinic information'), 'app_data' => array('hdd', 'App Data'),
    )); ?>

    <?php foreach (array('den' => array('Add a dentist', ROLE_DENTIST), 'recep' => array('Add a receptionist', ROLE_RECEPTIONIST)) as $id => $form) { ?>
    <div id="<?php echo $id; ?>" class="admin-section" style="display:none">
        <?php echo card($form[0], 'admin-form'); ?>
            <?php echo staff_form($id, 'Temporary password'); ?>
            <button type="button" class="btn btn-primary" data-action="add-staff" data-prefix="<?php echo $id; ?>" data-type="<?php echo $form[1]; ?>">Add</button>
        </section>
    </div>
    <?php } ?>

    <div id="stats" class="admin-section">
        <?php echo stats_nav(array(
            'tab-overview' => array('dashboard', 'Overview'),
            'tab-diagnosis' => array('search', 'Diagnosis'),
            'tab-treatment' => array('heart', 'Treatment'),
            'tab-visits' => array('user', 'Visits Demographics'),
            'tab-finance' => array('usd', 'Finance'),
        )); ?>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="tab-overview">
                <?php echo card('Staff'); ?>
                    <table id="staff" class="display" style="width:100%"><?php echo table_heads(array('ID', 'Username', 'Type', 'Sex', 'Birthdate', 'Address', 'Nationality', 'Phone', 'Passport No.', 'Status')); ?></table>
                </section>
                <?php echo patients_panel(); ?>
            </div>
            <?php require __DIR__ . '/app/views/report_tabs.php'; ?>
            <div role="tabpanel" class="tab-pane" id="tab-finance">
                <?php echo card('Income', 'admin-form'); ?>
                    <div class="row">
                        <div class="col-xs-6"><?php echo field('start', 'From', 'date'); ?></div>
                        <div class="col-xs-6"><?php echo field('end', 'To', 'date'); ?></div>
                    </div>
                    <div class="form-group"><?php echo range_buttons('start', 'end'); ?></div>
                    <button type="button" class="btn btn-primary" data-action="calc">Calculate</button>
                    <div class="result">
                        <label for="profit">Entry fees and treatments, OMR</label>
                        <input type="text" id="profit" placeholder="&ndash;" readonly>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div id="data" class="admin-section" style="display:none">
        <div class="row">
            <div class="col-sm-6">
                <?php echo card('Clinic'); ?>
                <?php echo field('clinic-name', 'Name'), field('clinic-cr', 'CR'), field('clinic-code', 'Postal code'), field('clinic-box', 'PO box'); ?>
                <button type="button" class="btn btn-primary" data-action="save-clinic">Save</button>
                </section>
            </div>
            <div class="col-sm-6">
                <?php echo card('Phone numbers'); ?>
                <table id="phones" class="display" style="width:100%"><?php echo table_heads(array('Phone', 'Description')); ?></table>
                <div class="row">
                    <div class="col-xs-6"><?php echo field('phone', 'Phone', 'text', 'maxlength="60"'); ?></div>
                    <div class="col-xs-6"><?php echo field('desc', 'Description'); ?></div>
                </div>
                <button type="button" class="btn btn-primary" data-action="add-phone">Add</button>
                </section>
            </div>
        </div>
    </div>

    <?php echo backup_section(); ?>

    <!-- Edit a staff member -->
    <div class="modal fade" id="staffModal" tabindex="-1" role="dialog" aria-labelledby="staff-title">
        <div class="modal-dialog">
            <div class="modal-content">
                <?php echo dialog_header('staff-title', 'Staff member'); ?>
                <div class="modal-body">
                    <?php echo staff_form('edit', 'New password'); ?>
                    <p class="hint">Leave the password empty to keep the current one.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-action="save-staff">Save</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>

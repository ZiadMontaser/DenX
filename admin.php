<?php
require __DIR__ . '/app/views/admin_parts.php';

$user = require_page(ROLE_ADMIN);
?>
<!doctype html>
<html lang="en">

<head>
<?php admin_head('Admin'); ?>
</head>

<body>
    <?php echo admin_bar($user, array('stats' => array('stats', 'Statistics'), 'app_data' => array('hdd', 'App Data'))); ?>

    <div id="stats" class="admin-section">
        <?php echo stats_nav(array(
            'tab-overview' => array('dashboard', 'Patients'),
            'tab-diagnosis' => array('search', 'Diagnosis'),
            'tab-treatment' => array('heart', 'Treatment'),
            'tab-visits' => array('user', 'Visits Demographics'),
        )); ?>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="tab-overview"><?php echo patients_panel(); ?></div>
            <?php require __DIR__ . '/app/views/report_tabs.php'; ?>
        </div>
    </div>

    <?php echo backup_section(); ?>
</body>

</html>

<?php
require __DIR__ . '/../../app/backup.php';

require_role(ROLE_ADMIN, ROLE_SUPER);
set_time_limit(0);
$file = create_backup(config('db_name'));

while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Cache-Control: no-store');
readfile($file);

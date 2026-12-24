<?php
require __DIR__ . '/../../app/backup.php';

require_role_post(ROLE_ADMIN, ROLE_SUPER);
set_time_limit(0);

$upload = isset($_FILES['backup']) ? $_FILES['backup'] : null;
if (!$upload || in_array($upload['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)) {
    fail('The backup file is missing or too large. The limit is upload_max_filesize ('
        . ini_get('upload_max_filesize') . ') and post_max_size (' . ini_get('post_max_size') . ') in php.ini.');
}
if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
    fail('Please choose a backup file.');
}
$safety = restore_backup($upload['tmp_name']);
json_out(array('ok' => true, 'safety' => basename($safety)));

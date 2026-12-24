<?php
/**
 * DenX configuration.
 *
 * Copy this file to config/config.php and fill in your values.
 * config/config.php is ignored by git: never commit real passwords.
 */
return array(
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'denx',

    // Connection character set.
    //   Fresh install (database created from database/denx.sql): use 'utf8mb4'.
    //   Upgrading a clinic that already has data: leave it ''. Older versions
    //   never set a charset, so changing it can garble names already stored
    //   in Arabic or with accents.
    'db_charset' => '',

    // Folder containing mysql and mysqldump, used by Backup / Restore.
    // '' = look next to htdocs as XAMPP installs it, then on the PATH.
    'mysql_bin' => '',

    // Where backups are written. '' = the backups/ folder of the application.
    // A folder outside the web root is safer still.
    'backup_dir' => '',
);

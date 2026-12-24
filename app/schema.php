<?php
/**
 * Database upgrades for existing installations.
 *
 * Every step checks the live schema first, so running this repeatedly is safe.
 * It only ever ADDS missing tables, columns and indexes; it never changes or
 * removes existing data.
 */

/** Per-visit note tables: one row per visit. Also used by database/denx.sql. */
function denx_note_tables_sql()
{
    $tables = array(
        'complaints'     => array('Complaint', 'Frequency', 'Duration'),
        'vital_signs'    => array('Temp', 'GCS', 'Pulse', 'Resp', 'BP_sys', 'BP_dia'),
        'treatment_plan' => array('Plan', 'Advice'),
        'examinations'   => array('Dental', 'Intra_oral', 'extra_oral', 'dental_findings', 'dental_procedures', 'OMFS', 'Orthodontic'),
        'soc_hist'       => array('Family', 'soc', 'travel'),
        'med_hist'       => array('Medication', 'Allergies'),
    );
    $sql = array();
    foreach ($tables as $table => $fields) {
        $lines = array("  `Patient_ID` int(11) NOT NULL", "  `Visit_ID` int(11) NOT NULL");
        foreach ($fields as $field) {
            $lines[] = $table === 'vital_signs'
                ? "  `$field` varchar(60) NOT NULL"
                : "  `$field` text NOT NULL";
        }
        $lines[] = "  PRIMARY KEY (`Patient_ID`, `Visit_ID`)";
        $lines[] = "  KEY `Visit_ID` (`Visit_ID`)";
        $lines[] = "  CONSTRAINT `{$table}_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`)";
        $lines[] = "  CONSTRAINT `{$table}_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE";
        $sql[$table] = "CREATE TABLE IF NOT EXISTS `$table` (\n" . implode(",\n", $lines) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }
    return $sql;
}

function denx_table_exists($table)
{
    return (int) db_value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', array($table)) > 0;
}

function denx_column_exists($table, $column)
{
    return (int) db_value('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', array($table, $column)) > 0;
}

/** Bring the current database up to date. Returns a list of the changes made. */
function denx_migrate()
{
    $done = array();

    foreach (denx_note_tables_sql() as $table => $sql) {
        if (!denx_table_exists($table)) {
            db()->query($sql);
            $done[] = "created table $table";
        }
    }

    $columns = array(
        'patients' => array(
            'sn' => "varchar(60) NOT NULL DEFAULT ''",
        ),
        'staff' => array(
            'sex'         => "varchar(22) NOT NULL DEFAULT ''",
            'birthdate'   => "date NOT NULL DEFAULT '0000-00-00'",
            'address'     => "varchar(512) NOT NULL DEFAULT ''",
            'nationality' => "varchar(120) NOT NULL DEFAULT ''",
            'phone'       => "varchar(60) NOT NULL DEFAULT ''",
            'ssn'         => "varchar(60) NOT NULL DEFAULT ''",
            'hidden'      => 'tinyint(1) NOT NULL DEFAULT 0',
        ),
    );
    foreach ($columns as $table => $defs) {
        foreach ($defs as $column => $def) {
            if (!denx_column_exists($table, $column)) {
                db()->query("ALTER TABLE `$table` ADD COLUMN `$column` $def");
                $done[] = "added column $table.$column";
            }
        }
    }

    // The calendars load one month at a time; this keeps that fast.
    $indexed = (int) db_value("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'visits' AND column_name = 'start' AND seq_in_index = 1");
    if (!$indexed) {
        db()->query('ALTER TABLE `visits` ADD INDEX `visits_start` (`start`)');
        $done[] = 'added index visits.start';
    }

    return $done;
}

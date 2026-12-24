<?php
require __DIR__ . '/../../app/tables.php';

require_role(ROLE_RECEPTIONIST);
table_out('staff', array('id', 'name'), 'type = ' . ROLE_DENTIST . ' AND hidden = 0');

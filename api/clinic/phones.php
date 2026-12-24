<?php
require __DIR__ . '/../../app/tables.php';

require_role(ROLE_SUPER);
table_out('phones', array('phone', 'description', 'id'));

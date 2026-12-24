<?php
require __DIR__ . '/app/bootstrap.php';

$user = current_user();
redirect($user ? home_page($user['type']) : 'login.php');

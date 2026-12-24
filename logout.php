<?php
require __DIR__ . '/app/bootstrap.php';

start_session();
$_SESSION = array();
setcookie(session_name(), '', time() - 3600, '/');
session_destroy();
redirect('login.php');

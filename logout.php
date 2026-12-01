<?php
require_once __DIR__ . '/config/functions.php';
sessionStart();
session_unset();
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header('Location: ' . APP_URL . '/login.php');
exit;

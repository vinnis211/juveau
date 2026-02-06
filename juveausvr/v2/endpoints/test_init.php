<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

echo "Before init require...<br>";

require_once('../../../assets/init.php');

echo "After init require...<br>";
?>

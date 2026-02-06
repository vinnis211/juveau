<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

echo "Starting test<br>";

$path_root = dirname(__DIR__) . '/';
echo "Path root: " . $path_root . "<br>";

@ini_set('session.cookie_httponly',1);
@ini_set('session.use_only_cookies',1);

echo "INI settings applied<br>";

if (!version_compare(PHP_VERSION, '7.1.0', '>=')) {
    exit("Required PHP_VERSION >= 7.1.0 , Your PHP_VERSION is : " . PHP_VERSION . "<br>");
}

echo "PHP version ok<br>";

if (!function_exists("mysqli_connect")) {
    exit("MySQLi is required<br>");
}

echo "mysqli_connect() function exists<br>";

date_default_timezone_set('UTC');

echo "Date timezone set<br>";

// session_start();  // Still commented for now
@ini_set('gd.jpeg_ignore_warning', 1);

echo "Test done<br>";
?>

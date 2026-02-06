<?php
$path_root = dirname(__DIR__) . '/';

@ini_set('session.cookie_httponly',1);
@ini_set('session.use_only_cookies',1);
if (!version_compare(PHP_VERSION, '7.1.0', '>=')) {
    exit("Required PHP_VERSION >= 7.1.0 , Your PHP_VERSION is : " . PHP_VERSION . "\n");
}
if (!function_exists("mysqli_connect")) {
    exit("MySQLi is required to run the application, please contact your hosting to enable php mysqli.");
}
date_default_timezone_set('UTC');
// session_start();
@ini_set('gd.jpeg_ignore_warning', 1);
//require_once($path_root . 'assets/libraries/DB/vendor/joshcam/mysqli-database-class/MySQL-Maria.php');
//require_once($path_root . 'assets/includes/cache.php');
//require_once($path_root . 'assets/includes/functions_general.php');
//require_once($path_root . 'assets/includes/tabels.php');
//require_once($path_root . 'assets/includes/functions_one.php');
//require_once($path_root . 'assets/includes/functions_two.php');
//require_once($path_root . 'assets/includes/functions_three.php');
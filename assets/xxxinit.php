<?php


$path_root = dirname(__DIR__) . '/';
define('WO_ROOT', dirname(__DIR__, 1) . '/');

require_once($path_root . 'assets/libraries/DB/vendor/joshcam/mysqli-database-class/MySQL-Maria.php');
require_once($path_root . 'assets/includes/cache.php');
require_once($path_root . 'assets/includes/functions_general.php');
require_once($path_root . 'assets/includes/tabels.php');
require_once($path_root . 'assets/includes/functions_one.php');
require_once($path_root . 'assets/includes/functions_two.php');
require_once($path_root . 'assets/includes/functions_three.php');

/*
// Basic PHP environment
@ini_set('session.cookie_httponly', 1);
@ini_set('session.use_only_cookies', 1);

date_default_timezone_set('UTC');

// Connect to MySQL manually
// Set YOUR database values here!!!
$db_host = 'localhost';  // usually localhost
$db_user = 'juvelupl_vinnis211'; 
$db_pass = 'Vlb3145336502!a';
$db_name = 'juvelupl_juveau';

// Create global SQL connection
$sqlConnect = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

global $wo;
$wo['sqlConnect'] = $sqlConnect;

// Make sure it's not null
if (!$sqlConnect) {
    die('Database connection failed: ' . mysqli_connect_error());
}


// Create WoWonder's Database Object
//require_once($path_root . 'assets/libraries/DB/vendor/joshcam/mysqli-database-class/MysqliDb.php'); // <-- different file!!

//$GLOBALS['db'] = new MysqliDb([
//    'host' => $db_host,
//    'username' => $db_user,
//    'password' => $db_pass,
//    'db' => $db_name,
//    'charset' => 'utf8mb4'
// ]);

//global $db;
//$db = $GLOBALS['db'];

//require_once($path_root . 'assets/libraries/DB/vendor/joshcam/mysqli-database-class/MySQL-Maria.php');
//global $mysqlMaria;
//$mysqlMaria = new MySQL_Maria();

//global $mysqli;
//$mysqli = $sqlConnect;

// Load WoWonder libraries
require_once($path_root . 'assets/libraries/DB/vendor/joshcam/mysqli-database-class/MySQL-Maria.php');
require_once($path_root . 'assets/includes/cache.php');
require_once($path_root . 'assets/includes/functions_general.php');
require_once($path_root . 'assets/includes/tabels.php');
require_once($path_root . 'assets/includes/functions_one.php');
require_once($path_root . 'assets/includes/functions_two.php');
require_once($path_root . 'assets/includes/functions_three.php');

// --- Ensure $wo['config'] is initialized properly ---
if (!isset($wo['config']) || !is_array($wo['config'])) {
    $wo['config'] = [];
}

// --- Fallback defaults for required config values (adjust as needed) ---
$wo['config'] += [
    'userDefaultCover'   => 'upload/photos/d-cover.jpg',
    'userDefaultAvatar'  => 'upload/photos/d-avatar.jpg',
    'userDefaultFAvatar' => 'upload/photos/f-avatar.jpg',
    'membership_system'  => 0,
    'prevent_system'     => 0,
];

// --- Initialize dummy cache object if not already present ---
if (!isset($cache)) {
    $cache = new stdClass();
    $cache->delete = function ($key, $type = 'object') {
        // No-op fallback for cache()
    };
}
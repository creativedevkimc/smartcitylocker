<?php
/**
 * File:        database.php
 * Description: Database connection configuration, BASE_URL auto-detection,
 *              session initialization, and authentication helper functions.
 * Author:      Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

// db credentials - change these for your setup
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_locker_db');

// auto-detect the base URL so it works on any port or subfolder
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
// if we're inside a subfolder like /config, go up one level to the project root
if (in_array(basename($scriptDir), ['config', 'records', 'transactions', 'reports', 'includes', 'database'])) {
    $scriptDir = str_replace('\\', '/', dirname($scriptDir));
}
define('BASE_URL', rtrim($scriptDir, '/'));

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Could not connect to database: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// make sure session is running with strict cookie settings
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

$secureCookie = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// prevent browsers from caching authenticated pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: interest-cohort=()');

function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }
}
?>

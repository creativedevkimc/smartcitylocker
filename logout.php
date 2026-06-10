<?php
/**
 * File:        logout.php
 * Description: Destroys the current admin session and redirects to the
 *              login page.
 * Author:      Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once 'config/database.php';

// clear all session data
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();
header("Location: " . BASE_URL . "/index.php");
exit();
?>

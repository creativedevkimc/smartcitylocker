<?php
/**
 * File:        user_delete.php
 * Description: Delete user (commuter) — checks for dependent contracts before
 *              allowing deletion; redirects with flash message.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// cant delete if they have contracts in the system
$hasContracts = $conn->query("SELECT COUNT(*) as c FROM contracts WHERE user_id=$id")->fetch_assoc();

if ($hasContracts['c'] > 0) {
    setFlashMessage('danger', 'This user has contracts on file. Remove those first.');
    redirect('users.php');
    exit;
}

// check for user reports
$reportTable = $conn->query("SHOW TABLES LIKE 'user_reports'");
if ($reportTable->num_rows > 0) {
    $hasReports = $conn->query("SELECT COUNT(*) as c FROM user_reports WHERE user_id=$id")->fetch_assoc();
    if ($hasReports['c'] > 0) {
        setFlashMessage('danger', 'This user has issue reports on file. Remove those first.');
        redirect('users.php');
        exit;
    }
}

try {
    $del = $conn->prepare("DELETE FROM users WHERE user_id=?");
    $del->bind_param("i", $id);
    $del->execute();
    setFlashMessage('success', 'User removed.');
    $del->close();
} catch (mysqli_sql_exception $e) {
    setFlashMessage('danger', 'Cannot delete user: they still have linked records.');
}

redirect('users.php');
?>

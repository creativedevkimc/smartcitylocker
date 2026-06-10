<?php
/**
 * File:        station_delete.php
 * Description: Delete transit station — checks for dependent lockers and staff
 *              before allowing deletion; redirects with flash message.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// check for lockers
$lockerCount = $conn->query("SELECT COUNT(*) as n FROM lockers WHERE station_id=$id")->fetch_assoc();
if ($lockerCount['n'] > 0) {
    setFlashMessage('danger', 'Station still has lockers. Delete or move them first.');
    redirect('stations.php');
    exit;
}

// check for maintenance staff assigned to this station
$staffCount = $conn->query("SELECT COUNT(*) as n FROM maintenance_staff WHERE station_id=$id")->fetch_assoc();
if ($staffCount['n'] > 0) {
    setFlashMessage('danger', 'Station still has maintenance staff assigned. Reassign them first.');
    redirect('stations.php');
    exit;
}

try {
    $q = $conn->prepare("DELETE FROM stations WHERE station_id=?");
    $q->bind_param("i", $id);
    $q->execute();
    setFlashMessage('success', 'Station deleted.');
    $q->close();
} catch (mysqli_sql_exception $e) {
    setFlashMessage('danger', 'Cannot delete station: it still has linked records.');
}
redirect('stations.php');
?>

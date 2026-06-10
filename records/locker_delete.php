<?php
/**
 * File:        locker_delete.php
 * Description: Delete locker unit — checks for dependent contracts and tickets
 *              before allowing deletion; redirects with flash message.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// check for any contracts linked to this locker
$contractCount = $conn->query("SELECT COUNT(*) as n FROM contracts WHERE locker_id=$id")->fetch_assoc();
if ($contractCount['n'] > 0) {
    setFlashMessage('danger', 'This locker has contracts on record. Remove them first.');
    redirect('lockers.php');
    exit;
}

// check for maintenance tickets linked to this locker
$ticketCount = $conn->query("SELECT COUNT(*) as n FROM maintenance_tickets WHERE locker_id=$id")->fetch_assoc();
if ($ticketCount['n'] > 0) {
    setFlashMessage('danger', 'This locker has maintenance tickets on record. Remove them first.');
    redirect('lockers.php');
    exit;
}

try {
    $rm = $conn->prepare("DELETE FROM lockers WHERE locker_id=?");
    $rm->bind_param("i", $id);
    $rm->execute();
    setFlashMessage('success', 'Locker deleted.');
    $rm->close();
} catch (mysqli_sql_exception $e) {
    setFlashMessage('danger', 'Cannot delete locker: it still has linked records.');
}
redirect('lockers.php');
?>

<?php
/**
 * File:        staff_delete.php
 * Description: Delete maintenance staff — checks for dependent tickets before
 *              allowing deletion; redirects with flash message.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// check if they have open or in-progress maintenance tickets
$ticketCheck = $conn->prepare("SELECT COUNT(*) as cnt FROM maintenance_tickets WHERE staff_id=? AND status IN ('Open','In Progress')");
$ticketCheck->bind_param("i", $id);
$ticketCheck->execute();
$ticketCount = $ticketCheck->get_result()->fetch_assoc();
$ticketCheck->close();
if ($ticketCount['cnt'] > 0) {
    setFlashMessage('danger', 'This staff member has open or in-progress maintenance tickets. Resolve or reassign them first.');
    redirect('staff.php');
    exit;
}

try {
    $del = $conn->prepare("DELETE FROM maintenance_staff WHERE staff_id=?");
    $del->bind_param("i", $id);
    $del->execute();
    setFlashMessage('success', 'Staff member removed.');
    $del->close();
} catch (mysqli_sql_exception $e) {
    setFlashMessage('danger', 'Cannot delete staff member: they still have linked records.');
}
redirect('staff.php');
?>

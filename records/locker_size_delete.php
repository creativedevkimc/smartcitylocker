<?php
/**
 * File:        locker_size_delete.php
 * Description: Delete locker category — checks for dependent lockers before
 *              allowing deletion; redirects with flash message.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// make sure no lockers are using this size before we delete
$count = $conn->query("SELECT COUNT(*) as total FROM lockers WHERE category_id=$id")->fetch_assoc();
if ($count['total'] > 0) {
    setFlashMessage('danger', 'Lockers are still assigned to this category. Reassign them first.');
    redirect('locker_sizes.php');
    exit;
}

try {
    $del = $conn->prepare("DELETE FROM locker_categories WHERE category_id=?");
    $del->bind_param("i", $id);
    $del->execute();
    setFlashMessage('success', 'Category removed.');
    $del->close();
} catch (mysqli_sql_exception $e) {
    setFlashMessage('danger', 'Cannot delete category: it still has linked records.');
}
redirect('locker_sizes.php');
?>

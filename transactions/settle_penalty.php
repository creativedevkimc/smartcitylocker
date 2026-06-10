<?php
/**
 * File:        settle_penalty.php
 * Description: Settle Penalty action — marks an unsettled cancellation penalty
 *              as paid and reactivates the suspended user.
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../records/users.php');
}

if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid form submission. Please reload and try again.');
    redirect('../records/users.php');
}

$cancellationId = intval($_POST['cancellation_id'] ?? 0);
$userId = intval($_POST['user_id'] ?? 0);

if ($cancellationId == 0 || $userId == 0) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('../records/users.php');
}

// Verify the cancellation exists, belongs to this user, and is unsettled
$cancel = $conn->query("
    SELECT ca.* FROM cancellations ca
    JOIN contracts c ON ca.contract_id=c.contract_id
    WHERE ca.cancellation_id=$cancellationId AND c.user_id=$userId AND ca.settled=0
")->fetch_assoc();

if (!$cancel) {
    setFlashMessage('danger', 'Penalty not found or already settled.');
    redirect("../records/user_view.php?id=$userId");
}

// Mark as settled
$now = date('Y-m-d H:i:s');
$upd = $conn->prepare("UPDATE cancellations SET settled=1, settled_datetime=? WHERE cancellation_id=?");
$upd->bind_param("si", $now, $cancellationId);
$upd->execute();
$upd->close();

$msg = "Penalty of " . formatCurrency($cancel['penalty_amount']) . " has been marked as settled.";

// Check if user should be reactivated
$userStatus = $conn->query("SELECT status FROM users WHERE user_id=$userId")->fetch_assoc();
if ($userStatus && $userStatus['status'] === 'Suspended') {
    // Check for remaining unsettled penalties
    $remainingPenalties = $conn->query("
        SELECT COUNT(*) as cnt FROM cancellations ca
        JOIN contracts c ON ca.contract_id=c.contract_id
        WHERE c.user_id=$userId AND ca.penalty_amount > 0 AND ca.settled=0
    ")->fetch_assoc();

    // Check for remaining overdue contracts
    $remainingOverdue = $conn->query("
        SELECT COUNT(*) as cnt FROM contracts
        WHERE user_id=$userId AND status IN ('Active','Extended') AND end_datetime < NOW()
    ")->fetch_assoc();

    if ($remainingPenalties['cnt'] == 0 && $remainingOverdue['cnt'] == 0) {
        $conn->query("UPDATE users SET status='Active' WHERE user_id=$userId");
        $msg .= " User account has been reactivated.";
    }
}

setFlashMessage('success', $msg);
redirect("../records/user_view.php?id=$userId");
?>

<?php
/**
 * File:        contract_view.php
 * Description: View contract details — shows rental agreement info, user, locker,
 *              booking/return/extension/cancellation audit trail.
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View Contract';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// big join to get everything we need in one query
$contract = $conn->query("
    SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name, u.commuter_number, u.email_address,
           u.status as user_status,
           l.locker_code, s.station_name, lc.size_name, lc.hourly_rate, lc.daily_rate,
           CASE WHEN c.status IN ('Active','Extended') AND c.end_datetime < NOW() THEN 'Overdue' ELSE c.status END as display_status
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE c.contract_id=$id")->fetch_assoc();

if (!$contract) {
    setFlashMessage('danger', 'Contract not found.');
    redirect('contracts.php');
}

// pull transaction logs separately
$bookingLogs = $conn->query("SELECT * FROM bookings WHERE contract_id=$id");
$extLogs = $conn->query("SELECT * FROM extensions WHERE contract_id=$id");
$returnLog = $conn->query("SELECT * FROM returns WHERE contract_id=$id")->fetch_assoc();
$cancelLog = $conn->query("SELECT * FROM cancellations WHERE contract_id=$id")->fetch_assoc();
?>

<div class="page-header">
    <h3>
        <i class="bi bi-file-earmark-text"></i> Contract: <?= $contract['contract_number'] ?>
    </h3>
    <div>
        <?php if (in_array($contract['display_status'], ['Active', 'Extended', 'Overdue'])): ?>
            <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $id ?>"
               class="btn btn-success">
                <i class="bi bi-box-arrow-in-left"></i> Checkout / Return
            </a>
        <?php endif; ?>
        <?php if (in_array($contract['display_status'], ['Active', 'Extended'])): ?>
            <a href="<?= BASE_URL ?>/transactions/cancel_booking.php?contract_id=<?= $id ?>"
               class="btn btn-danger">
                <i class="bi bi-x-circle"></i> Cancel
            </a>
            <a href="contract_edit.php?id=<?= $id ?>"
               class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
        <?php endif; ?>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="row align-items-start">
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">Contract Details</div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td class="detail-label">Contract No:</td>
                        <td><?= $contract['contract_number'] ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">User:</td>
                        <td><?= $contract['user_name'] ?> (<?= $contract['commuter_number'] ?>)</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Email Address:</td>
                        <td><?= $contract['email_address'] ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">User Status:</td>
                        <td><?= getStatusBadge($contract['user_status']) ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Locker:</td>
                        <td><?= $contract['locker_code'] ?> (<?= $contract['size_name'] ?>)</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Station:</td><td><?= $contract['station_name'] ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Type:</td>
                        <td><?= $contract['rental_type'] ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Start:</td>
                        <td><?= formatDateTime($contract['start_datetime']) ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">End:</td>
                        <td><?= formatDateTime($contract['end_datetime']) ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Returned:</td>
                        <td><?= formatDateTime($contract['actual_return_datetime']) ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Amount:</td>
                        <td><strong><?= formatCurrency($contract['total_amount']) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Status:</td>
                        <td><?= getStatusBadge($contract['display_status']) ?></td>
                    </tr>
                    <tr>
                        <td class="detail-label">Notes:</td>
                        <td><?= $contract['notes'] ?: 'N/A' ?></td>
                    </tr>
                </table>
            </div>
        </div>
        <?php if ($contract['display_status'] == 'Overdue'):
            // Calculate live penalty estimate
            $now = new DateTime();
            $due = new DateTime($contract['end_datetime']);
            $overdue = $due->diff($now);
            $rate = ($contract['rental_type'] == 'Hourly') ? $contract['hourly_rate'] : $contract['daily_rate'];
            if ($contract['rental_type'] == 'Hourly') {
                $totalOverdueHours = ($overdue->days * 24) + $overdue->h + ($overdue->i > 0 ? 1 : 0);
                $totalOverdueHours = max(1, $totalOverdueHours);
                $penaltyAmount = $totalOverdueHours * $rate * 1.5;
                $overdueLabel = $totalOverdueHours . ' hour' . ($totalOverdueHours > 1 ? 's' : '');
                $rateLabel = formatCurrency($rate) . '/hr';
            } else {
                $remainMs = ($overdue->h * 3600) + ($overdue->i * 60) + $overdue->s;
                $totalOverdueDays = $overdue->days + ($remainMs > 0 ? 1 : 0);
                $totalOverdueDays = max(1, $totalOverdueDays);
                $penaltyAmount = $totalOverdueDays * $rate * 1.5;
                $overdueLabel = $totalOverdueDays . ' day' . ($totalOverdueDays > 1 ? 's' : '');
                $rateLabel = formatCurrency($rate) . '/day';
            }
            $estimatedTotal = $contract['total_amount'] + $penaltyAmount;
        ?>
        <div class="card mb-3 border-danger">
            <div class="card-header bg-danger text-white"><i class="bi bi-exclamation-triangle"></i> Overdue Penalty Estimate</div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="text-muted w-50-cell">Overdue By:</td>
                        <td class="fw-bold"><?= $overdueLabel ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Rate:</td>
                        <td><?= $rateLabel ?> × 1.5 penalty</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Estimated Penalty:</td>
                        <td class="fw-bold text-danger">+ <?= formatCurrency($penaltyAmount) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Original Amount:</td>
                        <td><?= formatCurrency($contract['total_amount']) ?></td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold">Estimated Total Due:</td>
                        <td class="fw-bold text-danger fs-5"><?= formatCurrency($estimatedTotal) ?></td>
                    </tr>
                </table>
                <p class="text-muted mt-2 mb-0">
                    <small>
                        <i class="bi bi-info-circle"></i> This is a live estimate. The final amount will be calculated when the return is processed.
                    </small>
                </p>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($contract['display_status'] == 'Cancelled' && $cancelLog && $cancelLog['penalty_amount'] > 0):
            // Show overdue penalty details for cancelled contracts that were overdue
            $overdueEnd = new DateTime($contract['end_datetime']);
            $cancelledAt = new DateTime($contract['actual_return_datetime'] ?: $cancelLog['cancelled_datetime']);
            $overdueInterval = $overdueEnd->diff($cancelledAt);
            $rate = ($contract['rental_type'] == 'Hourly') ? $contract['hourly_rate'] : $contract['daily_rate'];
            if ($contract['rental_type'] == 'Hourly') {
                $overdueUnits = ($overdueInterval->days * 24) + $overdueInterval->h + ($overdueInterval->i > 0 ? 1 : 0);
                $overdueUnits = max(1, $overdueUnits);
                $overdueLabel = $overdueUnits . ' hour' . ($overdueUnits > 1 ? 's' : '');
                $rateLabel = formatCurrency($rate) . '/hr';
            } else {
                $overdueUnits = $overdueInterval->days + ($overdueInterval->h > 0 || $overdueInterval->i > 0 ? 1 : 0);
                $overdueUnits = max(1, $overdueUnits);
                $overdueLabel = $overdueUnits . ' day' . ($overdueUnits > 1 ? 's' : '');
                $rateLabel = formatCurrency($rate) . '/day';
            }
        ?>
        <div class="card mb-3 border-danger">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-exclamation-triangle"></i> Overdue Penalty (at Cancellation)
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="text-muted w-50-cell">Was Overdue By:</td>
                        <td class="fw-bold"><?= $overdueLabel ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Rate:</td>
                        <td><?= $rateLabel ?> × 1.5 penalty</td></tr>
                    <tr><td class="text-muted">Penalty Charged:</td>
                        <td class="fw-bold text-danger"><?= formatCurrency($cancelLog['penalty_amount']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Original Amount:</td>
                        <td><?= formatCurrency($contract['total_amount']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Refund (after penalty):</td>
                        <td class="fw-bold"><?= formatCurrency($cancelLog['refund_amount']) ?></td>
                    </tr>
                    <?php if ($contract['user_status'] == 'Suspended'): ?>
                        <tr class="border-top">
                            <td class="text-muted">User Account:</td>
                            <td><span class="badge bg-danger">Suspended</span> — User was blocked due to overdue contract</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-clock-history"></i> Transaction History
            </div>
            <div class="card-body view-scroll-list">
                <?php if ($bookingLogs->num_rows > 0): ?>
                    <h6>Bookings</h6>
                    <?php while ($b = $bookingLogs->fetch_assoc()): ?>
                        <p class="mb-1"><small>Booked on <?= formatDateTime($b['booking_datetime']) ?> by <?= $b['booked_by'] ?></small></p>
                    <?php endwhile; ?>
                    <hr>
                <?php endif; ?>
                <?php if ($extLogs->num_rows > 0): ?>
                    <h6>Extensions</h6>
                    <?php while ($e = $extLogs->fetch_assoc()): ?>
                        <p class="mb-1"><small>Extended from <?= formatDateTime($e['old_end_datetime']) ?> to <?= formatDateTime($e['new_end_datetime']) ?> (+<?= formatCurrency($e['extension_amount']) ?>)</small></p>
                    <?php endwhile; ?>
                    <hr>
                <?php endif; ?>
                <?php if ($returnLog): ?>
                    <h6>Return / Checkout</h6>
                    <p class="mb-1"><small>Returned on <?= formatDateTime($returnLog['return_datetime']) ?></small></p>
                    <p class="mb-1"><small>Condition: <?= $returnLog['condition_notes'] ?: 'N/A' ?></small></p>
                    <?php if ($returnLog['penalty_amount'] > 0): ?>
                        <p class="mb-1"><small>Late Penalty: <?= formatCurrency($returnLog['penalty_amount']) ?></small></p>
                    <?php endif; ?>
                    <p class="mb-1"><small>Total Paid: <strong><?= formatCurrency($returnLog['total_paid']) ?></strong></small></p>
                    <hr>
                <?php endif; ?>
                <?php if ($cancelLog): ?>
                    <h6>Cancellation</h6>
                    <p class="mb-1"><small>Cancelled on <?= formatDateTime($cancelLog['cancelled_datetime']) ?></small></p>
                    <?php if (!empty($cancelLog['penalty_amount']) && $cancelLog['penalty_amount'] > 0): ?>
                        <p class="mb-1"><small>Overdue Penalty: <strong class="text-danger"><?= formatCurrency($cancelLog['penalty_amount']) ?></strong></small></p>
                        <p class="mb-1"><small>Original Amount: <?= formatCurrency($contract['total_amount']) ?></small></p>
                        <p class="mb-1"><small>Refund (after penalty): <strong><?= formatCurrency($cancelLog['refund_amount']) ?></strong></small></p>
                    <?php else: ?>
                        <?php
                            $refundPct = ($cancelLog['refund_amount'] == $contract['total_amount']) ? '100%' : '80%';
                        ?>
                        <p class="mb-1"><small>Refund: <strong><?= formatCurrency($cancelLog['refund_amount']) ?></strong> (<?= $refundPct ?> of total)</small></p>
                    <?php endif; ?>
                    <?php if ($cancelLog['reason']): ?>
                        <p class="mb-1"><small>Reason: <?= $cancelLog['reason'] ?></small></p>
                    <?php endif; ?>
                    <hr>
                <?php endif; ?>
                <?php if ($bookingLogs->num_rows == 0 && $extLogs->num_rows == 0 && !$returnLog && !$cancelLog): ?>
                    <p class="text-muted">No transaction history yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

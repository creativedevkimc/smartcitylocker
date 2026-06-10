<?php
/**
 * File:        user_view.php
 * Description: View user (commuter) details — shows user info, rental contract
 *              history, and Settle Penalty action for unsettled cancellations.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View User';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if ($id == 0) { redirect('users.php'); }

$user = $conn->query("SELECT * FROM users WHERE user_id=$id")->fetch_assoc();
if (!$user) {
    setFlashMessage('danger', 'User not found.');
    redirect('users.php');
}

// check for outstanding (unsettled) penalties
$penaltyResult = $conn->query("
    SELECT ca.*, c.contract_number
    FROM cancellations ca
    JOIN contracts c ON ca.contract_id=c.contract_id
    WHERE c.user_id=$id AND ca.penalty_amount > 0
    ORDER BY ca.settled ASC, ca.cancelled_datetime DESC");
$totalOutstanding = 0;
$penaltyRows = [];
while ($p = $penaltyResult->fetch_assoc()) {
    if (!$p['settled']) $totalOutstanding += $p['penalty_amount'];
    $penaltyRows[] = $p;
}

// check for overdue contracts (active/extended but past end_datetime)
$overdueContracts = $conn->query("
    SELECT c.contract_id, c.contract_number, l.locker_code, s.station_name, c.end_datetime
    FROM contracts c
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    WHERE c.user_id=$id AND c.status IN ('Active','Extended') AND c.end_datetime < NOW()
    ORDER BY c.end_datetime ASC");
$overdueRows = [];
while ($o = $overdueContracts->fetch_assoc()) { $overdueRows[] = $o; }

// also pull their rental history so we can show it below (with dynamic overdue status)
$rentalHistory = $conn->query("
    SELECT c.*, l.locker_code, s.station_name,
    CASE WHEN c.status IN ('Active','Extended') AND c.end_datetime < NOW() THEN 'Overdue' ELSE c.status END as display_status
    FROM contracts c
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    WHERE c.user_id=$id
    ORDER BY c.created_at DESC");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-person" aria-hidden="true"></i> User Details: <?= htmlspecialchars($user['commuter_number']) ?>
    </h3>
    <div>
        <a href="user_edit.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
        </a>
    </div>
</div>

<?php if (count($overdueRows) > 0): ?>
<div class="card mb-3 border-warning">
    <div class="card-header bg-warning text-dark">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= count($overdueRows) ?> Overdue Contract(s) — Action Required
    </div>
    <div class="card-body">
        <p class="text-muted mb-2">
            <small><i class="bi bi-info-circle"></i> This user has overdue contracts. They are blocked from booking or extending until settled via Checkout / Return.</small>
        </p>
        <div class="table-responsive">
        <table class="table table-sm mb-0" aria-label="Overdue contracts">
            <thead>
                <tr>
                    <th>Contract</th>
                    <th>Locker</th>
                    <th>Station</th>
                    <th>Due Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($overdueRows as $od): ?>
                <tr>
                    <td><a href="contract_view.php?id=<?= $od['contract_id'] ?>"><?= $od['contract_number'] ?></a></td>
                    <td><?= $od['locker_code'] ?></td>
                    <td><?= $od['station_name'] ?></td>
                    <td class="text-danger fw-bold"><?= formatDateTime($od['end_datetime']) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $od['contract_id'] ?>"
                           class="btn btn-success btn-sm">
                            <i class="bi bi-box-arrow-in-left"></i> Checkout / Return
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (count($penaltyRows) > 0): ?>
<div class="card mb-3 <?= $totalOutstanding > 0 ? 'border-danger' : 'border-success' ?>">
    <div class="card-header <?= $totalOutstanding > 0 ? 'bg-danger' : 'bg-success' ?> text-white">
        <?php if ($totalOutstanding > 0): ?>
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Outstanding Penalty Balance: <?= formatCurrency($totalOutstanding) ?>
        <?php else: ?>
            <i class="bi bi-check-circle" aria-hidden="true"></i> All Penalties Settled
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($totalOutstanding > 0): ?>
            <p class="text-muted mb-2">
                <small><i class="bi bi-ban"></i> This user has unsettled overdue penalties. Booking is blocked until the balance is settled at the counter.</small>
            </p>
        <?php endif; ?>
        <div class="table-responsive">
        <table class="table table-sm mb-0" aria-label="Penalty details">
            <thead>
                <tr>
                    <th>Contract</th>
                    <th>Penalty</th>
                    <th>Refund Given</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($penaltyRows as $pr): ?>
                <tr class="<?= $pr['settled'] ? 'table-success' : '' ?>">
                    <td><a href="contract_view.php?id=<?= $pr['contract_id'] ?>"><?= $pr['contract_number'] ?></a></td>
                    <td class="<?= $pr['settled'] ? '' : 'text-danger' ?> fw-bold"><?= formatCurrency($pr['penalty_amount']) ?></td>
                    <td><?= formatCurrency($pr['refund_amount']) ?></td>
                    <td><?= formatDateTime($pr['cancelled_datetime']) ?></td>
                    <td>
                        <?php if ($pr['settled']): ?>
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Settled</span>
                            <br><small class="text-muted"><?= formatDateTime($pr['settled_datetime']) ?></small>
                        <?php else: ?>
                            <span class="badge bg-danger"><i class="bi bi-clock"></i> Unsettled</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$pr['settled']): ?>
                            <form method="POST" action="<?= BASE_URL ?>/transactions/settle_penalty.php" style="display:inline" onsubmit="return confirm('Confirm: The commuter has paid the penalty of <?= formatCurrency($pr['penalty_amount']) ?> in person?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="cancellation_id" value="<?= $pr['cancellation_id'] ?>">
                                <input type="hidden" name="user_id" value="<?= $id ?>">
                                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-cash-coin"></i> Mark as Settled</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row align-items-start">
    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-info-circle" aria-hidden="true"></i> User Information
            </div>
            <div class="card-body">
                <table class="table table-borderless" aria-label="User details">
                    <tr><td class="detail-label">Commuter Number:</td><td><?= $user['commuter_number'] ?></td></tr>
                    <tr><td class="detail-label">Last Name:</td><td><?= $user['last_name'] ?></td></tr>
                    <tr><td class="detail-label">First Name:</td><td><?= $user['first_name'] ?></td></tr>
                    <tr><td class="detail-label">Email Address:</td><td><?= $user['email_address'] ?></td></tr>
                    <tr><td class="detail-label">Phone Number:</td><td><?= $user['phone_number'] ?></td></tr>
                    <tr><td class="detail-label">Address:</td><td><?= $user['address'] ?></td></tr>
                    <tr><td class="detail-label">Status:</td><td><?= getStatusBadge($user['status']) ?></td></tr>
                    <tr><td class="detail-label">Created:</td><td><?= formatDateTime($user['created_at']) ?></td></tr>
                    <tr><td class="detail-label">Updated:</td><td><?= formatDateTime($user['updated_at']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Contracts by this User
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="User contracts">
                    <thead>
                        <tr>
                            <th scope="col">Contract No.</th>
                            <th scope="col">Locker</th>
                            <th scope="col">Station</th>
                            <th scope="col">Period</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($rentalHistory->num_rows == 0): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No contracts found.</td></tr>
                    <?php else: while ($c = $rentalHistory->fetch_assoc()): ?>
                        <tr>
                            <td><a href="contract_view.php?id=<?= $c['contract_id'] ?>"><strong><?= $c['contract_number'] ?></strong></a></td>
                            <td><?= $c['locker_code'] ?></td>
                            <td><?= $c['station_name'] ?></td>
                            <td><?= date('M d', strtotime($c['start_datetime'])) ?> &ndash; <?= date('M d, Y', strtotime($c['end_datetime'])) ?></td>
                            <td><?= formatCurrency($c['total_amount']) ?></td>
                            <td><?= getStatusBadge($c['display_status']) ?></td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

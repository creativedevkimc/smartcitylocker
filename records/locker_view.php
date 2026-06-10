<?php
/**
 * File:        locker_view.php
 * Description: View locker unit details — shows locker info, station, category,
 *              and rental history (users who rented this locker).
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View Locker';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

// pull locker info with joined station and size data
$locker = $conn->query("SELECT l.*, s.station_name, s.station_code, lc.size_name, lc.hourly_rate, lc.daily_rate FROM lockers l JOIN stations s ON l.station_id=s.station_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE l.locker_id=$id")->fetch_assoc();
if (!$locker) {
    setFlashMessage('danger', 'Locker not found.');
    redirect('lockers.php');
}

// who has rented this locker?
$renters = $conn->query("SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name, u.commuter_number,
    CASE WHEN c.status IN ('Active','Extended') AND c.end_datetime < NOW() THEN 'Overdue' ELSE c.status END as display_status
    FROM contracts c JOIN users u ON c.user_id=u.user_id WHERE c.locker_id=$id ORDER BY c.created_at DESC");

// maintenance ticket history for this locker
$tickets = $conn->query("
    SELECT mt.*, CONCAT(ms.first_name,' ',ms.last_name) as staff_name, ms.staff_number,
    CONCAT(u.first_name,' ',u.last_name) as reported_by_name, u.commuter_number as reporter_number
    FROM maintenance_tickets mt
    LEFT JOIN maintenance_staff ms ON mt.staff_id=ms.staff_id
    LEFT JOIN users u ON mt.reported_by=u.user_id
    WHERE mt.locker_id=$id
    ORDER BY mt.reported_datetime DESC
");

// check if there are any open or in-progress tickets for this locker
$openTicketForLocker = $conn->query("SELECT ticket_id FROM maintenance_tickets WHERE locker_id=$id AND status IN ('Open','In Progress') ORDER BY FIELD(priority,'Urgent','High','Medium','Low'), reported_datetime LIMIT 1")->fetch_assoc();
$hasInProgressTicket = !empty($openTicketForLocker);
?>

<div class="page-header">
    <h3>
        <i class="bi bi-lock" aria-hidden="true"></i> Locker: <?= htmlspecialchars($locker['locker_code']) ?>
    </h3>
    <div>
        <a href="locker_edit.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Locker Information
            </div>
            <div class="card-body">
                <table class="table table-borderless" aria-label="Locker details">
                    <tr><td class="detail-label">Code:</td><td><?= htmlspecialchars($locker['locker_code']) ?></td></tr>
                    <tr><td class="detail-label">Station:</td><td><?= htmlspecialchars($locker['station_name']) ?></td></tr>
                    <tr><td class="detail-label">Category:</td><td><?= htmlspecialchars($locker['size_name']) ?></td></tr>
                    <tr><td class="detail-label">Floor:</td><td><?= htmlspecialchars($locker['floor_number']) ?></td></tr>
                    <tr><td class="detail-label">Number:</td><td><?= htmlspecialchars($locker['locker_number']) ?></td></tr>
                    <tr><td class="detail-label">Hourly Rate:</td><td><?= formatCurrency($locker['hourly_rate']) ?></td></tr>
                    <tr><td class="detail-label">Daily Rate:</td><td><?= formatCurrency($locker['daily_rate']) ?></td></tr>
                    <tr><td class="detail-label">Status:</td><td><?= getStatusBadge($locker['status']) ?></td></tr>
                    <tr><td class="detail-label">Created:</td><td><?= formatDateTime($locker['created_at']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-people" aria-hidden="true"></i> Users Who Rented This Locker
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="Locker rental history">
                    <thead><tr><th scope="col">Contract No.</th><th scope="col">User</th><th scope="col">Period</th><th scope="col">Amount</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php if ($renters->num_rows == 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Nobody has rented this locker yet.</td></tr>
                    <?php else: while ($c = $renters->fetch_assoc()): ?>
                        <tr>
                            <td><a href="contract_view.php?id=<?= $c['contract_id'] ?>"><strong><?= htmlspecialchars($c['contract_number']) ?></strong></a></td>
                            <td><?= htmlspecialchars($c['user_name']) ?> (<?= htmlspecialchars($c['commuter_number']) ?>)</td>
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

<!-- Maintenance Ticket History -->
<div class="row mt-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tools" aria-hidden="true"></i> Maintenance Ticket History</span>
                <?php if ($hasInProgressTicket): ?>
                    <a href="../transactions/resolve_ticket.php?ticket_id=<?= $openTicketForLocker['ticket_id'] ?>"
                       class="btn btn-sm btn-danger">
                        <i class="bi bi-check-circle" aria-hidden="true"></i> Resolve Ticket
                    </a>
                <?php else: ?>
                    <a href="../transactions/create_ticket.php"
                       class="btn btn-sm btn-danger">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i> Create Ticket
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="Maintenance ticket history">
                    <thead>
                        <tr>
                            <th scope="col">Ticket No.</th>
                            <th scope="col">Issue</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Staff Assigned</th>
                            <th scope="col">Reported</th>
                            <th scope="col">Resolved</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($tickets->num_rows == 0): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No maintenance tickets for this locker.</td></tr>
                    <?php else: while ($t = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $t['ticket_number'] ?></strong></td>
                            <td><?= $t['issue_type'] ?><?= $t['reported_by_name'] ? ' <small class="text-muted">(reported by ' . $t['reported_by_name'] . ')</small>' : '' ?></td>
                            <td><?= getStatusBadge($t['priority']) ?></td>
                            <td><?= $t['staff_name'] ? $t['staff_name'] . ' (' . $t['staff_number'] . ')' : '<span class="text-muted">Unassigned</span>' ?></td>
                            <td><?= formatDateTime($t['reported_datetime']) ?></td>
                            <td><?= $t['resolved_datetime'] ? formatDateTime($t['resolved_datetime']) : '<span class="text-muted">—</span>' ?></td>
                            <td><?= getStatusBadge($t['status']) ?></td>
                        </tr>
                        <?php if ($t['resolution_notes']): ?>
                        <tr>
                            <td></td>
                            <td colspan="6"><small class="text-muted"><i class="bi bi-chat-left-text" aria-hidden="true"></i> <strong>Resolution:</strong> <?= htmlspecialchars($t['resolution_notes']) ?></small></td>
                        </tr>
                        <?php endif; ?>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

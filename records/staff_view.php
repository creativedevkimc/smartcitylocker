<?php
/**
 * File:        staff_view.php
 * Description: View maintenance staff details — shows staff info, assigned
 *              station, and related maintenance tickets they resolved.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View Staff';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$staff = $conn->query("SELECT ms.*, s.station_name FROM maintenance_staff ms LEFT JOIN stations s ON ms.station_id=s.station_id WHERE ms.staff_id=$id")->fetch_assoc();
if (!$staff) {
    setFlashMessage('danger', 'Staff not found.');
    redirect('staff.php');
}

// tickets assigned to this person (include who reported the issue)
$tickets = $conn->query("SELECT mt.*, l.locker_code, CONCAT(u.first_name,' ',u.last_name) as reported_by_name, u.commuter_number FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id=l.locker_id LEFT JOIN users u ON mt.reported_by=u.user_id WHERE mt.staff_id=$id ORDER BY mt.reported_datetime DESC");

// check for open tickets so we can show a Reassign button in the header
$firstOpenTicket = $conn->query("SELECT ticket_id FROM maintenance_tickets WHERE staff_id=$id AND status IN ('Open','In Progress') ORDER BY FIELD(priority,'Urgent','High','Medium','Low'), reported_datetime LIMIT 1")->fetch_assoc();
?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-gear" aria-hidden="true"></i> Staff: <?= htmlspecialchars($staff['first_name']) ?> <?= htmlspecialchars($staff['last_name']) ?>
    </h3>
    <div>
        <?php if ($firstOpenTicket): ?>
            <a href="../transactions/resolve_ticket.php?ticket_id=<?= $firstOpenTicket['ticket_id'] ?>"
               class="btn btn-success">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Resolve / Reassign
            </a>
        <?php endif; ?>
        <a href="staff_edit.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
        </a>
    </div>
</div>

<div class="row align-items-start">
    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Staff Information
            </div>
            <div class="card-body">
                <table class="table table-borderless" aria-label="Staff details">
                    <tr><td class="detail-label">Staff No:</td><td><?= htmlspecialchars($staff['staff_number']) ?></td></tr>
                    <tr><td class="detail-label">Name:</td><td><?= htmlspecialchars($staff['first_name']) ?> <?= htmlspecialchars($staff['last_name']) ?></td></tr>
                    <tr><td class="detail-label">Email:</td><td style="word-break: break-all;"><?= htmlspecialchars($staff['email_address']) ?></td></tr>
                    <tr><td class="detail-label">Phone:</td><td><?= htmlspecialchars($staff['phone_number']) ?></td></tr>
                    <tr><td class="detail-label">Shift:</td><td><?= htmlspecialchars($staff['shift_schedule']) ?></td></tr>
                    <tr><td class="detail-label">Station:</td><td><?= $staff['station_name'] ? htmlspecialchars($staff['station_name']) : 'Unassigned' ?></td></tr>
                    <tr><td class="detail-label">Status:</td><td><?= getStatusBadge($staff['status']) ?></td></tr>
                    <tr><td class="detail-label">Added:</td><td><?= formatDateTime($staff['created_at']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <i class="bi bi-ticket-detailed" aria-hidden="true"></i> Assigned Tickets
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="Staff assigned tickets">
                    <thead>
                        <tr>
                            <th scope="col">Ticket #</th>
                            <th scope="col">Locker</th>
                            <th scope="col">Reported By</th>
                            <th scope="col">Issue</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Status</th>
                            <th scope="col">Reported</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($tickets->num_rows == 0): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No tickets assigned.</td></tr>
                    <?php else: while ($t = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($t['ticket_number']) ?></strong></td>
                            <td><?= htmlspecialchars($t['locker_code']) ?></td>
                            <td><?= $t['reported_by_name'] ? htmlspecialchars($t['reported_by_name']) . ' (' . htmlspecialchars($t['commuter_number']) . ')' : '<span class="text-muted">N/A</span>' ?></td>
                            <td><?= htmlspecialchars($t['issue_type']) ?></td>
                            <td><?= getStatusBadge($t['priority']) ?></td>
                            <td><?= getStatusBadge($t['status']) ?></td>
                            <td><?= formatDateTime($t['reported_datetime']) ?></td>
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

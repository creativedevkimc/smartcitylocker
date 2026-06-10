<?php
/**
 * File:        resolve_ticket.php
 * Description: Resolve Maintenance transaction — updates ticket with resolution
 *              notes, marks as Resolved, and sets locker back to Available.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Resolve Maintenance';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$resolveErr = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $resolveErr = 'Invalid form submission. Please reload and try again.';
    } else {
        $ticketId = intval($_POST['ticket_id']);
        $resNotes = sanitize($conn, $_POST['resolution_notes']);
    $newStatus = sanitize($conn, $_POST['new_status']);

    // (b) Read the maintenance ticket to review the reported issue (include station_id for staff validation)
    $ticket = $conn->query("SELECT mt.*, l.locker_id, l.station_id FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id=l.locker_id WHERE mt.ticket_id=$ticketId AND mt.status IN ('Open','In Progress')")->fetch_assoc();

    if (!$ticket) {
        $resolveErr = 'Ticket not found or already resolved.';
    }

    // (a) Read the maintenance staff record to verify who is fixing the locker
    // Allow reassignment if a new staff member is selected
    $reassignStaffId = !empty($_POST['reassign_staff_id']) ? intval($_POST['reassign_staff_id']) : null;

    if (empty($resolveErr)) {
        // If admin is reassigning to a new staff member
        if ($reassignStaffId) {
            $newStaff = $conn->query("SELECT * FROM maintenance_staff WHERE staff_id=$reassignStaffId AND status='Active'")->fetch_assoc();
            if (!$newStaff) {
                $resolveErr = 'Selected staff member is not active or does not exist.';
            } else {
                // Reassign the ticket to the new staff member
                $reassignStmt = $conn->prepare("UPDATE maintenance_tickets SET staff_id=? WHERE ticket_id=?");
                $reassignStmt->bind_param("ii", $reassignStaffId, $ticketId);
                $reassignStmt->execute();
                $reassignStmt->close();
                $ticket['staff_id'] = $reassignStaffId;
                $staffRecord = $newStaff;
            }
        } else {
            // No reassignment — verify existing staff
            if (empty($ticket['staff_id'])) {
                $resolveErr = 'No maintenance staff is assigned to this ticket. Please assign or reassign staff before resolving.';
            } else {
                $staffRecord = $conn->query("SELECT * FROM maintenance_staff WHERE staff_id=" . intval($ticket['staff_id']))->fetch_assoc();
                if (!$staffRecord) {
                    $resolveErr = 'Assigned maintenance staff record not found.';
                } elseif ($staffRecord['status'] == 'Inactive') {
                    $resolveErr = 'Assigned staff (' . $staffRecord['first_name'] . ' ' . $staffRecord['last_name'] . ') is inactive. Please reassign this ticket to an active staff member.';
                }
            }
        }
    }

    if (empty($resolveErr)) {
        $now = date('Y-m-d H:i:s');

        if ($newStatus == 'Resolved') {
            // (c) Record the resolution details and completion time in the maintenance ticket
            $upd = $conn->prepare("UPDATE maintenance_tickets SET status=?, resolution_notes=?, resolved_datetime=? WHERE ticket_id=?");
            $upd->bind_param("sssi", $newStatus, $resNotes, $now, $ticketId);
            $upd->execute();
            $upd->close();

            // (d) Record the updated staff availability status
            $updStaff = $conn->prepare("UPDATE maintenance_staff SET status='Active' WHERE staff_id=?");
            $updStaff->bind_param("i", $ticket['staff_id']);
            $updStaff->execute();
            $updStaff->close();

            // (e) Update the locker unit record — check if there's still an active contract
            $activeContract = $conn->query("SELECT * FROM contracts WHERE locker_id=" . $ticket['locker_id'] . " AND status IN ('Active','Extended')")->fetch_assoc();
            if ($activeContract) {
                // locker still has an active rental, set back to Occupied
                $updLocker = $conn->prepare("UPDATE lockers SET status='Occupied' WHERE locker_id=?");
                $updLocker->bind_param("i", $ticket['locker_id']);
                $updLocker->execute();
                $updLocker->close();
                setFlashMessage('success', "Ticket resolved! Locker set back to Occupied (active contract " . $activeContract['contract_number'] . " still exists). Staff " . $staffRecord['first_name'] . " " . $staffRecord['last_name'] . " is now available.");
            } else {
                // No active rental — but only restore to Available if station is Active AND category is Active
                $lockerParents = $conn->query("SELECT s.status as station_status, lc.status as category_status FROM lockers l JOIN stations s ON l.station_id=s.station_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE l.locker_id=" . intval($ticket['locker_id']))->fetch_assoc();
                $blockReasons = [];
                if ($lockerParents && $lockerParents['station_status'] !== 'Active') {
                    $blockReasons[] = "station is " . $lockerParents['station_status'];
                }
                if ($lockerParents && $lockerParents['category_status'] !== 'Active') {
                    $blockReasons[] = "category is " . $lockerParents['category_status'];
                }

                if (empty($blockReasons)) {
                    $updLocker = $conn->prepare("UPDATE lockers SET status='Available' WHERE locker_id=?");
                    $updLocker->bind_param("i", $ticket['locker_id']);
                    $updLocker->execute();
                    $updLocker->close();
                    setFlashMessage('success', "Ticket resolved! Locker is now available again. Staff " . $staffRecord['first_name'] . " " . $staffRecord['last_name'] . " is now available.");
                } else {
                    // Keep locker Out of Service because station or category is not Active
                    setFlashMessage('warning', "Ticket resolved! However, the locker remains Out of Service because " . implode(' and ', $blockReasons) . ". Staff " . $staffRecord['first_name'] . " " . $staffRecord['last_name'] . " is now available.");
                }
            }
        } else {
            // In Progress — only update status and notes, keep locker as Out of Service
            $upd = $conn->prepare("UPDATE maintenance_tickets SET status=?, resolution_notes=? WHERE ticket_id=?");
            $upd->bind_param("ssi", $newStatus, $resNotes, $ticketId);
            $upd->execute();
            $upd->close();

            // Ensure the locker stays Out of Service
            $updLocker2 = $conn->prepare("UPDATE lockers SET status='Out of Service' WHERE locker_id=?");
            $updLocker2->bind_param("i", $ticket['locker_id']);
            $updLocker2->execute();
            $updLocker2->close();

            setFlashMessage('success', "Ticket updated to: $newStatus. Locker remains Out of Service.");
        }
        redirect('../records/locker_view.php?id=' . $ticket['locker_id']);
    }
    }
}

require_once '../includes/header.php';

// get all tickets that still need resolving (include station_id for staff filtering)
$pendingTickets = $conn->query("
    SELECT mt.*, l.locker_code, lc.category_code, l.station_id, s.station_name,
    CONCAT(ms.first_name,' ',ms.last_name) as staff_name, ms.status as staff_status,
    CONCAT(u.first_name,' ',u.last_name) as reported_by_name, u.commuter_number
    FROM maintenance_tickets mt
    JOIN lockers l ON mt.locker_id=l.locker_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    JOIN stations s ON l.station_id=s.station_id
    LEFT JOIN maintenance_staff ms ON mt.staff_id=ms.staff_id
    LEFT JOIN users u ON mt.reported_by=u.user_id
    WHERE mt.status IN ('Open','In Progress')
    ORDER BY FIELD(mt.priority,'Urgent','High','Medium','Low'), mt.reported_datetime
");

// Staff for reassignment is now loaded dynamically via JavaScript based on the ticket's station

// Check if a specific ticket was pre-selected via URL parameter (e.g. from staff view/edit page)
$preselectedTicketId = intval($_GET['ticket_id'] ?? 0);
?>

<div class="page-header">
    <h3>
        <i class="bi bi-check-circle" aria-hidden="true"></i> Resolve Maintenance Issue
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if ($resolveErr): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $resolveErr ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-success text-white">
        <i class="bi bi-tools" aria-hidden="true"></i> Update Maintenance Ticket
    </div>
    <div class="card-body">
        <form method="POST" aria-label="Resolve maintenance ticket">
            <?= csrfField() ?>
            <div class="alert alert-info mb-3" role="status">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Setting status to &ldquo;Resolved&rdquo; will automatically make the locker available again.
            </div>
            <div class="mb-3">
                <label for="ticket_id" class="form-label"><strong>Select Ticket to Resolve</strong></label>
                <select name="ticket_id" id="ticket_id" class="form-select" required>
                    <option value="">
                        -- pick a ticket --
                    </option>
                    <?php while ($t = $pendingTickets->fetch_assoc()): ?>
                        <option value="<?= $t['ticket_id'] ?>"
                                data-station-id="<?= $t['station_id'] ?>"
                                <?= ($preselectedTicketId == $t['ticket_id']) ? 'selected' : '' ?>>
                            <?= $t['ticket_number'] ?> | <?= $t['locker_code'] ?> [<?= $t['category_code'] ?>] (<?= $t['station_name'] ?>) | <?= $t['issue_type'] ?> | <?= $t['priority'] ?> | Reported by: <?= $t['reported_by_name'] ? $t['reported_by_name'] . ' (' . $t['commuter_number'] . ')' : 'N/A' ?> | Staff: <?= $t['staff_name'] ?? 'Unassigned' ?><?= ($t['staff_status'] && $t['staff_status'] != 'Active') ? ' ⚠ ' . $t['staff_status'] : '' ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="reassign_staff_id" class="form-label"><strong>Reassign Staff (optional)</strong></label>
                <select name="reassign_staff_id" id="reassign_staff_id" class="form-select">
                    <option value="">
                        -- Select a ticket first --
                    </option>
                </select>
                <small class="text-muted">Only staff assigned to the same station as the locker are shown. Use this to reassign the ticket if the current staff is inactive or unavailable.</small>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="new_status" class="form-label"><strong>New Status</strong></label>
                    <select name="new_status" id="new_status" class="form-select" required>
                        <option value="In Progress">
                            In Progress
                        </option>
                        <option value="Resolved">
                            Resolved
                        </option>
                    </select>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="resolution_notes" class="form-label"><strong>Resolution Notes</strong></label>
                    <textarea name="resolution_notes" id="resolution_notes" class="form-control" rows="3" required placeholder="What was done to fix the issue?"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-success btn-lg">
                <i class="bi bi-check-circle" aria-hidden="true"></i> Update Ticket
            </button>
        </form>
    </div>
</div>

<script>
    document.getElementById('ticket_id').addEventListener('change', function() {
        const staffSelect = document.getElementById('reassign_staff_id');
        const selectedOption = this.options[this.selectedIndex];
        const stationId = selectedOption ? selectedOption.dataset.stationId : null;

        if (!stationId) {
            staffSelect.innerHTML = '<option value="">-- Select a ticket first --</option>';
            return;
        }

        staffSelect.innerHTML = '<option value="">Loading...</option>';
        fetch('get_station_staff.php?station_id=' + stationId)
            .then(r => r.json())
            .then(data => {
                // Helper: show nearest (same-city) fallback staff; only show other cities if no same-city staff
                function appendFallbackStaff(select, staffList) {
                    const sameCity = staffList.filter(s => s.city === data.station_city);
                    const otherCity = staffList.filter(s => s.city !== data.station_city);
                    if (sameCity.length > 0) {
                        const grp = document.createElement('optgroup');
                        grp.label = '\u2605 Nearby staff (same city)';
                        sameCity.forEach(s => {
                            const opt = document.createElement('option');
                            opt.value = s.staff_id;
                            opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.staff_number + ' \u2013 ' + s.shift_schedule + ') \u2014 ' + s.station_name + ', ' + s.city;
                            grp.appendChild(opt);
                        });
                        select.appendChild(grp);
                    } else if (otherCity.length > 0) {
                        // Only show other-city staff when no same-city staff are available
                        const grp = document.createElement('optgroup');
                        grp.label = 'Other staff (different city)';
                        otherCity.forEach(s => {
                            const opt = document.createElement('option');
                            opt.value = s.staff_id;
                            opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.staff_number + ' \u2013 ' + s.shift_schedule + ') \u2014 ' + s.station_name + ', ' + s.city;
                            grp.appendChild(opt);
                        });
                        select.appendChild(grp);
                    }
                }

                // Same-station staff available
                if (data.same_station.length > 0) {
                    staffSelect.innerHTML = '<option value="">-- Keep current staff --</option>';
                    const grp1 = document.createElement('optgroup');
                    grp1.label = 'Staff at this station';
                    data.same_station.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.staff_id;
                        opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.staff_number + ' \u2013 ' + s.shift_schedule + ')';
                        grp1.appendChild(opt);
                    });
                    staffSelect.appendChild(grp1);

                    // Also show other stations as extra options
                    if (data.other_stations.length > 0) {
                        appendFallbackStaff(staffSelect, data.other_stations);
                    }
                }
                // No same-station staff \u2014 show fallback grouped by proximity
                else if (data.other_stations.length > 0) {
                    staffSelect.innerHTML = '<option value="">-- No staff at this station, choose nearest available --</option>';
                    appendFallbackStaff(staffSelect, data.other_stations);
                }
                // No staff anywhere
                else {
                    staffSelect.innerHTML = '<option value="">-- No active staff available in the system --</option>';
                }
            })
            .catch(() => {
                staffSelect.innerHTML = '<option value="">-- Error loading staff --</option>';
            });
    });

    // Auto-trigger staff load if a ticket was pre-selected via URL
    <?php if ($preselectedTicketId): ?>
        document.addEventListener('DOMContentLoaded', function() {
            var ticketSelect = document.getElementById('ticket_id');
            if (ticketSelect.value) {
                ticketSelect.dispatchEvent(new Event('change'));
            }
        });
    <?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>

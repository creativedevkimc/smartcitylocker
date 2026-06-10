<?php
/**
 * File:        create_ticket.php
 * Description: Create Maintenance Ticket transaction — assigns staff, inserts
 *              ticket, sets locker to Out of Service, and optionally links
 *              pending user reports via AJAX.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Create Maintenance Ticket';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$ticketErr = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $ticketErr = 'Invalid form submission. Please reload and try again.';
    } else {
        $lockerId = intval($_POST['locker_id']);
        $reportedBy = !empty($_POST['reported_by']) ? intval($_POST['reported_by']) : null;
    $staffId = !empty($_POST['staff_id']) ? intval($_POST['staff_id']) : null;
    $issueType = sanitize($conn, $_POST['issue_type']);
    $desc = sanitize($conn, $_POST['description']);
    $priority = sanitize($conn, $_POST['priority']);

    // read the user record to verify the person reporting the issue
    if ($reportedBy) {
        $userQ = $conn->prepare("SELECT * FROM users WHERE user_id=?");
        $userQ->bind_param("i", $reportedBy);
        $userQ->execute();
        $userCheck = $userQ->get_result()->fetch_assoc();
        if (!$userCheck) {
            $ticketErr = 'Reporting user not found.';
        }
    }

    // make sure the locker actually exists
    if (empty($ticketErr)) {
        $lockerQ = $conn->prepare("SELECT * FROM lockers WHERE locker_id=?");
        $lockerQ->bind_param("i", $lockerId);
        $lockerQ->execute();
        $lockerCheck = $lockerQ->get_result()->fetch_assoc();
        if (!$lockerCheck) {
            $ticketErr = 'That locker does not exist.';
        }
    }

    // check if locker already has an open or in-progress maintenance ticket
    if (empty($ticketErr)) {
        $ticketQ = $conn->prepare("SELECT ticket_number FROM maintenance_tickets WHERE locker_id=? AND status IN ('Open', 'In Progress')");
        $ticketQ->bind_param("i", $lockerId);
        $ticketQ->execute();
        $existingTicket = $ticketQ->get_result()->fetch_assoc();
        if ($existingTicket) {
            $ticketErr = 'This locker already has an active maintenance ticket (' . $existingTicket['ticket_number'] . '). Resolve or close the existing ticket first.';
        }
    }

    // validate that assigned staff is active (staff from other stations allowed as fallback)
    if (empty($ticketErr) && $staffId) {
        $staffQ = $conn->prepare("SELECT * FROM maintenance_staff WHERE staff_id=? AND status='Active'");
        $staffQ->bind_param("i", $staffId);
        $staffQ->execute();
        $staffCheck = $staffQ->get_result()->fetch_assoc();
        if (!$staffCheck) {
            $ticketErr = 'Selected staff member is not active or does not exist.';
        }
    }

    if (empty($ticketErr)) {
        $tktNum = generateNumber('TKT', $conn, 'maintenance_tickets', 'ticket_number');

        // Build INSERT dynamically to handle NULL for reported_by and staff_id
        $cols = 'ticket_number, locker_id, issue_type, description, priority, status';
        $placeholders = "?, ?, ?, ?, ?, 'Open'";
        $types = 'sisss';
        $params = [$tktNum, $lockerId, $issueType, $desc, $priority];

        if ($reportedBy !== null) {
            $cols = 'ticket_number, locker_id, reported_by, issue_type, description, priority, status';
            $placeholders = "?, ?, ?, ?, ?, ?, 'Open'";
            $types = 'siisss';
            $params = [$tktNum, $lockerId, $reportedBy, $issueType, $desc, $priority];
        }
        if ($staffId !== null) {
            // Rebuild with staff_id included
            if ($reportedBy !== null) {
                $cols = 'ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status';
                $placeholders = "?, ?, ?, ?, ?, ?, ?, 'Open'";
                $types = 'siissss';
                $params = [$tktNum, $lockerId, $reportedBy, $staffId, $issueType, $desc, $priority];
            } else {
                $cols = 'ticket_number, locker_id, staff_id, issue_type, description, priority, status';
                $placeholders = "?, ?, ?, ?, ?, ?, 'Open'";
                $types = 'sissss';
                $params = [$tktNum, $lockerId, $staffId, $issueType, $desc, $priority];
            }
        }

        $ins = $conn->prepare("INSERT INTO maintenance_tickets ($cols) VALUES ($placeholders)");
        $ins->bind_param($types, ...$params);

        if ($ins->execute()) {
            // put the locker out of service while its being fixed
            $updLck = $conn->prepare("UPDATE lockers SET status='Out of Service' WHERE locker_id=?");
            $updLck->bind_param("i", $lockerId);
            $updLck->execute();

            // cancel ALL active/extended/overdue contracts on this locker (only ones that have already started, not future-dated)
            $activeQ = $conn->prepare("SELECT c.*, lc.hourly_rate, lc.daily_rate FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE c.locker_id=? AND c.status IN ('Active','Extended') AND c.start_datetime <= NOW()");
            $activeQ->bind_param("i", $lockerId);
            $activeQ->execute();
            $activeContracts = $activeQ->get_result();
            $cancelledCount = 0;
            $cancelDetails = '';

            while ($activeContract = $activeContracts->fetch_assoc()) {
                $penaltyAmt = 0;
                $nowDt = new DateTime();
                $dueDt = new DateTime($activeContract['end_datetime']);

                // check if the contract is overdue — if so, charge penalty (rate × 1.5 × overdue time)
                if ($nowDt > $dueDt) {
                    $overdue = $dueDt->diff($nowDt);
                    if ($activeContract['rental_type'] == 'Hourly') {
                        $overdueUnits = ($overdue->days * 24) + $overdue->h + ($overdue->i > 0 ? 1 : 0);
                        $overdueUnits = max(1, $overdueUnits);
                        $penaltyAmt = $overdueUnits * $activeContract['hourly_rate'] * 1.5;
                    } else {
                        $overdueUnits = $overdue->days + ($overdue->h > 0 || $overdue->i > 0 ? 1 : 0);
                        $overdueUnits = max(1, $overdueUnits);
                        $penaltyAmt = $overdueUnits * $activeContract['daily_rate'] * 1.5;
                    }
                }

                // refund = original amount minus any overdue penalty
                $refundAmt = max(0, $activeContract['total_amount'] - $penaltyAmt);

                $updCtr = $conn->prepare("UPDATE contracts SET status='Cancelled', actual_return_datetime=? WHERE contract_id=?");
                $updCtr->bind_param("si", $nowDt->format('Y-m-d H:i:s'), $activeContract['contract_id']);
                $updCtr->execute();

                if ($penaltyAmt > 0) {
                    $cancelReason = "Auto-cancelled: Locker placed out of service (ticket $tktNum). Contract was overdue, penalty of " . number_format($penaltyAmt, 2) . " charged. Refund adjusted accordingly.";
                } else {
                    $cancelReason = "Auto-cancelled: Locker placed out of service due to maintenance ticket $tktNum. Full refund issued.";
                }
                $cancelStmt = $conn->prepare("INSERT INTO cancellations (contract_id, reason, refund_amount, penalty_amount) VALUES (?, ?, ?, ?)");
                $cancelStmt->bind_param("isdd", $activeContract['contract_id'], $cancelReason, $refundAmt, $penaltyAmt);
                $cancelStmt->execute();
                $cancelStmt->close();

                // suspend/block the user if their contract was overdue
                if ($penaltyAmt > 0) {
                    $updUser = $conn->prepare("UPDATE users SET status='Suspended' WHERE user_id=?");
                    $updUser->bind_param("i", $activeContract['user_id']);
                    $updUser->execute();
                    $cancelDetails .= " Overdue contract " . $activeContract['contract_number'] . " was auto-cancelled. Penalty: " . number_format($penaltyAmt, 2) . ", Refund: " . number_format($refundAmt, 2) . ". User has been suspended.";
                } else {
                    $cancelDetails .= " Active contract " . $activeContract['contract_number'] . " was auto-cancelled with full refund (" . number_format($refundAmt, 2) . ").";
                }
                $cancelledCount++;
            }

            // if staff was assigned, mark ticket as in progress
            if ($staffId) {
                $conn->query("UPDATE maintenance_tickets SET status='In Progress' WHERE ticket_number='$tktNum'");
            }

            // mark user's pending report as 'Ticket Created' if one exists
            if ($reportedBy) {
                $conn->query("UPDATE user_reports SET status='Ticket Created' WHERE user_id=$reportedBy AND locker_id=$lockerId AND status='Pending'");
            }

            $msg = "Ticket $tktNum created. Locker marked as Out of Service.";
            if ($cancelledCount > 0) {
                $msg .= " $cancelledCount contract(s) auto-cancelled." . $cancelDetails;
            }
            setFlashMessage('success', $msg);
            redirect('../records/locker_view.php?id=' . $lockerId);
        } else {
            $ticketErr = "Failed to create ticket: " . $ins->error;
        }
        $ins->close();
    }
    }
}

require_once '../includes/header.php';
// Only show users who have at least one active/extended rental on a locker
// that does NOT already have an open/in-progress maintenance ticket
$userList = $conn->query("
    SELECT DISTINCT u.user_id, u.last_name, u.first_name, u.commuter_number
    FROM users u
    JOIN contracts c ON u.user_id = c.user_id
    JOIN lockers l ON c.locker_id = l.locker_id
    WHERE u.status = 'Active'
      AND c.status IN ('Active','Extended')
      AND l.locker_id NOT IN (
          SELECT mt.locker_id FROM maintenance_tickets mt
          WHERE mt.status IN ('Open','In Progress')
      )
    ORDER BY u.last_name, u.first_name
");
// Staff list is now loaded dynamically based on the locker's station via JavaScript
?>

<div class="page-header">
    <h3>
        <i class="bi bi-ticket-detailed" aria-hidden="true"></i> Create Maintenance Ticket
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if ($ticketErr): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $ticketErr ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-danger text-white">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Report a Locker Issue
    </div>
    <div class="card-body">
        <form method="POST" aria-label="Create maintenance ticket">
            <?= csrfField() ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="reported_by" class="form-label">Reported By (User) <span aria-label="required">*</span></label>
                    <select name="reported_by" id="reported_by" class="form-select" required>
                        <option value="">
                            -- Select User Reporting the Issue --
                        </option>
                        <?php while ($u = $userList->fetch_assoc()): ?>
                            <option value="<?= $u['user_id'] ?>">
                                <?= $u['last_name'] ?>, <?= $u['first_name'] ?> (<?= $u['commuter_number'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="locker_id" class="form-label">Locker <span aria-label="required">*</span></label>
                    <select name="locker_id" id="locker_id" class="form-select" required>
                        <option value="">
                            -- Select User First --
                        </option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="staff_id" class="form-label">Assign Staff (optional)</label>
                    <select name="staff_id" id="staff_id" class="form-select">
                        <option value="">
                            -- Select Locker First --
                        </option>
                    </select>
                    <small class="text-muted">Only staff assigned to the same station as the locker are shown.</small>
                </div>
                <div class="col-12 mt-2 mb-2">
                    <hr>
                    <h6 class="text-danger"><i class="bi bi-chat-left-text" aria-hidden="true"></i> User's Reported Issue</h6>
                    <small class="text-muted">Fill in based on what the user reported</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="issue_type" class="form-label">Issue Type (as reported by user) <span aria-label="required">*</span></label>
                    <select name="issue_type" id="issue_type" class="form-select" required>
                        <option value="">
                            -- What did the user report? --
                        </option>
                        <option value="Mechanical">
                            Mechanical (lock jammed, door stuck, hinge broken)
                        </option>
                        <option value="Electrical">
                            Electrical (keypad not working, light out, no power)
                        </option>
                        <option value="Cleaning">
                            Cleaning (dirty interior, odor, spill)
                        </option>
                        <option value="Damage">
                            Damage (dent, scratch, broken panel)
                        </option>
                        <option value="Other">
                            Other
                        </option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="priority" class="form-label">Priority <span aria-label="required">*</span></label>
                    <select name="priority" id="priority" class="form-select" required>
                        <option value="Low">
                            Low
                        </option>
                        <option value="Medium" selected>
                            Medium
                        </option>
                        <option value="High">
                            High
                        </option>
                        <option value="Urgent">
                            Urgent
                        </option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description (user's complaint) <span aria-label="required">*</span></label>
                    <textarea name="description" id="description" class="form-control" rows="3" required placeholder="Describe what the user reported... e.g. 'User says the lock is jammed and they cannot open the locker door.'"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-danger btn-lg">
                <i class="bi bi-ticket-detailed" aria-hidden="true"></i> Submit Ticket
            </button>
        </form>
    </div>
</div>

<script>
    document.getElementById('reported_by').addEventListener('change', function() {
        const userId = this.value;
        const lockerSelect = document.getElementById('locker_id');
        const issueSelect = document.getElementById('issue_type');
        const descField = document.getElementById('description');

        if (!userId) {
            lockerSelect.innerHTML = '<option value="">-- Select User First --</option>';
            issueSelect.value = 'Mechanical';
            descField.value = '';
            return;
        }

        lockerSelect.innerHTML = '<option value="">Loading...</option>';

        // Always fetch the user's active locker(s) from contracts
        const lockerPromise = fetch('get_user_locker.php?user_id=' + userId).then(r => r.json()).catch(() => []);
        // Also check if the user has a pending report (for issue type & description)
        const reportPromise = fetch('get_user_report.php?user_id=' + userId).then(r => r.json()).catch(() => []);

        Promise.all([lockerPromise, reportPromise]).then(([lockers, reports]) => {
            // 1. Populate locker dropdown from active contracts
            if (lockers.length === 0) {
                lockerSelect.innerHTML = '<option value="">-- No available lockers (all may already have active tickets) --</option>';
                // Also clear staff dropdown since no locker can be selected
                document.getElementById('staff_id').innerHTML = '<option value="">-- Select Locker First --</option>';
            } else {
                lockerSelect.innerHTML = '';
                lockers.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l.locker_id;
                    opt.dataset.stationId = l.station_id;
                    opt.textContent = l.locker_code + ' [' + l.category_code + '] \u2014 ' + l.station_name + ' (' + l.size_name + ') | Contract: ' + l.contract_number;
                    lockerSelect.appendChild(opt);
                });
                // Auto-select if only one locker
                if (lockers.length === 1) {
                    lockerSelect.value = lockers[0].locker_id;
                }
                // Trigger staff loading for the selected locker
                lockerSelect.dispatchEvent(new Event('change'));
            }

            // 2. If user has a pending report, auto-fill issue type, description, and select the reported locker
            if (reports.length > 0) {
                const rpt = reports[0];
                issueSelect.value = rpt.issue_type;
                descField.value = rpt.description;
                // Also select the locker from the report if it exists in the dropdown
                if (rpt.locker_id) {
                    lockerSelect.value = rpt.locker_id;
                    // Trigger staff loading for the reported locker
                    lockerSelect.dispatchEvent(new Event('change'));
                }
            } else {
                // No pending report for this user — clear previous values
                issueSelect.value = 'Mechanical';
                descField.value = '';
            }
        });
    });

    // When a locker is selected, load staff from the same station
    document.getElementById('locker_id').addEventListener('change', function() {
        const staffSelect = document.getElementById('staff_id');
        const selectedOption = this.options[this.selectedIndex];
        const stationId = selectedOption ? selectedOption.dataset.stationId : null;

        if (!stationId) {
            staffSelect.innerHTML = '<option value="">-- Select Locker First --</option>';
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
                            opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.shift_schedule + ') \u2014 ' + s.station_name + ', ' + s.city;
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
                            opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.shift_schedule + ') \u2014 ' + s.station_name + ', ' + s.city;
                            grp.appendChild(opt);
                        });
                        select.appendChild(grp);
                    }
                }

                staffSelect.innerHTML = '<option value="">-- Unassigned --</option>';

                // Same-station staff first
                if (data.same_station.length > 0) {
                    const grp1 = document.createElement('optgroup');
                    grp1.label = 'Staff at this station';
                    data.same_station.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.staff_id;
                        opt.textContent = s.last_name + ', ' + s.first_name + ' (' + s.shift_schedule + ')';
                        grp1.appendChild(opt);
                    });
                    staffSelect.appendChild(grp1);
                    // Auto-select the first available staff at this station
                    staffSelect.value = data.same_station[0].staff_id;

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
</script>

<?php require_once '../includes/footer.php'; ?>

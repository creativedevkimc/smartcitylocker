<?php
/**
 * File:        staff_edit.php
 * Description: Edit maintenance staff — pre-filled form for updating staff
 *              details, station assignment, and shift using prepared-statement UPDATE.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit Staff';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$staff = $conn->query("SELECT * FROM maintenance_staff WHERE staff_id=$id")->fetch_assoc();
if (!$staff) {
    setFlashMessage('danger', 'Staff member not found.');
    redirect('staff.php');
}

// Check if this staff member has open/in-progress tickets
$openTicketCount = $conn->query("SELECT COUNT(*) as n FROM maintenance_tickets WHERE staff_id=$id AND status IN ('Open','In Progress')")->fetch_assoc()['n'];
$firstOpenTicket = $conn->query("SELECT ticket_id FROM maintenance_tickets WHERE staff_id=$id AND status IN ('Open','In Progress') ORDER BY FIELD(priority,'Urgent','High','Medium','Low'), reported_datetime LIMIT 1")->fetch_assoc();

$error = '';
$warning = '';

if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $ln = sanitize($conn, $_POST['last_name']);
        $fn = sanitize($conn, $_POST['first_name']);
        $em = sanitize($conn, $_POST['email_address']);
        $ph = sanitize($conn, $_POST['phone_number']);
        $spec = sanitize($conn, $_POST['shift_schedule']);
        $stId = !empty($_POST['station_id']) ? intval($_POST['station_id']) : null;
        $stat = sanitize($conn, $_POST['status']);

    // Server-side guard: block station change if staff has open tickets
    if ($openTicketCount > 0 && $stId != $staff['station_id']) {
        $error = "Cannot change station assignment — this staff member has $openTicketCount open/in-progress ticket(s). Resolve or reassign those tickets first.";
        $staff['last_name'] = $ln;
        $staff['first_name'] = $fn;
        $staff['email_address'] = $em;
        $staff['phone_number'] = $ph;
        $staff['shift_schedule'] = $spec;
        $staff['station_id'] = $staff['station_id'];
        $staff['status'] = $stat;
    }
    // Warn if setting to Inactive or On Leave while they still have open tickets
    elseif (in_array($stat, ['Inactive', 'On Leave']) && $openTicketCount > 0 && empty($_POST['confirm_status_change'])) {
        $error = "This staff member has $openTicketCount open/in-progress ticket(s). Please reassign those tickets via the Resolve Ticket page before setting them to $stat, or check the confirmation box below to proceed anyway.";
        $staff['last_name'] = $ln;
        $staff['first_name'] = $fn;
        $staff['email_address'] = $em;
        $staff['phone_number'] = $ph;
        $staff['shift_schedule'] = $spec;
        $staff['station_id'] = $stId;
        $staff['status'] = $stat;
    } else {
        $upd = $conn->prepare("UPDATE maintenance_staff SET last_name=?, first_name=?, email_address=?, phone_number=?, shift_schedule=?, station_id=?, status=? WHERE staff_id=?");
        $upd->bind_param("sssssisi", $ln, $fn, $em, $ph, $spec, $stId, $stat, $id);

        if ($upd->execute()) {
            $msg = 'Staff record updated.';
            if (in_array($stat, ['Inactive', 'On Leave']) && $openTicketCount > 0) {
                $firstTid = $conn->query("SELECT ticket_id FROM maintenance_tickets WHERE staff_id=$id AND status IN ('Open','In Progress') ORDER BY FIELD(priority,'Urgent','High','Medium','Low'), reported_datetime LIMIT 1")->fetch_assoc();
                $resolveLink = $firstTid ? "../transactions/resolve_ticket.php?ticket_id={$firstTid['ticket_id']}" : "../transactions/resolve_ticket.php";
                $msg .= " Warning: $openTicketCount open ticket(s) are still assigned to this staff member. Please reassign them via <a href='$resolveLink'>Resolve Ticket</a>.";
            }
            setFlashMessage('success', $msg);
            redirect('staff.php');
        }
        $error = "Update failed: " . $upd->error;
        $upd->close();
        $staff = $conn->query("SELECT * FROM maintenance_staff WHERE staff_id=$id")->fetch_assoc();
    }
    }
}

$hasOpenTickets = $openTicketCount > 0;
// Show Active stations (plus the currently assigned one so it stays selected even if it became inactive)
$stationFilter = "status='Active'";
if ($staff['station_id']) $stationFilter .= " OR station_id=" . intval($staff['station_id']);
$stationOpts = $conn->query("SELECT * FROM stations WHERE $stationFilter ORDER BY station_name");
require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-<?= $hasOpenTickets ? 'lock' : 'pencil-square' ?>" aria-hidden="true"></i>
        <?= $hasOpenTickets ? 'View' : 'Edit' ?> Staff: <?= $staff['staff_number'] ?>
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $error ?>
    </div>
<?php endif; ?>

<?php if ($hasOpenTickets): ?>
<!-- ============ READ-ONLY MODE: staff has open tickets ============ -->
<div class="alert alert-warning" role="alert">
    <i class="bi bi-lock"></i>
    This staff member has <strong><?= $openTicketCount ?></strong> open/in-progress maintenance ticket(s). All fields are read-only. Resolve or reassign tickets via the
    <a href="../transactions/resolve_ticket.php<?= $firstOpenTicket ? '?ticket_id=' . $firstOpenTicket['ticket_id'] : '' ?>" class="alert-link">Resolve Ticket</a> page first.
</div>

<?php
$currentStaffStation = $staff['station_id'] ? $conn->query("SELECT station_name FROM stations WHERE station_id=" . intval($staff['station_id']))->fetch_assoc() : null;
?>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Last Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($staff['last_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">First Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($staff['first_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Email Address</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($staff['email_address']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Phone Number</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($staff['phone_number']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Shift Schedule</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($staff['shift_schedule']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Assigned Station</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $currentStaffStation ? htmlspecialchars($currentStaffStation['station_name']) : '-- None --' ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($staff['status']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============ EDITABLE MODE ============ -->
<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit staff member">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="last_name"
                           id="last_name"
                           class="form-control"
                           value="<?= htmlspecialchars($staff['last_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="first_name"
                           id="first_name"
                           class="form-control"
                           value="<?= htmlspecialchars($staff['first_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email_address" class="form-label">Email Address <span aria-label="required">*</span></label>
                    <input type="email"
                           name="email_address"
                           id="email_address"
                           class="form-control"
                           value="<?= htmlspecialchars($staff['email_address']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone_number" class="form-label">Phone Number <span aria-label="required">*</span></label>
                    <input type="text"
                           name="phone_number"
                           id="phone_number"
                           class="form-control"
                           value="<?= htmlspecialchars($staff['phone_number']) ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="shift_schedule" class="form-label">Shift Schedule</label>
                    <select name="shift_schedule" id="shift_schedule" class="form-select">
                        <?php foreach (['Morning','Afternoon','Night','Rotating','Weekend'] as $sp): ?>
                            <option
                                value="<?= $sp ?>"
                                <?= $staff['shift_schedule'] == $sp ? 'selected' : '' ?>
                            >
                                <?= $sp ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="station_id" class="form-label">Assigned Station</label>
                    <select name="station_id" id="station_id" class="form-select">
                        <option value="">
                            -- None --
                        </option>
                        <?php while ($s = $stationOpts->fetch_assoc()): ?>
                            <option
                                value="<?= $s['station_id'] ?>"
                                <?= $staff['station_id'] == $s['station_id'] ? 'selected' : '' ?>
                            >
                                <?= $s['station_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option
                            value="Active"
                            <?= $staff['status'] == 'Active' ? 'selected' : '' ?>
                        >
                            Active
                        </option>
                        <option
                            value="Inactive"
                            <?= $staff['status'] == 'Inactive' ? 'selected' : '' ?>
                        >
                            Inactive
                        </option>
                        <option
                            value="On Leave"
                            <?= $staff['status'] == 'On Leave' ? 'selected' : '' ?>
                        >
                            On Leave
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update Staff
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

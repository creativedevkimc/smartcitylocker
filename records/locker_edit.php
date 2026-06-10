<?php
/**
 * File:        locker_edit.php
 * Description: Edit locker unit — pre-filled form for updating locker details,
 *              station/category assignment, and status using prepared-statement UPDATE.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit Locker';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$locker = $conn->query("SELECT * FROM lockers WHERE locker_id=$id")->fetch_assoc();
if (!$locker) {
    setFlashMessage('danger', 'Locker not found.');
    redirect('lockers.php');
}

$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $code = sanitize($conn, $_POST['locker_code']);
        $stId = intval($_POST['station_id']);
        $szId = intval($_POST['category_id']);
        $floor = intval($_POST['floor_number']);
        $num = sanitize($conn, $_POST['locker_number']);
        $stat = sanitize($conn, $_POST['status']);

    // Server-side guard: block setting locker to Available or Occupied if it has open/in-progress tickets
    $serverOpenTickets = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets WHERE locker_id=$id AND status IN ('Open','In Progress')")->fetch_assoc()['cnt'];
    if ($stat === 'Available' && $serverOpenTickets > 0) {
        $error = "Cannot set locker to Available — there are $serverOpenTickets unresolved maintenance ticket(s). Resolve them first.";
        $locker = $conn->query("SELECT * FROM lockers WHERE locker_id=$id")->fetch_assoc();
    }
    if ($stat === 'Occupied' && $serverOpenTickets > 0) {
        $error = "Cannot set locker to Occupied — there are $serverOpenTickets unresolved maintenance ticket(s). The locker must remain Out of Service until all tickets are resolved.";
        $locker = $conn->query("SELECT * FROM lockers WHERE locker_id=$id")->fetch_assoc();
    }

    if (empty($error)) {
    $upd = $conn->prepare("UPDATE lockers SET locker_code=?, station_id=?, category_id=?, floor_number=?, locker_number=?, status=? WHERE locker_id=?");
    $upd->bind_param("siiissi", $code, $stId, $szId, $floor, $num, $stat, $id);

    if ($upd->execute()) {
        // If locker is set to Out of Service, cancel ALL active contracts — same behavior as create_ticket
        if ($stat === 'Out of Service') {
            // only cancel contracts that have already started (not future-dated ones)
            $activeContracts = $conn->query("SELECT c.*, lc.hourly_rate, lc.daily_rate FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE c.locker_id=$id AND c.status IN ('Active','Extended') AND c.start_datetime <= NOW()");
            $msg = 'Locker updated to Out of Service.';
            $cancelledCount = 0;

            while ($activeContract = $activeContracts->fetch_assoc()) {
                $penaltyAmt = 0;
                $nowDt = new DateTime();
                $dueDt = new DateTime($activeContract['end_datetime']);

                // check if overdue — charge penalty (rate × 1.5 × overdue time)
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

                $refundAmt = max(0, $activeContract['total_amount'] - $penaltyAmt);

                // cancel the contract and set actual return time
                $conn->query("UPDATE contracts SET status='Cancelled', actual_return_datetime='" . $nowDt->format('Y-m-d H:i:s') . "' WHERE contract_id=" . $activeContract['contract_id']);

                // log the cancellation
                if ($penaltyAmt > 0) {
                    $cancelReason = "Auto-cancelled: Locker manually set to Out of Service. Contract was overdue, penalty of " . number_format($penaltyAmt, 2) . " charged. Refund adjusted accordingly.";
                } else {
                    $cancelReason = "Auto-cancelled: Locker manually set to Out of Service. Full refund issued.";
                }
                $cancelStmt = $conn->prepare("INSERT INTO cancellations (contract_id, reason, refund_amount, penalty_amount) VALUES (?, ?, ?, ?)");
                $cancelStmt->bind_param("isdd", $activeContract['contract_id'], $cancelReason, $refundAmt, $penaltyAmt);
                $cancelStmt->execute();
                $cancelStmt->close();

                // suspend/block the user if their contract was overdue
                if ($penaltyAmt > 0) {
                    $conn->query("UPDATE users SET status='Suspended' WHERE user_id=" . $activeContract['user_id']);
                    $msg .= " Overdue contract " . $activeContract['contract_number'] . " was auto-cancelled. Penalty: " . formatCurrency($penaltyAmt) . ", Refund: " . formatCurrency($refundAmt) . ". User has been suspended.";
                } else {
                    $msg .= " Contract " . $activeContract['contract_number'] . " was auto-cancelled. Full refund of " . formatCurrency($refundAmt) . " issued.";
                }
                $cancelledCount++;
            }

            if ($cancelledCount > 0) {
                $msg = 'Locker updated to Out of Service. ' . $cancelledCount . ' contract(s) auto-cancelled.' . substr($msg, strlen('Locker updated to Out of Service.'));
            }

            setFlashMessage('success', $msg);
        } else {
            setFlashMessage('success', 'Locker updated.');
        }
        redirect('lockers.php');
    }
    $error = "Update failed: " . $upd->error;
    $upd->close();
    $locker = $conn->query("SELECT * FROM lockers WHERE locker_id=$id")->fetch_assoc();
    } // end if (empty($error))
    }
}

// for the dropdowns
// Show Active stations (plus the currently assigned one so it stays selected even if it became inactive)
$allStations = $conn->query("SELECT * FROM stations WHERE status='Active' OR station_id=" . intval($locker['station_id']) . " ORDER BY station_name");
$allSizes = $conn->query("SELECT * FROM locker_categories WHERE status='Active' OR category_id=" . intval($locker['category_id']) . " ORDER BY size_name");

// check locker state to determine valid status options
$hasActiveContracts = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE locker_id=$id AND status IN ('Active','Extended')")->fetch_assoc()['cnt'] > 0;
$hasOpenTickets = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets WHERE locker_id=$id AND status IN ('Open','In Progress')")->fetch_assoc()['cnt'] > 0;
$activeContractCount = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE locker_id=$id AND status IN ('Active','Extended')")->fetch_assoc()['cnt'];
$openTicketCount = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets WHERE locker_id=$id AND status IN ('Open','In Progress')")->fetch_assoc()['cnt'];

// Determine which fields should be read-only
$isOccupied = $locker['status'] === 'Occupied';
$isOOS = $locker['status'] === 'Out of Service';
$lockIdentityFields = $hasActiveContracts || $hasOpenTickets; // can't change station/category/code when in use
$lockStatusField = $hasOpenTickets && !$hasActiveContracts; // only OOS option, effectively locked
$isFullyLocked = $hasOpenTickets; // fully read-only when open tickets exist (can't do anything useful)

// Get first active contract ID for pre-filling Checkout/Return link
$firstActiveContractId = 0;
if ($hasActiveContracts) {
    $firstActiveContractId = $conn->query("SELECT contract_id FROM contracts WHERE locker_id=$id AND status IN ('Active','Extended') ORDER BY end_datetime ASC LIMIT 1")->fetch_assoc()['contract_id'] ?? 0;
}
// Get first open ticket ID for pre-filling Resolve Ticket link
$firstOpenTicketId = 0;
if ($hasOpenTickets) {
    $firstOpenTicketId = $conn->query("SELECT ticket_id FROM maintenance_tickets WHERE locker_id=$id AND status IN ('Open','In Progress') ORDER BY reported_datetime ASC LIMIT 1")->fetch_assoc()['ticket_id'] ?? 0;
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-<?= $isFullyLocked ? 'lock' : 'pencil-square' ?>" aria-hidden="true"></i>
        <?= $isFullyLocked ? 'View' : 'Edit' ?> Locker: <?= $locker['locker_code'] ?>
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

<?php if ($isFullyLocked): ?>
<!-- ============ READ-ONLY MODE: locker has open maintenance tickets ============ -->
<div class="alert alert-warning" role="alert">
    <i class="bi bi-lock"></i>
    <?php if ($hasActiveContracts && $hasOpenTickets): ?>
        This locker has <strong><?= $activeContractCount ?> active contract(s)</strong> and <strong><?= $openTicketCount ?> open maintenance ticket(s)</strong>. All fields are read-only. Complete/cancel contracts via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a> and resolve tickets via <a href="<?= BASE_URL ?>/transactions/resolve_ticket.php?ticket_id=<?= $firstOpenTicketId ?>" class="alert-link">Resolve Ticket</a>.
    <?php else: ?>
        This locker has <strong><?= $openTicketCount ?> unresolved maintenance ticket(s)</strong>. All fields are read-only. Status is locked to <strong>Out of Service</strong> until all tickets are resolved via <a href="<?= BASE_URL ?>/transactions/resolve_ticket.php?ticket_id=<?= $firstOpenTicketId ?>" class="alert-link">Resolve Ticket</a>.
    <?php endif; ?>
</div>

<?php
$currentStation = $conn->query("SELECT station_name FROM stations WHERE station_id=" . $locker['station_id'])->fetch_assoc();
$currentCategory = $conn->query("SELECT size_name FROM locker_categories WHERE category_id=" . $locker['category_id'])->fetch_assoc();
?>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Locker Code</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($locker['locker_code']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Station</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($currentStation['station_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Category</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($currentCategory['size_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Floor Number</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $locker['floor_number'] ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Locker Number</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($locker['locker_number']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($locker['status']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($hasActiveContracts): ?>
<!-- ============ PARTIAL EDIT MODE: locker has active contracts but no open tickets ============ -->
<div class="alert alert-info" role="alert">
    <i class="bi bi-info-circle"></i>
    This locker has <strong><?= $activeContractCount ?> active contract(s)</strong>. Only <strong>Status</strong> can be changed. Complete contracts via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a>, or set to <strong>Out of Service</strong> (which will auto-cancel all active contracts with refund processing).
</div>

<?php
$currentStation = $conn->query("SELECT station_name FROM stations WHERE station_id=" . $locker['station_id'])->fetch_assoc();
$currentCategory = $conn->query("SELECT size_name FROM locker_categories WHERE category_id=" . $locker['category_id'])->fetch_assoc();
?>
<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit locker">
            <?= csrfField() ?>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Locker Code</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($locker['locker_code']) ?>"
                           disabled
                    >
                    <input type="hidden"
                           name="locker_code"
                           value="<?= htmlspecialchars($locker['locker_code']) ?>"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Station</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($currentStation['station_name']) ?>"
                           disabled
                    >
                    <input type="hidden"
                           name="station_id"
                           value="<?= $locker['station_id'] ?>"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Category</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($currentCategory['size_name']) ?>"
                           disabled
                    >
                    <input type="hidden"
                           name="category_id"
                           value="<?= $locker['category_id'] ?>"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Floor Number</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= $locker['floor_number'] ?>"
                           disabled
                    >
                    <input type="hidden"
                           name="floor_number"
                           value="<?= $locker['floor_number'] ?>"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Locker Number</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($locker['locker_number']) ?>"
                           disabled
                    >
                    <input type="hidden"
                           name="locker_number"
                           value="<?= htmlspecialchars($locker['locker_number']) ?>"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fw-bold">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option
                            value="Occupied"
                            <?= $locker['status'] == 'Occupied' ? 'selected' : '' ?>
                        >
                            Occupied
                        </option>
                        <option
                            value="Out of Service"
                            <?= $locker['status'] == 'Out of Service' ? 'selected' : '' ?>
                        >
                            Out of Service
                        </option>
                    </select>
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> Setting to Out of Service will <strong>auto-cancel</strong> all active contracts with refund processing.
                    </small>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update Locker
            </button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ============ FULLY EDITABLE MODE: no active contracts, no open tickets ============ -->
<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit locker">
            <?= csrfField() ?>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="locker_code" class="form-label">Locker Code <span aria-label="required">*</span></label>
                    <input type="text"
                           name="locker_code"
                           id="locker_code"
                           class="form-control"
                           value="<?= htmlspecialchars($locker['locker_code']) ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="station_id" class="form-label">Station <span aria-label="required">*</span></label>
                    <select name="station_id" id="station_id" class="form-select" required>
                        <?php while ($s = $allStations->fetch_assoc()): ?>
                            <option
                                value="<?= $s['station_id'] ?>"
                                <?= $locker['station_id'] == $s['station_id'] ? 'selected' : '' ?>
                            >
                                <?= $s['station_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="category_id" class="form-label">Category <span aria-label="required">*</span></label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <?php while ($sz = $allSizes->fetch_assoc()): ?>
                            <option
                                value="<?= $sz['category_id'] ?>"
                                <?= $locker['category_id'] == $sz['category_id'] ? 'selected' : '' ?>
                            >
                                <?= $sz['size_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="floor_number" class="form-label">Floor Number</label>
                    <input type="number"
                           name="floor_number"
                           id="floor_number"
                           class="form-control"
                           value="<?= $locker['floor_number'] ?>"
                           min="1"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="locker_number" class="form-label">Locker Number <span aria-label="required">*</span></label>
                    <input type="text"
                           name="locker_number"
                           id="locker_number"
                           class="form-control"
                           value="<?= htmlspecialchars($locker['locker_number']) ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option
                            value="Available"
                            <?= $locker['status'] == 'Available' ? 'selected' : '' ?>
                        >
                            Available
                        </option>
                        <option
                            value="Out of Service"
                            <?= $locker['status'] == 'Out of Service' ? 'selected' : '' ?>
                        >
                            Out of Service
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update Locker
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

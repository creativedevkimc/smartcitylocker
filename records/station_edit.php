<?php
/**
 * File:        station_edit.php
 * Description: Edit transit station — pre-filled form for updating station
 *              details using prepared-statement UPDATE.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit Station';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$station = $conn->query("SELECT * FROM stations WHERE station_id=$id")->fetch_assoc();

// bail out if station doesnt exist
if (!$station) {
    setFlashMessage('danger', 'Station not found.');
    redirect('stations.php');
}

$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $fields = [
            'code' => sanitize($conn, $_POST['station_code']),
            'name' => sanitize($conn, $_POST['station_name']),
            'addr' => sanitize($conn, $_POST['address']),
            'city' => sanitize($conn, $_POST['city']),
            'hrs'  => sanitize($conn, $_POST['operating_hours']),
            'stat' => sanitize($conn, $_POST['status'])
        ];

    // Server-side guard: block setting to Inactive if active contracts or open tickets exist
    $serverActiveContracts = $conn->query("SELECT COUNT(*) as cnt FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id WHERE l.station_id=$id AND c.status IN ('Active','Extended')")->fetch_assoc()['cnt'];
    $serverOpenTickets = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id=l.locker_id WHERE l.station_id=$id AND mt.status IN ('Open','In Progress')")->fetch_assoc()['cnt'];
    if ($fields['stat'] === 'Inactive' && $serverActiveContracts > 0) {
        $error = "Cannot set station to Inactive — there are $serverActiveContracts active contract(s) on lockers at this station. Complete or cancel them first.";
        $station = $conn->query("SELECT * FROM stations WHERE station_id=$id")->fetch_assoc();
    } elseif ($fields['stat'] === 'Inactive' && $serverOpenTickets > 0) {
        $error = "Cannot set station to Inactive — there are $serverOpenTickets open maintenance ticket(s) on lockers at this station. Resolve them first.";
        $station = $conn->query("SELECT * FROM stations WHERE station_id=$id")->fetch_assoc();
    }

    if (empty($error)) {
    $upd = $conn->prepare("UPDATE stations SET station_code=?, station_name=?, address=?, city=?, operating_hours=?, status=? WHERE station_id=?");
    $upd->bind_param("ssssssi", $fields['code'], $fields['name'], $fields['addr'], $fields['city'], $fields['hrs'], $fields['stat'], $id);

    if ($upd->execute()) {
        $oldStatus = $station['status'];
        $newStatus = $fields['stat'];

        // Cascade: when station goes "Under Maintenance"
        // - Set all Available/Reserved lockers to "Out of Service" to block new bookings
        // - Active contracts are LEFT ALONE so commuters can still retrieve their belongings
        if ($newStatus === 'Under Maintenance' && $oldStatus !== 'Under Maintenance') {
            $conn->query("UPDATE lockers SET status='Out of Service' WHERE station_id=$id AND status IN ('Available', 'Reserved')");
            $affected = $conn->affected_rows;
            setFlashMessage('success', "Station updated to Under Maintenance. $affected locker(s) set to Out of Service. Active rentals remain until commuters retrieve their belongings.");
        }
        // Cascade: when station goes back to "Active"
        // - Restore "Out of Service" lockers back to "Available"
        //   BUT only if they don't have an open/in-progress maintenance ticket
        //   AND only if their locker category is also Active
        elseif ($newStatus === 'Active' && $oldStatus !== 'Active') {
            $conn->query("
                UPDATE lockers l
                JOIN locker_categories lc ON l.category_id = lc.category_id
                SET l.status='Available'
                WHERE l.station_id=$id
                AND l.status='Out of Service'
                AND lc.status='Active'
                AND l.locker_id NOT IN (
                    SELECT locker_id FROM maintenance_tickets
                    WHERE status IN ('Open', 'In Progress')
                )
            ");
            $restored = $conn->affected_rows;
            $skipped = $conn->query("SELECT COUNT(*) as cnt FROM lockers l JOIN locker_categories lc ON l.category_id=lc.category_id WHERE l.station_id=$id AND l.status='Out of Service' AND lc.status='Inactive'")->fetch_assoc()['cnt'];
            $msg = "Station reactivated. $restored locker(s) restored to Available.";
            if ($skipped > 0) $msg .= " $skipped locker(s) remain Out of Service because their category is Inactive.";
            setFlashMessage('success', $msg);
        }
        else {
            setFlashMessage('success', 'Station updated.');
        }

        redirect('stations.php');
    } else {
        $error = "Update failed: " . $upd->error;
    }
    $upd->close();
    $station = $conn->query("SELECT * FROM stations WHERE station_id=$id")->fetch_assoc();
    }
    }
}

// Check station state for read-only logic
$occupiedLockerCount = $conn->query("SELECT COUNT(*) as cnt FROM lockers WHERE station_id=$id AND status='Occupied'")->fetch_assoc()['cnt'];
$activeContractCount = $conn->query("SELECT COUNT(*) as cnt FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id WHERE l.station_id=$id AND c.status IN ('Active','Extended')")->fetch_assoc()['cnt'];
$openTicketCount = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id=l.locker_id WHERE l.station_id=$id AND mt.status IN ('Open','In Progress')")->fetch_assoc()['cnt'];
$totalLockerCount = $conn->query("SELECT COUNT(*) as cnt FROM lockers WHERE station_id=$id")->fetch_assoc()['cnt'];
$hasActiveRentals = $activeContractCount > 0;
$hasOpenTickets = $openTicketCount > 0;
$lockStationCode = $hasActiveRentals || $totalLockerCount > 0; // can't change code if lockers exist
$isFullyLocked = $hasActiveRentals || $hasOpenTickets; // fully read-only when active contracts or open tickets exist

// Get the first active contract ID for pre-filling Checkout/Return link
$firstActiveContractId = 0;
if ($hasActiveRentals) {
    $firstActiveContractId = $conn->query("SELECT c.contract_id FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id WHERE l.station_id=$id AND c.status IN ('Active','Extended') ORDER BY c.end_datetime ASC LIMIT 1")->fetch_assoc()['contract_id'] ?? 0;
}
// Get the first open ticket ID for pre-filling Resolve Ticket link
$firstOpenTicketId = 0;
if ($hasOpenTickets) {
    $firstOpenTicketId = $conn->query("SELECT mt.ticket_id FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id=l.locker_id WHERE l.station_id=$id AND mt.status IN ('Open','In Progress') ORDER BY mt.reported_datetime ASC LIMIT 1")->fetch_assoc()['ticket_id'] ?? 0;
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-<?= $isFullyLocked ? 'lock' : 'pencil-square' ?>" aria-hidden="true"></i>
        <?= $isFullyLocked ? 'View' : 'Edit' ?> Station: <?= $station['station_code'] ?>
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
<!-- ============ READ-ONLY MODE: station has lockers assigned, active contracts, or open tickets ============ -->
<div class="alert alert-warning" role="alert">
    <i class="bi bi-lock"></i>
    <?php if ($hasActiveRentals && $hasOpenTickets): ?>
        This station has <strong><?= $activeContractCount ?> active contract(s)</strong> and <strong><?= $openTicketCount ?> open maintenance ticket(s)</strong> on its lockers. All fields are read-only until contracts are completed/cancelled via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a> and tickets are resolved via <a href="<?= BASE_URL ?>/transactions/resolve_ticket.php?ticket_id=<?= $firstOpenTicketId ?>" class="alert-link">Resolve Ticket</a>.
    <?php elseif ($hasActiveRentals): ?>
        This station has <strong><?= $activeContractCount ?> active contract(s)</strong> on its lockers. All fields are read-only until all contracts are completed or cancelled via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a>.
    <?php else: ?>
        This station has <strong><?= $openTicketCount ?> open maintenance ticket(s)</strong> on its lockers. All fields are read-only until all tickets are resolved via <a href="<?= BASE_URL ?>/transactions/resolve_ticket.php?ticket_id=<?= $firstOpenTicketId ?>" class="alert-link">Resolve Ticket</a>.
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Station Code</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($station['station_code']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-8 mb-3">
                <label class="form-label fw-bold">Station Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($station['station_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Address</label>
                <textarea class="form-control bg-light" rows="2" disabled>
                    <?= htmlspecialchars($station['address']) ?>
                </textarea>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold">City</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($station['city']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold">Operating Hours</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($station['operating_hours']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($station['status']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============ EDITABLE MODE ============ -->
<?php if ($totalLockerCount > 0): ?>
    <div class="alert alert-info" role="alert">
        <i class="bi bi-info-circle"></i>
        This station has <strong><?= $totalLockerCount ?> locker(s)</strong> assigned. Station Code is read-only.
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit station">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="station_code" class="form-label">Station Code <span aria-label="required">*</span></label>
                    <?php if ($lockStationCode): ?>
                        <input type="text"
                               class="form-control bg-light"
                               value="<?= htmlspecialchars($station['station_code']) ?>"
                               disabled
                        >
                        <input type="hidden"
                               name="station_code"
                               value="<?= htmlspecialchars($station['station_code']) ?>"
                        >
                    <?php else: ?>
                        <input type="text"
                               name="station_code"
                               id="station_code"
                               class="form-control"
                               value="<?= htmlspecialchars($station['station_code']) ?>"
                               required
                        >
                    <?php endif; ?>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="station_name" class="form-label">Station Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="station_name"
                           id="station_name"
                           class="form-control"
                           value="<?= htmlspecialchars($station['station_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="address" class="form-label">Address <span aria-label="required">*</span></label>
                    <textarea name="address" id="address" class="form-control" rows="2" required>
                        <?= htmlspecialchars($station['address']) ?>
                    </textarea>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="city" class="form-label">City <span aria-label="required">*</span></label>
                    <input type="text"
                           name="city"
                           id="city"
                           class="form-control"
                           value="<?= htmlspecialchars($station['city']) ?>"
                           required
                    >
                </div>
                <div class="col-md-3 mb-3">
                    <label for="operating_hours" class="form-label">Operating Hours</label>
                    <input type="text"
                           name="operating_hours"
                           id="operating_hours"
                           class="form-control"
                           value="<?= htmlspecialchars($station['operating_hours']) ?>"
                    >
                </div>
                <div class="col-md-3 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option
                            value="Active"
                            <?= $station['status'] == 'Active' ? 'selected' : '' ?>
                        >
                            Active
                        </option>
                        <option
                            value="Inactive"
                            <?= $station['status'] == 'Inactive' ? 'selected' : '' ?>
                        >
                            Inactive
                        </option>
                        <option
                            value="Under Maintenance"
                            <?= $station['status'] == 'Under Maintenance' ? 'selected' : '' ?>
                        >
                            Under Maintenance
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update Station
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

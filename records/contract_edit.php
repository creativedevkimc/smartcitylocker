<?php
/**
 * File:        contract_edit.php
 * Description: Edit contract — pre-filled form for updating rental contract
 *              details using prepared-statement UPDATE.
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit Contract';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$q = $conn->prepare("SELECT * FROM contracts WHERE contract_id=?");
$q->bind_param("i", $id);
$q->execute();
$contract = $q->get_result()->fetch_assoc();
if (!$contract) {
    setFlashMessage('danger', 'Contract not found.');
    redirect('contracts.php');
}

// Determine display status (dynamic overdue detection)
$isOverdue = in_array($contract['status'], ['Active','Extended']) && strtotime($contract['end_datetime']) < time();
$displayStatus = $isOverdue ? 'Overdue' : $contract['status'];

// Is this contract locked (read-only)?
$isLocked = in_array($contract['status'], ['Completed', 'Cancelled']) || $isOverdue;

$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please reload and try again.';
    } else {
        // Block all edits on locked contracts
        if ($isLocked) {
        if (in_array($contract['status'], ['Completed', 'Cancelled'])) {
            $error = $contract['status'] . ' contracts cannot be edited.';
        } else {
            $error = 'Overdue contracts cannot be edited. Use Checkout / Return to settle.';
        }
    } else {
        // Only status and notes are editable for Active/Extended contracts
        $stat = sanitize($conn, $_POST['status']);
        $note = sanitize($conn, $_POST['notes']);

        // Only allow Active or Extended
        if (!in_array($stat, ['Active', 'Extended'])) {
            $error = 'Cannot set status to ' . $stat . ' from the edit page. Use Checkout/Return to complete or the Cancel button to cancel.';
        }

        if (empty($error)) {
            $upd = $conn->prepare("UPDATE contracts SET status=?, notes=? WHERE contract_id=?");
            $upd->bind_param("ssi", $stat, $note, $id);

            if ($upd->execute()) {
                $upd->close();
                setFlashMessage('success', 'Contract updated.');
                redirect('contracts.php');
            }
            $error = "Update failed: " . $upd->error;
            $upd->close();
        }
    }
    }
    $contract = $conn->query("SELECT * FROM contracts WHERE contract_id=$id")->fetch_assoc();
}

// Get user/locker info for display (needed for both editable and read-only modes)
$contractUser = $conn->query("SELECT * FROM users WHERE user_id={$contract['user_id']}")->fetch_assoc();
$contractLocker = $conn->query("SELECT l.*, s.station_name, lc.size_name, lc.hourly_rate, lc.daily_rate FROM lockers l JOIN stations s ON l.station_id=s.station_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE l.locker_id={$contract['locker_id']}")->fetch_assoc();


require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-pencil-square"></i>
        <?= $isLocked ? 'View' : 'Edit' ?> Contract: <?= $contract['contract_number'] ?>
    </h3>
    <div>
        <?php if ($isOverdue): ?>
            <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $id ?>" class="btn btn-success">
                <i class="bi bi-box-arrow-in-left"></i> Checkout / Return
            </a>
        <?php endif; ?>
        <a href="contract_view.php?id=<?= $id ?>" class="btn btn-info">
            <i class="bi bi-eye"></i> View
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<?php if ($isLocked): ?>
<!-- ============ READ-ONLY MODE for Completed / Cancelled / Overdue ============ -->
<div class="alert <?= $isOverdue ? 'alert-warning' : 'alert-secondary' ?>">
    <i class="bi bi-lock"></i>
    <?php if ($isOverdue): ?>
        This contract is <strong>overdue</strong> and cannot be edited. Use <strong>Checkout / Return</strong> to settle.
    <?php else: ?>
        This contract is <strong><?= $contract['status'] ?></strong> and cannot be edited. <?= $contract['status'] ?> contracts are final.
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">User</label>
                <input type="text" class="form-control bg-light"
                       value="<?= htmlspecialchars($contractUser['last_name'] . ', ' . $contractUser['first_name'] . ' (' . $contractUser['commuter_number'] . ')') ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Locker</label>
                <input type="text" class="form-control bg-light"
                       value="<?= htmlspecialchars($contractLocker['locker_code'] . ' - ' . $contractLocker['station_name'] . ' (' . $contractLocker['size_name'] . ')') ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Rental Type</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $contract['rental_type'] ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Start Date/Time</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= formatDateTime($contract['start_datetime']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">End Date/Time</label>
                <input type="text"
                       class="form-control bg-light <?= $isOverdue ? 'text-danger fw-bold' : '' ?>"
                       value="<?= formatDateTime($contract['end_datetime']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($displayStatus) ?>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Total Amount</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= formatCurrency($contract['total_amount']) ?>"
                       disabled
                >
            </div>
            <?php if (!empty($contract['notes'])): ?>
            <div class="col-md-12 mb-3">
                <label class="form-label fw-bold">Notes</label>
                <textarea class="form-control bg-light" rows="2" disabled>
                    <?= htmlspecialchars($contract['notes']) ?>
                </textarea>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============ EDITABLE MODE for Active / Extended (only status & notes) ============ -->
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i>
    Only <strong>Status</strong> and <strong>Notes</strong> can be edited here.
    To extend the duration, use <a href="<?= BASE_URL ?>/transactions/extend_rental.php" class="alert-link">Extend Rental</a>.
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>

            <div class="row">
                <!-- Read-only fields -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">User</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($contractUser['last_name'] . ', ' . $contractUser['first_name'] . ' (' . $contractUser['commuter_number'] . ')') ?>"
                           disabled
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Locker</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= htmlspecialchars($contractLocker['locker_code'] . ' - ' . $contractLocker['station_name'] . ' (' . $contractLocker['size_name'] . ')') ?>"
                           disabled
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Rental Type</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= $contract['rental_type'] ?>"
                           disabled
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Start Date/Time</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= formatDateTime($contract['start_datetime']) ?>"
                           disabled
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">End Date/Time</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= formatDateTime($contract['end_datetime']) ?>"
                           disabled
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Total Amount</label>
                    <input type="text"
                           class="form-control bg-light"
                           value="<?= formatCurrency($contract['total_amount']) ?>"
                           disabled
                    >
                </div>

                <!-- Editable fields -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="Active" <?= $contract['status'] == 'Active' ? 'selected' : '' ?>>
                            Active
                        </option>
                        <option value="Extended" <?= $contract['status'] == 'Extended' ? 'selected' : '' ?>>
                            Extended
                        </option>
                    </select>
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> Active = original rental period. Extended = rental has been extended.
                    </small>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label fw-bold">Notes</label>
                    <textarea name="notes" class="form-control" rows="2">
                        <?= htmlspecialchars($contract['notes']) ?>
                    </textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Update Contract
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

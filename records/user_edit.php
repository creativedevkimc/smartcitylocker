<?php
/**
 * File:        user_edit.php
 * Description: Edit user (commuter) — pre-filled form for updating user
 *              details using prepared-statement UPDATE.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit User';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$user = $conn->query("SELECT * FROM users WHERE user_id=$id")->fetch_assoc();
if (!$user) {
    setFlashMessage('danger', 'User not found.');
    redirect('users.php');
}

// Check user state for read-only logic
$userActiveContracts = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE user_id=$id AND status IN ('Active','Extended')")->fetch_assoc()['cnt'];
$userOverdueContracts = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE user_id=$id AND status IN ('Active','Extended') AND end_datetime < NOW()")->fetch_assoc()['cnt'];
$unsettledPenaltyTotal = $conn->query("SELECT COALESCE(SUM(ca.penalty_amount),0) as total FROM cancellations ca JOIN contracts c ON ca.contract_id=c.contract_id WHERE c.user_id=$id AND ca.penalty_amount > 0 AND ca.settled=0")->fetch_assoc()['total'];
$hasActiveContracts = $userActiveContracts > 0;
$isSuspendedWithPenalties = $user['status'] === 'Suspended' && $unsettledPenaltyTotal > 0;
$isSuspendedWithOverdue = $user['status'] === 'Suspended' && $userOverdueContracts > 0;
$lockStatusToSuspended = $isSuspendedWithPenalties || $isSuspendedWithOverdue;
$isFullyLocked = $lockStatusToSuspended || $hasActiveContracts; // read-only when suspended with unresolved penalties/overdue OR has active contracts

// Get the first overdue contract ID for pre-filling Checkout/Return link
$firstOverdueContractId = 0;
if ($isSuspendedWithOverdue) {
    $firstOverdueContractId = $conn->query("SELECT contract_id FROM contracts WHERE user_id=$id AND status IN ('Active','Extended') AND end_datetime < NOW() ORDER BY end_datetime ASC LIMIT 1")->fetch_assoc()['contract_id'] ?? 0;
}
// Get the first active contract ID for pre-filling Checkout/Return link (for active contracts info banner)
$firstActiveContractId = 0;
if ($hasActiveContracts) {
    $firstActiveContractId = $conn->query("SELECT contract_id FROM contracts WHERE user_id=$id AND status IN ('Active','Extended') ORDER BY end_datetime ASC LIMIT 1")->fetch_assoc()['contract_id'] ?? 0;
}

// process the update
$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $ln = sanitize($conn, $_POST['last_name']);
        $fn = sanitize($conn, $_POST['first_name']);
        $em = sanitize($conn, $_POST['email_address']);
        $ph = sanitize($conn, $_POST['phone_number']);
        $addr = sanitize($conn, $_POST['address']);
        $stat = sanitize($conn, $_POST['status']);

    // Block reactivation if user has unsettled penalties or overdue contracts
    if ($user['status'] === 'Suspended' && $stat !== 'Suspended') {
        if ($unsettledPenaltyTotal > 0) {
            $error = 'Cannot change status: User has unsettled penalties totalling ' . formatCurrency($unsettledPenaltyTotal) . '. Settle them first on the <a href="user_view.php?id=' . $id . '">user profile page</a>.';
        } elseif ($userOverdueContracts > 0) {
            $error = 'Cannot change status: User has ' . $userOverdueContracts . ' overdue contract(s). Process Checkout/Return first.';
        }
    }

    // Block setting to Inactive if user has active contracts
    if (empty($error) && $stat === 'Inactive' && $hasActiveContracts) {
        $error = 'Cannot set to Inactive: User has ' . $userActiveContracts . ' active contract(s). Complete or cancel them first via <a href="' . BASE_URL . '/transactions/return_locker.php">Checkout/Return</a>.';
    }

    if (empty($error)) {
        $upd = $conn->prepare("UPDATE users SET last_name=?, first_name=?, email_address=?, phone_number=?, address=?, status=? WHERE user_id=?");
        $upd->bind_param("ssssssi", $ln, $fn, $em, $ph, $addr, $stat, $id);

        if ($upd->execute()) {
            setFlashMessage('success', 'User info saved.');
            redirect('users.php');
        } else {
            $error = "Problem saving: " . $upd->error;
        }
        $upd->close();
    }
    // re-fetch user data after update attempt
    $user = $conn->query("SELECT * FROM users WHERE user_id=$id")->fetch_assoc();
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-<?= $isFullyLocked ? 'lock' : 'pencil-square' ?>" aria-hidden="true"></i>
        <?= $isFullyLocked ? 'View' : 'Edit' ?> User: <?= $user['commuter_number'] ?>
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
<!-- ============ READ-ONLY MODE: suspended with unresolved penalties or overdue ============ -->
<div class="alert alert-warning" role="alert">
    <i class="bi bi-lock"></i>
    <?php if ($isSuspendedWithPenalties): ?>
        This user is <strong>Suspended</strong> with unsettled penalties totalling <strong><?= formatCurrency($unsettledPenaltyTotal) ?></strong>. All fields are read-only until penalties are settled on the <a href="user_view.php?id=<?= $id ?>" class="alert-link">user profile page</a>.
    <?php elseif ($isSuspendedWithOverdue): ?>
        This user is <strong>Suspended</strong> with <strong><?= $userOverdueContracts ?> overdue contract(s)</strong>. All fields are read-only until overdue contracts are settled via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstOverdueContractId ?>" class="alert-link">Checkout/Return</a>.
    <?php elseif ($hasActiveContracts): ?>
        This user has <strong><?= $userActiveContracts ?> active contract(s)</strong>. Status cannot be set to Inactive until all contracts are completed or cancelled via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a>.
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Last Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($user['last_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">First Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($user['first_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Email Address</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($user['email_address']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Phone Number</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($user['phone_number']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-8 mb-3">
                <label class="form-label fw-bold">Address</label>
                <textarea class="form-control bg-light" rows="2" disabled>
                    <?= htmlspecialchars($user['address']) ?>
                </textarea>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($user['status']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============ EDITABLE MODE ============ -->

<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit user">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="last_name"
                           id="last_name"
                           class="form-control"
                           value="<?= htmlspecialchars($user['last_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="first_name"
                           id="first_name"
                           class="form-control"
                           value="<?= htmlspecialchars($user['first_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email_address" class="form-label">Email Address <span aria-label="required">*</span></label>
                    <input type="email"
                           name="email_address"
                           id="email_address"
                           class="form-control"
                           value="<?= htmlspecialchars($user['email_address']) ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone_number" class="form-label">Phone Number <span aria-label="required">*</span></label>
                    <input type="text"
                           name="phone_number"
                           id="phone_number"
                           class="form-control"
                           value="<?= htmlspecialchars($user['phone_number']) ?>"
                           required
                    >
                </div>
                <div class="col-md-8 mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea name="address" id="address" class="form-control" rows="2">
                        <?= htmlspecialchars($user['address']) ?>
                    </textarea>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="Active" <?= $user['status'] == 'Active' ? 'selected' : '' ?>>
                            Active
                        </option>
                        <option value="Inactive" <?= $user['status'] == 'Inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>
                        <option value="Suspended" <?= $user['status'] == 'Suspended' ? 'selected' : '' ?>>
                            Suspended
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update User
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

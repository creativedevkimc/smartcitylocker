<?php
/**
 * File:        locker_size_edit.php
 * Description: Edit locker category — pre-filled form for updating category
 *              dimensions, rates, and status using prepared-statement UPDATE.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Edit Locker Category';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$size = $conn->query("SELECT * FROM locker_categories WHERE category_id=$id")->fetch_assoc();
if (empty($size)) {
    setFlashMessage('danger', 'That size doesnt exist.');
    redirect('locker_sizes.php');
}

// Check category state for read-only logic
$lockerCount = $conn->query("SELECT COUNT(*) as cnt FROM lockers WHERE category_id=$id")->fetch_assoc()['cnt'];
$activeContractCount = $conn->query("SELECT COUNT(*) as cnt FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id WHERE l.category_id=$id AND c.status IN ('Active','Extended')")->fetch_assoc()['cnt'];
$hasActiveContracts = $activeContractCount > 0;
$hasLockers = $lockerCount > 0;
$lockRates = $hasActiveContracts; // can't change rates mid-contract
$lockCode = $hasLockers; // can't change code if lockers use this category

// Get the first active contract ID for pre-filling Checkout/Return link
$firstActiveContractId = 0;
if ($hasActiveContracts) {
    $firstActiveContractId = $conn->query("SELECT c.contract_id FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id WHERE l.category_id=$id AND c.status IN ('Active','Extended') ORDER BY c.end_datetime ASC LIMIT 1")->fetch_assoc()['contract_id'] ?? 0;
}

$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $code = sanitize($conn, $_POST['category_code']);
        $name = sanitize($conn, $_POST['size_name']);
        $desc = sanitize($conn, $_POST['description']);
        $w = floatval($_POST['width_cm']);
        $h = floatval($_POST['height_cm']);
        $d = floatval($_POST['depth_cm']);
        $hrRate = floatval($_POST['hourly_rate']);
        $dayRate = floatval($_POST['daily_rate']);
        $stat = sanitize($conn, $_POST['status']);

    // Server-side guard: block setting to Inactive if active contracts exist
    if ($stat === 'Inactive' && $hasActiveContracts) {
        $error = "Cannot set to Inactive — there are $activeContractCount active contract(s) using lockers in this category. Complete or cancel them first.";
    }

    if (empty($error)) {
        $upd = $conn->prepare("UPDATE locker_categories SET category_code=?, size_name=?, description=?, width_cm=?, height_cm=?, depth_cm=?, hourly_rate=?, daily_rate=?, status=? WHERE category_id=?");
        $upd->bind_param("sssdddddsi", $code, $name, $desc, $w, $h, $d, $hrRate, $dayRate, $stat, $id);

        if ($upd->execute()) {
            $oldStatus = $size['status'];
            $newStatus = $stat;

            // Cascade: when category goes "Inactive"
            // - Set all Available lockers in this category to "Out of Service" to block new bookings
            // - Occupied lockers are LEFT ALONE (active contracts were already blocked above)
            if ($newStatus === 'Inactive' && $oldStatus !== 'Inactive') {
                $conn->query("UPDATE lockers SET status='Out of Service' WHERE category_id=$id AND status='Available'");
                $affected = $conn->affected_rows;
                setFlashMessage('success', "Category set to Inactive. $affected locker(s) set to Out of Service. No new bookings can be made for this category.");
            }
            // Cascade: when category goes back to "Active"
            // - Restore "Out of Service" lockers back to "Available"
            //   BUT only if they don't have an open/in-progress maintenance ticket
            //   AND only if their station is also Active
            elseif ($newStatus === 'Active' && $oldStatus !== 'Active') {
                $conn->query("
                    UPDATE lockers l
                    JOIN stations s ON l.station_id = s.station_id
                    SET l.status='Available'
                    WHERE l.category_id=$id
                    AND l.status='Out of Service'
                    AND s.status='Active'
                    AND l.locker_id NOT IN (
                        SELECT locker_id FROM maintenance_tickets
                        WHERE status IN ('Open', 'In Progress')
                    )
                ");
                $restored = $conn->affected_rows;
                $skipped = $conn->query("SELECT COUNT(*) as cnt FROM lockers l JOIN stations s ON l.station_id=s.station_id WHERE l.category_id=$id AND l.status='Out of Service' AND s.status!='Active'")->fetch_assoc()['cnt'];
                $msg = "Category reactivated. $restored locker(s) restored to Available.";
                if ($skipped > 0) $msg .= " $skipped locker(s) remain Out of Service because their station is not Active.";
                setFlashMessage('success', $msg);
            }
            else {
                setFlashMessage('success', 'Category updated.');
            }

            redirect('locker_sizes.php');
        } else {
            $error = "Save failed: " . $upd->error;
        }
        $upd->close();
    }
    }
    }
    $size = $conn->query("SELECT * FROM locker_categories WHERE category_id=$id")->fetch_assoc();

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-<?= $hasActiveContracts ? 'lock' : 'pencil-square' ?>" aria-hidden="true"></i>
        <?= $hasActiveContracts ? 'View' : 'Edit' ?> Category: <?= $size['category_code'] ?> &ndash; <?= $size['size_name'] ?>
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

<?php if ($hasActiveContracts): ?>
<!-- ============ READ-ONLY MODE: category has active contracts ============ -->
<div class="alert alert-warning" role="alert">
    <i class="bi bi-lock"></i>
    This category has <strong><?= $activeContractCount ?> active contract(s)</strong> using its lockers. All fields are read-only to prevent mid-contract changes. Complete or cancel all contracts via <a href="<?= BASE_URL ?>/transactions/return_locker.php?contract_id=<?= $firstActiveContractId ?>" class="alert-link">Checkout/Return</a> first.
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold">Category Code</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($size['category_code']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-5 mb-3">
                <label class="form-label fw-bold">Category Name</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= htmlspecialchars($size['size_name']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Status</label>
                <div class="form-control bg-light">
                    <?= getStatusBadge($size['status']) ?>
                </div>
            </div>
            <div class="col-md-12 mb-3">
                <label class="form-label fw-bold">Description</label>
                <textarea class="form-control bg-light" rows="2" disabled>
                    <?= htmlspecialchars($size['description']) ?>
                </textarea>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Width (cm)</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $size['width_cm'] ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Height (cm)</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $size['height_cm'] ?>"
                       disabled
                >
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label fw-bold">Depth (cm)</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= $size['depth_cm'] ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Hourly Rate (₱)</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= formatCurrency($size['hourly_rate']) ?>"
                       disabled
                >
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold">Daily Rate (₱)</label>
                <input type="text"
                       class="form-control bg-light"
                       value="<?= formatCurrency($size['daily_rate']) ?>"
                       disabled
                >
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============ EDITABLE MODE ============ -->
<?php if ($hasLockers): ?>
<div class="alert alert-info" role="alert">
    <i class="bi bi-info-circle"></i>
    This category has <strong><?= $lockerCount ?> locker(s)</strong> assigned. Category Code is read-only.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Edit locker category">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="category_code" class="form-label">Category Code <span aria-label="required">*</span></label>
                    <?php if ($lockCode): ?>
                        <input type="text"
                               class="form-control bg-light"
                               value="<?= htmlspecialchars($size['category_code']) ?>"
                               disabled
                        >
                        <input type="hidden"
                               name="category_code"
                               value="<?= htmlspecialchars($size['category_code']) ?>"
                        >
                    <?php else: ?>
                        <input type="text"
                               name="category_code"
                               id="category_code"
                               class="form-control"
                               value="<?= htmlspecialchars($size['category_code']) ?>"
                               required
                        >
                    <?php endif; ?>
                </div>
                <div class="col-md-5 mb-3">
                    <label for="size_name" class="form-label">Category Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="size_name"
                           id="size_name"
                           class="form-control"
                           value="<?= htmlspecialchars($size['size_name']) ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option
                            value="Active"
                            <?= $size['status'] == 'Active' ? 'selected' : '' ?>
                        >
                            Active
                        </option>
                        <option
                            value="Inactive"
                            <?= $size['status'] == 'Inactive' ? 'selected' : '' ?>
                        >
                            Inactive
                        </option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="2">
                        <?= htmlspecialchars($size['description']) ?>
                    </textarea>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="width_cm" class="form-label">Width (cm) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.1"
                           name="width_cm"
                           id="width_cm"
                           class="form-control"
                           value="<?= $size['width_cm'] ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="height_cm" class="form-label">Height (cm) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.1"
                           name="height_cm"
                           id="height_cm"
                           class="form-control"
                           value="<?= $size['height_cm'] ?>"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="depth_cm" class="form-label">Depth (cm) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.1"
                           name="depth_cm"
                           id="depth_cm"
                           class="form-control"
                           value="<?= $size['depth_cm'] ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="hourly_rate" class="form-label">Hourly Rate (₱) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.01"
                           name="hourly_rate"
                           id="hourly_rate"
                           class="form-control"
                           value="<?= $size['hourly_rate'] ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="daily_rate" class="form-label">Daily Rate (₱) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.01"
                           name="daily_rate"
                           id="daily_rate"
                           class="form-control"
                           value="<?= $size['daily_rate'] ?>"
                           required
                    >
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Update Category
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

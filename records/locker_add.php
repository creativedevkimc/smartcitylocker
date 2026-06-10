<?php
/**
 * File:        locker_add.php
 * Description: Add new locker unit — form with auto-generated locker code,
 *              station/category selection, and prepared-statement INSERT.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Add Locker';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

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

    $ins = $conn->prepare("INSERT INTO lockers (locker_code, station_id, category_id, floor_number, locker_number, status) VALUES (?, ?, ?, ?, ?, ?)");
    $ins->bind_param("siiiss", $code, $stId, $szId, $floor, $num, $stat);

    if ($ins->execute()) {
        setFlashMessage('success', 'Locker added.');
        redirect('lockers.php');
    }
    $error = "Insert failed: " . $ins->error;
    $ins->close();
    }
}

// load dropdown options
$stationList = $conn->query("SELECT * FROM stations WHERE status='Active' ORDER BY station_name");
$sizeList = $conn->query("SELECT * FROM locker_categories WHERE status='Active' ORDER BY size_name");
require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-lock" aria-hidden="true"></i> Add New Locker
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

<div class="card">
    <div class="card-body">
        <form method="POST" aria-label="Add new locker">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="locker_code" class="form-label">Locker Code <span aria-label="required">*</span></label>
                    <input type="text"
                           name="locker_code"
                           id="locker_code"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="station_id" class="form-label">Station <span aria-label="required">*</span></label>
                    <select name="station_id" id="station_id" class="form-select" required>
                        <option value="">
                            Select Station
                        </option>
                        <?php while ($s = $stationList->fetch_assoc()): ?>
                            <option value="<?= $s['station_id'] ?>">
                                <?= $s['station_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="category_id" class="form-label">Category <span aria-label="required">*</span></label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <option value="">
                            Select Category
                        </option>
                        <?php while ($sz = $sizeList->fetch_assoc()): ?>
                            <option value="<?= $sz['category_id'] ?>">
                                <?= $sz['size_name'] ?> (<?= formatCurrency($sz['hourly_rate']) ?>/hr)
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
                           value="1"
                           min="1"
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="locker_number" class="form-label">Locker Number <span aria-label="required">*</span></label>
                    <input type="text"
                           name="locker_number"
                           id="locker_number"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="Available">
                            Available
                        </option>
                        <option value="Out of Service">
                            Out of Service
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Save Locker
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

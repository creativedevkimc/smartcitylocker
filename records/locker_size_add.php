<?php
/**
 * File:        locker_size_add.php
 * Description: Add new locker category — form with auto-generated category code,
 *              dimensions, hourly/daily rates, and prepared-statement INSERT.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Add Locker Category';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$error = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        // dimensions and rates
        $code = sanitize($conn, $_POST['category_code']);
        $name = sanitize($conn, $_POST['size_name']);
        $desc = sanitize($conn, $_POST['description']);
        $w = floatval($_POST['width_cm']);
        $h = floatval($_POST['height_cm']);
        $d = floatval($_POST['depth_cm']);
        $hrRate = floatval($_POST['hourly_rate']);
        $dayRate = floatval($_POST['daily_rate']);
        $stat = sanitize($conn, $_POST['status']);

    $ins = $conn->prepare("INSERT INTO locker_categories (category_code, size_name, description, width_cm, height_cm, depth_cm, hourly_rate, daily_rate, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->bind_param("sssddddds", $code, $name, $desc, $w, $h, $d, $hrRate, $dayRate, $stat);

    if ($ins->execute()) {
        setFlashMessage('success', 'New locker size created.');
        redirect('locker_sizes.php');
    } else {
        $error = "Could not save: " . $ins->error;
    }
    $ins->close();
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-grid" aria-hidden="true"></i> Add Locker Category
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
        <form method="POST" aria-label="Add locker category">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="category_code" class="form-label">Category Code <span aria-label="required">*</span></label>
                    <input type="text"
                           name="category_code"
                           id="category_code"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-5 mb-3">
                    <label for="size_name" class="form-label">Category Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="size_name"
                           id="size_name"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="Active">
                            Active
                        </option>
                        <option value="Inactive">
                            Inactive
                        </option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="width_cm" class="form-label">Width (cm) <span aria-label="required">*</span></label>
                    <input type="number"
                           step="0.1"
                           name="width_cm"
                           id="width_cm"
                           class="form-control"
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
                           required
                    >
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Save Category
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<?php
/**
 * File:        station_add.php
 * Description: Add new transit station — form with auto-generated station code,
 *              validated fields, and prepared-statement INSERT.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Add Station';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        // collect inputs
        $data = [
            'code' => sanitize($conn, $_POST['station_code']),
            'name' => sanitize($conn, $_POST['station_name']),
            'addr' => sanitize($conn, $_POST['address']),
            'city' => sanitize($conn, $_POST['city']),
            'hours' => sanitize($conn, $_POST['operating_hours']),
            'status' => sanitize($conn, $_POST['status'])
        ];

    $stmt = $conn->prepare("INSERT INTO stations (station_code, station_name, address, city, operating_hours, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $data['code'], $data['name'], $data['addr'], $data['city'], $data['hours'], $data['status']);

    if ($stmt->execute()) {
        setFlashMessage('success', 'Station added!');
        redirect('stations.php');
    } else {
        $error = "Failed to add station: " . $stmt->error;
    }
    $stmt->close();
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-building-lock" aria-hidden="true"></i> Add New Station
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
        <form method="POST" aria-label="Add new station">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="station_code" class="form-label">Station Code <span aria-label="required">*</span></label>
                    <input type="text"
                           name="station_code"
                           id="station_code"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-8 mb-3">
                    <label for="station_name" class="form-label">Station Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="station_name"
                           id="station_name"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="address" class="form-label">Address <span aria-label="required">*</span></label>
                    <textarea name="address" id="address" class="form-control" rows="2" required></textarea>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="city" class="form-label">City <span aria-label="required">*</span></label>
                    <input type="text"
                           name="city"
                           id="city"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-3 mb-3">
                    <label for="operating_hours" class="form-label">Operating Hours</label>
                    <input type="text"
                           name="operating_hours"
                           id="operating_hours"
                           class="form-control"
                           value="05:00-23:00"
                    >
                </div>
                <div class="col-md-3 mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="Active">
                            Active
                        </option>
                        <option value="Inactive">
                            Inactive
                        </option>
                        <option value="Under Maintenance">
                            Under Maintenance
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Save Station
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

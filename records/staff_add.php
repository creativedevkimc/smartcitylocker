<?php
/**
 * File:        staff_add.php
 * Description: Add new maintenance staff — form with auto-generated staff number,
 *              station assignment, shift schedule, and prepared-statement INSERT.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Add Staff';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $staffNum = generateNumber('STF', $conn, 'maintenance_staff', 'staff_number');
        $ln = sanitize($conn, $_POST['last_name']);
        $fn = sanitize($conn, $_POST['first_name']);
        $em = sanitize($conn, $_POST['email_address']);
        $ph = sanitize($conn, $_POST['phone_number']);
        $spec = sanitize($conn, $_POST['shift_schedule']);
        $stId = !empty($_POST['station_id']) ? intval($_POST['station_id']) : null;
        $stat = sanitize($conn, $_POST['status']);

    $ins = $conn->prepare("INSERT INTO maintenance_staff (staff_number, last_name, first_name, email_address, phone_number, shift_schedule, station_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->bind_param("ssssssis", $staffNum, $ln, $fn, $em, $ph, $spec, $stId, $stat);

    if ($ins->execute()) {
        setFlashMessage('success', "Staff member $staffNum added.");
        redirect('staff.php');
    } else {
        $error = "Could not add staff: " . $ins->error;
    }
    $ins->close();
    }
}

$stationOpts = $conn->query("SELECT * FROM stations WHERE status='Active' ORDER BY station_name");
require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-gear" aria-hidden="true"></i> Add Staff Member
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
        <form method="POST" aria-label="Add staff member">
            <?= csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="last_name"
                           id="last_name"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name <span aria-label="required">*</span></label>
                    <input type="text"
                           name="first_name"
                           id="first_name"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email_address" class="form-label">Email Address <span aria-label="required">*</span></label>
                    <input type="email"
                           name="email_address"
                           id="email_address"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3">
                    <label for="phone_number" class="form-label">Phone Number <span aria-label="required">*</span></label>
                    <input type="text"
                           name="phone_number"
                           id="phone_number"
                           class="form-control"
                           required
                    >
                </div>
                <div class="col-md-4 mb-3">
                    <label for="shift_schedule" class="form-label">Shift Schedule</label>
                    <select name="shift_schedule" id="shift_schedule" class="form-select">
                        <option value="Morning">
                            Morning
                        </option>
                        <option value="Afternoon">
                            Afternoon
                        </option>
                        <option value="Night">
                            Night
                        </option>
                        <option value="Rotating">
                            Rotating
                        </option>
                        <option value="Weekend">
                            Weekend
                        </option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="station_id" class="form-label">Assigned Station</label>
                    <select name="station_id" id="station_id" class="form-select">
                        <option value="">
                            -- None --
                        </option>
                        <?php while ($s = $stationOpts->fetch_assoc()): ?>
                            <option value="<?= $s['station_id'] ?>">
                                <?= $s['station_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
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
                        <option value="On Leave">
                            On Leave
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Save Staff
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

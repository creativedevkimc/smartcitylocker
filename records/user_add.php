<?php
/**
 * File:        user_add.php
 * Description: Add new user (commuter) — form with auto-generated commuter
 *              number, validated fields, and prepared-statement INSERT.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Add User';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

// handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        // auto-generate the user number
        $newNum = generateNumber('CMT', $conn, 'users', 'commuter_number');

        // grab all the form data
        $ln = sanitize($conn, $_POST['last_name']);
        $fn = sanitize($conn, $_POST['first_name']);
        $em = sanitize($conn, $_POST['email_address']);
        $ph = sanitize($conn, $_POST['phone_number']);
        $addr = sanitize($conn, $_POST['address']);
        $stat = sanitize($conn, $_POST['status']);

        $stmt = $conn->prepare("INSERT INTO users (commuter_number, last_name, first_name, email_address, phone_number, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $newNum, $ln, $fn, $em, $ph, $addr, $stat);

    if ($stmt->execute()) {
        setFlashMessage('success', "User $newNum created.");
        redirect('users.php');
    } else {
        $error = "Could not save: " . $stmt->error;
    }
    $stmt->close();
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-plus" aria-hidden="true"></i> Add New User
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
        <form method="POST" aria-label="Add new user">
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
                <div class="col-md-8 mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea name="address" id="address" class="form-control" rows="2"></textarea>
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
                        <option value="Suspended">
                            Suspended
                        </option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Save User
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

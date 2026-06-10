<?php
/**
 * File:        locker_size_view.php
 * Description: View locker category details — shows category info, dimensions,
 *              rates, and related locker units under this category.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View Locker Category';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$size = $conn->query("SELECT * FROM locker_categories WHERE category_id=$id")->fetch_assoc();
if (empty($size)) {
    setFlashMessage('danger', 'Size not found.');
    redirect('locker_sizes.php');
}

// which lockers use this size?
$sizeLockers = $conn->query("SELECT l.*, s.station_name FROM lockers l JOIN stations s ON l.station_id=s.station_id WHERE l.category_id=$id ORDER BY l.locker_code");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-grid" aria-hidden="true"></i> Locker Category: <?= $size['size_name'] ?>
    </h3>
    <div>
        <a href="locker_size_edit.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Category Information
            </div>
            <div class="card-body">
                <table class="table table-borderless" aria-label="Category details">
                    <tr><td class="detail-label">Code:</td><td><?= $size['category_code'] ?></td></tr>
                    <tr><td class="detail-label">Name:</td><td><?= $size['size_name'] ?></td></tr>
                    <tr><td class="detail-label">Description:</td><td><?= $size['description'] ?></td></tr>
                    <tr><td class="detail-label">Dimensions:</td><td><?= $size['width_cm'] ?> &times; <?= $size['height_cm'] ?> &times; <?= $size['depth_cm'] ?> cm</td></tr>
                    <tr><td class="detail-label">Hourly Rate:</td><td><?= formatCurrency($size['hourly_rate']) ?></td></tr>
                    <tr><td class="detail-label">Daily Rate:</td><td><?= formatCurrency($size['daily_rate']) ?></td></tr>
                    <tr><td class="detail-label">Status:</td><td><?= getStatusBadge($size['status']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-lock" aria-hidden="true"></i> Lockers in this Category
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="Lockers in category">
                    <thead>
                        <tr>
                            <th scope="col">Locker Code</th>
                            <th scope="col">Station</th>
                            <th scope="col">Floor</th>
                            <th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($sizeLockers->num_rows == 0): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No lockers use this size yet.</td></tr>
                    <?php else: while ($l = $sizeLockers->fetch_assoc()): ?>
                        <tr>
                            <td><a href="locker_view.php?id=<?= $l['locker_id'] ?>"><strong><?= $l['locker_code'] ?></strong></a></td>
                            <td><?= $l['station_name'] ?></td>
                            <td><?= $l['floor_number'] ?></td>
                            <td><?= getStatusBadge($l['status']) ?></td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

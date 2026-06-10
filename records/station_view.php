<?php
/**
 * File:        station_view.php
 * Description: View transit station details — shows station info and related
 *              locker units assigned to the station.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'View Station';
require_once '../includes/header.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
$station = $conn->query("SELECT * FROM stations WHERE station_id=$id")->fetch_assoc();
if (!$station) {
    setFlashMessage('danger', 'Station not found.');
    redirect('stations.php');
}

// grab all lockers installed at this station
$stationLockers = $conn->query("SELECT l.*, lc.size_name FROM lockers l JOIN locker_categories lc ON l.category_id=lc.category_id WHERE l.station_id=$id ORDER BY l.locker_code");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-building-lock" aria-hidden="true"></i> Station Details: <?= htmlspecialchars($station['station_code']) ?>
    </h3>
    <div>
        <a href="station_edit.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
        </a>
    </div>
</div>

<div class="row align-items-start">
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Station Information
            </div>
            <div class="card-body">
                <table class="table table-borderless" aria-label="Station details">
                    <tr><td class="detail-label">Code:</td><td><?= htmlspecialchars($station['station_code']) ?></td></tr>
                    <tr><td class="detail-label">Name:</td><td><?= htmlspecialchars($station['station_name']) ?></td></tr>
                    <tr><td class="detail-label">Address:</td><td><?= htmlspecialchars($station['address']) ?></td></tr>
                    <tr><td class="detail-label">City:</td><td><?= htmlspecialchars($station['city']) ?></td></tr>
                    <tr><td class="detail-label">Hours:</td><td><?= htmlspecialchars($station['operating_hours']) ?></td></tr>
                    <tr><td class="detail-label">Status:</td><td><?= getStatusBadge($station['status']) ?></td></tr>
                    <tr><td class="detail-label">Created:</td><td><?= formatDateTime($station['created_at']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-lock" aria-hidden="true"></i> Lockers at this Station
            </div>
            <div class="card-body p-0">
                <div class="table-responsive view-scroll-list">
                <table class="table table-sm table-hover mb-0" aria-label="Lockers at station">
                    <thead>
                        <tr>
                            <th scope="col">Locker Code</th>
                            <th scope="col">Size</th>
                            <th scope="col">Floor</th>
                            <th scope="col">Number</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($stationLockers->num_rows == 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No lockers installed yet.</td></tr>
                    <?php else: while ($l = $stationLockers->fetch_assoc()): ?>
                        <tr>
                            <td><a href="locker_view.php?id=<?= $l['locker_id'] ?>"><strong><?= $l['locker_code'] ?></strong></a></td>
                            <td><?= $l['size_name'] ?></td>
                            <td><?= $l['floor_number'] ?></td>
                            <td><?= $l['locker_number'] ?></td>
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

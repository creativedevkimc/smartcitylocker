<?php
/**
 * File:        stations.php
 * Description: Transit Stations list page — displays all stations with search
 *              and status filters, pagination, and action buttons (View, Edit, Delete).
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Stations';
require_once '../includes/header.php';
requireLogin();

/* filtering - we use an array to build conditions dynamically */
$conditions = [];
$f_name = $_GET['name'] ?? '';
$f_city = $_GET['city'] ?? '';
$f_stat = $_GET['status'] ?? '';

if (!empty($f_name)) $conditions[] = "station_name LIKE '%" . sanitize($conn, $f_name) . "%'";
if (!empty($f_city)) $conditions[] = "city LIKE '%" . sanitize($conn, $f_city) . "%'";
if (!empty($f_stat)) $conditions[] = "status='" . sanitize($conn, $f_stat) . "'";

$whereClause = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query("SELECT COUNT(*) as n FROM stations WHERE $whereClause")->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("SELECT * FROM stations WHERE $whereClause ORDER BY station_code LIMIT $perPage OFFSET $offset");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-building-lock" aria-hidden="true"></i> Transit Stations Management
    </h3>
    <a href="station_add.php" class="btn btn-primary">
        <i class="bi bi-plus" aria-hidden="true"></i> Add Station
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter stations">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Station Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_name) ?>"
                   placeholder="Search stations..."
            >
        </div>
        <div class="col-md-3">
            <label for="filter-city" class="form-label">City</label>
            <input type="text"
                   name="city"
                   id="filter-city"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_city) ?>"
                   placeholder="Search city..."
            >
        </div>
        <div class="col-md-2">
            <label for="filter-status" class="form-label">Status</label>
            <select name="status" id="filter-status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Active" <?= $f_stat == 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Inactive" <?= $f_stat == 'Inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
                <option value="Under Maintenance" <?= $f_stat == 'Under Maintenance' ? 'selected' : '' ?>>
                    Under Maintenance
                </option>
            </select>
        </div>

    </form>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> stations</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" aria-label="Stations list">
            <thead>
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Station Name</th>
                    <th scope="col">Address</th>
                    <th scope="col">City</th>
                    <th scope="col">Hours</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['station_code'] ?></strong></td>
                    <td><?= $row['station_name'] ?></td>
                    <td><?= $row['address'] ?></td>
                    <td><?= $row['city'] ?></td>
                    <td><?= $row['operating_hours'] ?></td>
                    <td><?= getStatusBadge($row['status']) ?></td>
                    <td class="action-buttons">
                        <a href="station_view.php?id=<?= $row['station_id'] ?>" class="btn btn-sm btn-info" title="View <?= $row['station_code'] ?>" aria-label="View station <?= $row['station_code'] ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                        <a href="station_edit.php?id=<?= $row['station_id'] ?>" class="btn btn-sm btn-warning" title="Edit <?= $row['station_code'] ?>" aria-label="Edit station <?= $row['station_code'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                        <?php
                        $sid = $row['station_id'];
                        $lockerCount = $conn->query("SELECT COUNT(*) AS total FROM lockers WHERE station_id=$sid")->fetch_assoc()['total'];
                        $staffCount = $conn->query("SELECT COUNT(*) AS total FROM maintenance_staff WHERE station_id=$sid")->fetch_assoc()['total'];
                        if ($lockerCount == 0 && $staffCount == 0): ?>
                        <a href="station_delete.php?id=<?= $sid ?>" class="btn btn-sm btn-danger btn-delete" aria-label="Delete station <?= $row['station_code'] ?>" data-name="station <?= htmlspecialchars($row['station_code']) ?> (<?= htmlspecialchars($row['station_name']) ?>)"><i class="bi bi-trash" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php renderPagination($page, $totalPages, $_GET); ?>

<?php require_once '../includes/footer.php'; ?>

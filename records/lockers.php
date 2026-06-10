<?php
/**
 * File:        lockers.php
 * Description: Locker Units list page — displays all individual lockers with
 *              search, station, and status filters, pagination, and action buttons.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Lockers';
require_once '../includes/header.php';
requireLogin();

// three possible filters for the locker list
$selStation = isset($_GET['station']) ? trim($_GET['station']) : '';
$selCat = isset($_GET['category']) ? trim($_GET['category']) : '';
$selStatus = $_GET['status'] ?? '';

$lockerQuery = "SELECT l.*, s.station_name, lc.size_name
    FROM lockers l
    JOIN stations s ON l.station_id=s.station_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE 1=1";
if ($selStation != '') $lockerQuery .= " AND s.station_name LIKE '%" . sanitize($conn, $selStation) . "%'";
if ($selCat != '') $lockerQuery .= " AND lc.size_name LIKE '%" . sanitize($conn, $selCat) . "%'";
if ($selStatus) $lockerQuery .= " AND l.status='" . sanitize($conn, $selStatus) . "'";
$lockerQuery .= " ORDER BY l.locker_code";

// Count query for pagination (reuse same WHERE)
$countQuery = str_replace("SELECT l.*, s.station_name, lc.size_name", "SELECT COUNT(*) as n", $lockerQuery);
$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query($countQuery)->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query($lockerQuery . " LIMIT $perPage OFFSET $offset");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-lock" aria-hidden="true"></i> Locker Units Management
    </h3>
    <a href="locker_add.php" class="btn btn-primary">
        <i class="bi bi-plus" aria-hidden="true"></i> Add Locker
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter lockers" id="lockerFilterForm">
        <div class="col-md-3">
            <label for="filter-station" class="form-label">Station</label>
            <input type="text"
                   name="station"
                   id="filter-station"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($selStation) ?>"
                   placeholder="Search station..."
            >
        </div>
        <div class="col-md-3">
            <label for="filter-category" class="form-label">Category</label>
            <input type="text"
                   name="category"
                   id="filter-category"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($selCat) ?>"
                   placeholder="Search category..."
            >
        </div>
        <div class="col-md-2">
            <label for="filter-status" class="form-label">Status</label>
            <select name="status" id="filter-status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Available" <?= $selStatus == 'Available' ? 'selected' : '' ?>>
                    Available
                </option>
                <option value="Occupied" <?= $selStatus == 'Occupied' ? 'selected' : '' ?>>
                    Occupied
                </option>
                <option value="Out of Service" <?= $selStatus == 'Out of Service' ? 'selected' : '' ?>>
                    Out of Service
                </option>
            </select>
        </div>
    </form>
    <script>
        document.querySelectorAll('#lockerFilterForm select').forEach(function(el) {
            el.addEventListener('change', function() {
                document.getElementById('lockerFilterForm').submit();
            });
        });
    </script>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> lockers</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" aria-label="Lockers list">
            <thead>
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Station</th>
                    <th scope="col">Category</th>
                    <th scope="col">Floor</th>
                    <th scope="col">Number</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['locker_code'] ?></strong></td>
                    <td><?= $row['station_name'] ?></td>
                    <td><?= $row['size_name'] ?></td>
                    <td><?= $row['floor_number'] ?></td>
                    <td><?= $row['locker_number'] ?></td>
                    <td><?= getStatusBadge($row['status']) ?></td>
                    <td class="action-buttons">
                        <a href="locker_view.php?id=<?= $row['locker_id'] ?>" class="btn btn-sm btn-info" aria-label="View locker <?= $row['locker_code'] ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                        <a href="locker_edit.php?id=<?= $row['locker_id'] ?>" class="btn btn-sm btn-warning" aria-label="Edit locker <?= $row['locker_code'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                        <?php
                        $lkrId = $row['locker_id'];
                        $contractCount = $conn->query("SELECT COUNT(*) AS total FROM contracts WHERE locker_id=$lkrId")->fetch_assoc()['total'];
                        $ticketCount = $conn->query("SELECT COUNT(*) AS total FROM maintenance_tickets WHERE locker_id=$lkrId")->fetch_assoc()['total'];
                        if ($contractCount == 0 && $ticketCount == 0): ?>
                        <a href="locker_delete.php?id=<?= $lkrId ?>" class="btn btn-sm btn-danger btn-delete" aria-label="Delete locker <?= $row['locker_code'] ?>" data-name="locker <?= htmlspecialchars($row['locker_code']) ?>"><i class="bi bi-trash" aria-hidden="true"></i></a>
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

<?php
/**
 * File:        locker_sizes.php
 * Description: Locker Categories list page — displays all locker size categories
 *              with search and status filters, pagination, and action buttons.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Locker Categories';
require_once '../includes/header.php';
requireLogin();

/* filtering - same pattern as records/stations.php */
$conditions = [];
$f_name = $_GET['name'] ?? '';
$showStatus = $_GET['status'] ?? '';

if (!empty($f_name)) $conditions[] = "(category_code LIKE '%" . sanitize($conn, $f_name) . "%' OR size_name LIKE '%" . sanitize($conn, $f_name) . "%')";
if (!empty($showStatus)) $conditions[] = "status='" . sanitize($conn, $showStatus) . "'";

$whereClause = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query("SELECT COUNT(*) as n FROM locker_categories WHERE $whereClause")->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("SELECT * FROM locker_categories WHERE $whereClause ORDER BY category_code LIMIT $perPage OFFSET $offset");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-grid" aria-hidden="true"></i> Locker Categories Management
    </h3>
    <a href="locker_size_add.php" class="btn btn-primary">
        <i class="bi bi-plus" aria-hidden="true"></i> Add Category
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter categories">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Category Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_name) ?>"
                   placeholder="Search categories..."
            >
        </div>
        <div class="col-md-3">
            <label for="filter-status" class="form-label">Status</label>
            <select name="status" id="filter-status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Active" <?= $showStatus == 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Inactive" <?= $showStatus == 'Inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
            </select>
        </div>

    </form>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> categories</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" aria-label="Locker categories list">
            <thead>
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Category</th>
                    <th scope="col">Dimensions (WxHxD cm)</th>
                    <th scope="col">Hourly Rate</th>
                    <th scope="col">Daily Rate</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['category_code'] ?></strong></td>
                    <td><?= $row['size_name'] ?></td>
                    <td><?= $row['width_cm'] ?> &times; <?= $row['height_cm'] ?> &times; <?= $row['depth_cm'] ?></td>
                    <td><?= formatCurrency($row['hourly_rate']) ?></td>
                    <td><?= formatCurrency($row['daily_rate']) ?></td>
                    <td><?= getStatusBadge($row['status']) ?></td>
                    <td class="action-buttons">
                        <a href="locker_size_view.php?id=<?= $row['category_id'] ?>" class="btn btn-sm btn-info" aria-label="View category <?= $row['category_code'] ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                        <a href="locker_size_edit.php?id=<?= $row['category_id'] ?>" class="btn btn-sm btn-warning" aria-label="Edit category <?= $row['category_code'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                        <?php
                        $catId = $row['category_id'];
                        $lockerCount = $conn->query("SELECT COUNT(*) AS total FROM lockers WHERE category_id=$catId")->fetch_assoc()['total'];
                        if ($lockerCount == 0): ?>
                        <a href="locker_size_delete.php?id=<?= $catId ?>" class="btn btn-sm btn-danger btn-delete" aria-label="Delete category <?= $row['category_code'] ?>" data-name="category <?= htmlspecialchars($row['category_code']) ?> (<?= htmlspecialchars($row['size_name']) ?>)"><i class="bi bi-trash" aria-hidden="true"></i></a>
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

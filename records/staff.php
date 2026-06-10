<?php
/**
 * File:        staff.php
 * Description: Maintenance Staff list page — displays all staff members with
 *              search and status filters, pagination, and action buttons.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Maintenance Staff';
require_once '../includes/header.php';
requireLogin();

// grab filter params
$fName = $_GET['name'] ?? '';
$fSched = $_GET['shift_schedule'] ?? '';
$fStat = $_GET['status'] ?? '';

$where = "1=1";
if ($fName) $where .= " AND (ms.last_name LIKE '%" . sanitize($conn, $fName) . "%' OR ms.first_name LIKE '%" . sanitize($conn, $fName) . "%')";
if ($fSched) $where .= " AND ms.shift_schedule='" . sanitize($conn, $fSched) . "'";
if ($fStat) $where .= " AND ms.status='" . sanitize($conn, $fStat) . "'";

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query("SELECT COUNT(*) as n FROM maintenance_staff ms WHERE $where")->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("SELECT ms.*, s.station_name FROM maintenance_staff ms LEFT JOIN stations s ON ms.station_id=s.station_id WHERE $where ORDER BY ms.last_name LIMIT $perPage OFFSET $offset");
$schedList = $conn->query("SELECT DISTINCT shift_schedule FROM maintenance_staff ORDER BY shift_schedule");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-gear" aria-hidden="true"></i> Maintenance Staff Management
    </h3>
    <a href="staff_add.php" class="btn btn-primary">
        <i class="bi bi-plus" aria-hidden="true"></i> Add Staff
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter staff">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($fName) ?>"
                   placeholder="Search by name..."
            >
        </div>
        <div class="col-md-2">
            <label for="filter-shift" class="form-label">Shift Schedule</label>
            <select name="shift_schedule" id="filter-shift" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <?php while ($sp = $schedList->fetch_assoc()): ?>
                    <option value="<?= $sp['shift_schedule'] ?>"
                            <?= $fSched == $sp['shift_schedule'] ? 'selected' : '' ?>>
                        <?= $sp['shift_schedule'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filter-status" class="form-label">Status</label>
            <select name="status" id="filter-status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Active" <?= $fStat == 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Inactive" <?= $fStat == 'Inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
                <option value="On Leave" <?= $fStat == 'On Leave' ? 'selected' : '' ?>>
                    On Leave
                </option>
            </select>
        </div>
    </form>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> staff</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" aria-label="Maintenance staff list">
            <thead>
                <tr>
                    <th scope="col">Staff No.</th>
                    <th scope="col">Last Name</th>
                    <th scope="col">First Name</th>
                    <th scope="col">Shift Schedule</th>
                    <th scope="col">Station</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['staff_number'] ?></strong></td>
                    <td><?= $row['last_name'] ?></td>
                    <td><?= $row['first_name'] ?></td>
                    <td><?= $row['shift_schedule'] ?></td>
                    <td><?= $row['station_name'] ?? '<em>Unassigned</em>' ?></td>
                    <td><?= getStatusBadge($row['status']) ?></td>
                    <td class="action-buttons">
                        <a href="staff_view.php?id=<?= $row['staff_id'] ?>" class="btn btn-sm btn-info" aria-label="View staff <?= $row['staff_number'] ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                        <a href="staff_edit.php?id=<?= $row['staff_id'] ?>" class="btn btn-sm btn-warning" aria-label="Edit staff <?= $row['staff_number'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                        <?php
                        $stfId = $row['staff_id'];
                        $ticketCount = $conn->query("SELECT COUNT(*) AS total FROM maintenance_tickets WHERE staff_id=$stfId")->fetch_assoc()['total'];
                        if ($ticketCount == 0): ?>
                        <a href="staff_delete.php?id=<?= $stfId ?>" class="btn btn-sm btn-danger btn-delete" aria-label="Delete staff <?= $row['staff_number'] ?>" data-name="staff <?= htmlspecialchars($row['staff_number']) ?> (<?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>)"><i class="bi bi-trash" aria-hidden="true"></i></a>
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

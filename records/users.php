<?php
/**
 * File:        users.php
 * Description: Users (Commuters) list page — displays all registered users with
 *              search and status filters, pagination, and action buttons.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Users';
require_once '../includes/header.php';
requireLogin();

// build the query based on what filters the user picked
$sqlWhere = "1=1";
$searchName = isset($_GET['name']) ? trim($_GET['name']) : '';
$searchStatus = isset($_GET['status']) ? $_GET['status'] : '';

if ($searchName != '') {
    $safe = sanitize($conn, $searchName);
    $sqlWhere .= " AND (last_name LIKE '%$safe%' OR first_name LIKE '%$safe%')";
}
if ($searchStatus != '') {
    $sqlWhere .= " AND status='" . sanitize($conn, $searchStatus) . "'";
}

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query("SELECT COUNT(*) as n FROM users WHERE $sqlWhere")->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("SELECT * FROM users WHERE $sqlWhere ORDER BY last_name, first_name LIMIT $perPage OFFSET $offset");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-people" aria-hidden="true"></i> Users Management
    </h3>
    <a href="user_add.php" class="btn btn-primary">
        <i class="bi bi-plus" aria-hidden="true"></i> Add User
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" role="search" aria-label="Filter users">
        <div class="col-md-4">
            <label for="filter-name" class="form-label">Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($searchName) ?>"
                   placeholder="Search by name..."
            >
        </div>
        <div class="col-md-3">
            <label for="filter-status" class="form-label">Status</label>
            <select name="status" id="filter-status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Active" <?= $searchStatus == 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Inactive" <?= $searchStatus == 'Inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
                <option value="Suspended" <?= $searchStatus == 'Suspended' ? 'selected' : '' ?>>
                    Suspended
                </option>
            </select>
        </div>

    </form>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> users</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" aria-label="Users list">
            <thead>
                <tr>
                    <th scope="col">Commuter No.</th>
                    <th scope="col">Last Name</th>
                    <th scope="col">First Name</th>
                    <th scope="col">Email Address</th>
                    <th scope="col">Phone Number</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['commuter_number'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['last_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($row['first_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($row['email_address'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($row['phone_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?= getStatusBadge($row['status']) ?>
                        <?php
                        $uid_check = $row['user_id'];
                        $overdueCount = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE user_id=$uid_check AND status IN ('Active','Extended') AND end_datetime < NOW()")->fetch_assoc()['cnt'];
                        if ($overdueCount > 0): ?>
                            <span class="badge badge-soft-pink" title="<?= $overdueCount ?> overdue contract(s)"><i class="bi bi-exclamation-triangle"></i> <?= $overdueCount ?> Overdue</span>
                        <?php endif; ?>
                    </td>
                    <td class="action-buttons">
                        <a href="user_view.php?id=<?= $row['user_id'] ?>" class="btn btn-sm btn-info" aria-label="View user <?= $row['commuter_number'] ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                        <a href="user_edit.php?id=<?= $row['user_id'] ?>" class="btn btn-sm btn-warning" aria-label="Edit user <?= $row['commuter_number'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                        <?php
                        $uid = $row['user_id'];
                        $contractCount = $conn->query("SELECT COUNT(*) AS total FROM contracts WHERE user_id=$uid")->fetch_assoc()['total'];
                        if ($contractCount == 0): ?>
                            <a href="user_delete.php?id=<?= $uid ?>" class="btn btn-sm btn-danger btn-delete" aria-label="Delete user <?= $row['commuter_number'] ?>" data-name="user <?= htmlspecialchars($row['commuter_number']) ?> (<?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>)"><i class="bi bi-trash" aria-hidden="true"></i></a>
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

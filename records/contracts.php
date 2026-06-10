<?php
/**
 * File:        contracts.php
 * Description: Contracts list page — displays all rental contracts with search,
 *              status filters, pagination, and action buttons (View, Edit, Delete).
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Contracts';
require_once '../includes/header.php';
requireLogin();

// get filter values from URL params
$fStatus = $_GET['status'] ?? '';
$fType = $_GET['type'] ?? '';
$fNum = $_GET['number'] ?? '';

// build WHERE clause piece by piece
// Use a computed "display_status" that shows Overdue when Active/Extended contracts are past due
$clauses = ["1=1"];
if ($fStatus == 'Overdue') {
    // Overdue = Active or Extended contracts where end_datetime has passed
    $clauses[] = "c.status IN ('Active','Extended') AND c.end_datetime < NOW()";
} elseif ($fStatus == 'Active') {
    // Active = only Active contracts that are NOT yet past due
    $clauses[] = "c.status='Active' AND c.end_datetime >= NOW()";
} elseif ($fStatus == 'Extended') {
    // Extended = only Extended contracts that are NOT yet past due
    $clauses[] = "c.status='Extended' AND c.end_datetime >= NOW()";
} elseif ($fStatus) {
    $clauses[] = "c.status='" . sanitize($conn, $fStatus) . "'";
}
if ($fType) $clauses[] = "c.rental_type='" . sanitize($conn, $fType) . "'";
if ($fNum) $clauses[] = "c.contract_number LIKE '%" . sanitize($conn, $fNum) . "%'";
$where = implode(' AND ', $clauses);

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalRows = $conn->query("SELECT COUNT(*) as n FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    WHERE $where")->fetch_assoc()['n'];
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name, l.locker_code, s.station_name,
    CASE WHEN c.status IN ('Active','Extended') AND c.end_datetime < NOW() THEN 'Overdue' ELSE c.status END as display_status
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    WHERE $where ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-file-earmark-text"></i> Contracts Management
    </h3>
    <a href="<?= BASE_URL ?>/transactions/book_locker.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Book a Locker
    </a>
</div>

<div class="filter-form">
    <form method="GET" class="row g-2 align-items-end" id="contractFilterForm">
        <div class="col-md-3">
            <label class="form-label">Contract No.</label>
            <input type="text"
                   name="number"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($fNum) ?>"
                   placeholder="e.g. CTR00001"
            >
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Active" <?= $fStatus == 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Completed" <?= $fStatus == 'Completed' ? 'selected' : '' ?>>
                    Completed
                </option>
                <option value="Cancelled" <?= $fStatus == 'Cancelled' ? 'selected' : '' ?>>
                    Cancelled
                </option>
                <option value="Overdue" <?= $fStatus == 'Overdue' ? 'selected' : '' ?>>
                    Overdue
                </option>
                <option value="Extended" <?= $fStatus == 'Extended' ? 'selected' : '' ?>>
                    Extended
                </option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">
                    All
                </option>
                <option value="Hourly" <?= $fType == 'Hourly' ? 'selected' : '' ?>>
                    Hourly
                </option>
                <option value="Daily" <?= $fType == 'Daily' ? 'selected' : '' ?>>
                    Daily
                </option>
            </select>
        </div>
    </form>
    <script>
        document.querySelectorAll('#contractFilterForm select, #contractFilterForm input').forEach(function(el) {
            el.addEventListener('change', function() {
                document.getElementById('contractFilterForm').submit();
            });
        });
    </script>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> contracts</p>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th>Contract No.</th>
                    <th>User</th>
                    <th>Locker</th>
                    <th>Station</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['contract_number'] ?></strong></td>
                    <td><?= $row['user_name'] ?></td>
                    <td><?= $row['locker_code'] ?></td>
                    <td><?= $row['station_name'] ?></td>
                    <td><?= $row['rental_type'] ?></td>
                    <td><?= formatCurrency($row['total_amount']) ?></td>
                    <td><?= getStatusBadge($row['display_status']) ?></td>
                    <td class="action-buttons">
                        <a href="contract_view.php?id=<?= $row['contract_id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                        <a href="contract_edit.php?id=<?= $row['contract_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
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

<?php
/**
 * File:        user_activity_report.php
 * Description: User Engagement Report — shows rental transactions and total
 *              amount spent per user with time-dimension filtering.
 * Author:      Reynalda — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'User Engagement Report';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

// user activity - who's renting the most?
$pickYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$pickMonth = isset($_GET['month']) ? intval($_GET['month']) : '';
$pickDay = isset($_GET['day']) ? intval($_GET['day']) : '';
$f_name = $_GET['name'] ?? '';

if ($pickMonth < 1 || $pickMonth > 12) {
    $pickMonth = '';
}
if ($pickDay < 1 || $pickDay > 31) {
    $pickDay = '';
}

// build date filter
$dateCond = "1=1";
if ($pickDay && $pickMonth) {
    $fullDate = $pickYear . '-' . str_pad($pickMonth, 2, '0', STR_PAD_LEFT) . '-' . str_pad($pickDay, 2, '0', STR_PAD_LEFT);
    $dateCond .= " AND DATE(c.start_datetime) = '$fullDate'";
} elseif ($pickMonth) {
    $dateCond .= " AND YEAR(c.start_datetime) = $pickYear AND MONTH(c.start_datetime) = $pickMonth";
} else {
    $dateCond .= " AND YEAR(c.start_datetime) = $pickYear";
}

/* filtering - same pattern as records/stations.php */
$conditions = [];
if (!empty($f_name)) $conditions[] = "(u.last_name LIKE '%" . sanitize($conn, $f_name) . "%' OR u.first_name LIKE '%" . sanitize($conn, $f_name) . "%' OR u.commuter_number LIKE '%" . sanitize($conn, $f_name) . "%')";
$whereClause = count($conditions) > 0 ? ' AND ' . implode(' AND ', $conditions) : '';

// CSV Download handler
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csvResult = $conn->query("
        SELECT u.commuter_number, CONCAT(u.last_name, ', ', u.first_name) as user_name,
        COUNT(c.contract_id) as total_bookings,
        SUM(c.total_amount) as total_spent,
        AVG(c.total_amount) as avg_spent,
        SUM(CASE WHEN c.status='Completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN c.status='Cancelled' THEN 1 ELSE 0 END) as cancelled
        FROM contracts c
        JOIN users u ON c.user_id=u.user_id
        WHERE $dateCond $whereClause
        GROUP BY u.user_id
        ORDER BY total_bookings DESC
    ");
    $filename = 'User_Engagement_Report_' . $pickYear . ($pickMonth ? '_' . str_pad($pickMonth, 2, '0', STR_PAD_LEFT) : '') . ($pickDay ? '_' . str_pad($pickDay, 2, '0', STR_PAD_LEFT) : '') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Commuter No.', 'Name', 'Rentals', 'Completed', 'Cancelled', 'Total Spent', 'Avg Spent']);
    while ($row = $csvResult->fetch_assoc()) {
        fputcsv($out, [$row['commuter_number'], $row['user_name'], $row['total_bookings'], $row['completed'], $row['cancelled'], $row['total_spent'], $row['avg_spent']]);
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';

// Count for pagination
$countSql = "SELECT COUNT(*) as cnt FROM (
    SELECT u.user_id
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    WHERE $dateCond $whereClause
    GROUP BY u.user_id
) sub";
$totalRows = $conn->query($countSql)->fetch_assoc()['cnt'];

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// main query - aggregate per user with pagination
$result = $conn->query("
    SELECT u.commuter_number, CONCAT(u.last_name, ', ', u.first_name) as user_name,
    COUNT(c.contract_id) as total_bookings,
    SUM(c.total_amount) as total_spent,
    AVG(c.total_amount) as avg_spent,
    SUM(CASE WHEN c.status='Completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN c.status='Cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    WHERE $dateCond $whereClause
    GROUP BY u.user_id
    ORDER BY total_bookings DESC
    LIMIT $perPage OFFSET $offset");

$summary = $conn->query("SELECT COUNT(DISTINCT user_id) as users, COUNT(*) as bookings, COALESCE(SUM(total_amount),0) as revenue FROM contracts c WHERE $dateCond")->fetch_assoc();

// Chart data: top 10 users by rental count
$chartQuery = $conn->query("
    SELECT CONCAT(u.last_name, ', ', LEFT(u.first_name,1), '.') as short_name,
    COUNT(c.contract_id) as total_bookings,
    COALESCE(SUM(c.total_amount), 0) as total_spent
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    WHERE $dateCond $whereClause
    GROUP BY u.user_id
    ORDER BY total_bookings DESC
    LIMIT 10
");
$chartLabels = []; $chartBookings = []; $chartSpent = [];
while ($cr = $chartQuery->fetch_assoc()) {
    $chartLabels[] = $cr['short_name'];
    $chartBookings[] = (int)$cr['total_bookings'];
    $chartSpent[] = round((float)$cr['total_spent'], 2);
}

?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-lines" aria-hidden="true"></i> User Engagement Report
    </h3>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
    </a>
</div>

<?php if (!empty($chartLabels)): ?>
<div class="card mb-4">
    <div class="card-header bg-dark text-white"><i class="bi bi-bar-chart" aria-hidden="true"></i> Top 10 Users by Rental Transactions</div>
    <div class="card-body">
        <canvas id="userChart" height="120"></canvas>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/chart.min.js"></script>
<script>
    new Chart(document.getElementById('userChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Rental Transactions', data: <?= json_encode($chartBookings) ?>, backgroundColor: 'rgba(43,159,149,0.7)', borderColor: '#2B9F95', borderWidth: 1, yAxisID: 'y' },
                { label: 'Total Spent (₱)', data: <?= json_encode($chartSpent) ?>, backgroundColor: 'rgba(255,193,7,0.7)', borderColor: '#ffc107', borderWidth: 1, yAxisID: 'y1' }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Transactions' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Amount (₱)' } }
            },
            plugins: { legend: { position: 'top' } }
        }
    });
</script>
<?php endif; ?>

<div class="filter-form">
    <form method="GET" id="reportForm" class="row g-2 align-items-end" role="search" aria-label="Filter report">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Name</label>
            <input type="text"
                   name="name" id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_name) ?>"
                   placeholder="Search by name..."
                   onchange="this.form.submit();"
            >
        </div>
        <div class="col-md-2">
            <label for="filter_year" class="form-label">Year <span aria-label="required">*</span></label>
            <select name="year"
                    id="filter_year"
                    class="form-select form-select-sm"
                    required
                    onchange="updateDays(); this.form.submit();"
            >
                <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                    <option value="<?= $y ?>"
                            <?= $pickYear == $y ? 'selected' : '' ?>>
                        <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filter_month" class="form-label">Month</label>
            <select name="month"
                    id="filter_month"
                    class="form-select form-select-sm"
                    onchange="updateDays(); this.form.submit();"
            >
                <option value="">
                    All Months
                </option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>"
                            <?= $pickMonth == $m ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filter_day" class="form-label">Day</label>
            <select name="day"
                    id="filter_day"
                    class="form-select form-select-sm"
                    onchange="this.form.submit();"
            >
                <option value="">
                    All Days
                </option>
                <?php for ($d = 1; $d <= 31; $d++): ?>
                    <option value="<?= $d ?>"
                            <?= $pickDay == $d ? 'selected' : '' ?>>
                        <?= $d ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-auto">
            <?php $dlParams = http_build_query(array_merge($_GET, ['download' => 'csv'])); ?>
            <a href="?<?= $dlParams ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-download" aria-hidden="true"></i> Download Report
            </a>
        </div>
    </form>
</div>

<div class="report-header">
    <h4>
        <i class="bi bi-person-lines" aria-hidden="true"></i> User Engagement Report &ndash; <?= $pickYear ?><?= $pickMonth ? ' / ' . date('F', mktime(0, 0, 0, $pickMonth, 1)) : '' ?><?= $pickDay ? ' / ' . $pickDay : '' ?>
    </h4>
    <p class="mb-0">Active Users: <?= $summary['users'] ?> | Total Bookings: <?= $summary['bookings'] ?> | Total Revenue: <?= formatCurrency($summary['revenue']) ?></p>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> rows</p>
<div class="card report-table">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th scope="col">Commuter No.</th>
                    <th scope="col">Name</th>
                    <th scope="col">Rentals</th>
                    <th scope="col">Completed</th>
                    <th scope="col">Cancelled</th>
                    <th scope="col">Total Spent</th>
                    <th scope="col">Avg Spent</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No data for selected period.</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['commuter_number'] ?></td>
                    <td><?= $row['user_name'] ?></td>
                    <td><?= $row['total_bookings'] ?></td>
                    <td><span class="text-success"><?= $row['completed'] ?></span></td>
                    <td><span class="text-danger"><?= $row['cancelled'] ?></span></td>
                    <td><?= formatCurrency($row['total_spent']) ?></td>
                    <td><?= formatCurrency($row['avg_spent']) ?></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php renderPagination($page, $totalPages, $_GET); ?>

<script>
function updateDays() {
    const year = parseInt(document.getElementById('filter_year').value);
    const month = parseInt(document.getElementById('filter_month').value);
    const daySelect = document.getElementById('filter_day');
    const currentDay = parseInt(daySelect.value);
    const maxDays = month ? new Date(year, month, 0).getDate() : 31;
    const options = '<option value="">All Days</option>' +
        Array.from({length: maxDays}, (_, i) => {
            const d = i + 1;
            return `<option value="${d}" ${d === currentDay ? 'selected' : ''}>${d}</option>`;
        }).join('');
    daySelect.innerHTML = options;
}
document.addEventListener('DOMContentLoaded', function() {
    updateDays();
    var nameFilter = document.getElementById('filter-name');
    if (nameFilter && nameFilter.value.trim() !== '') {
        document.getElementById('reportForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

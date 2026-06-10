<?php
/**
 * File:        revenue_report.php
 * Description: Revenue Report — shows total and average rental fees collected
 *              per transit station with time-dimension filtering.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Revenue Report';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

// Revenue Report: (total and average rental fees collected) per transit station
$yr = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$mo = isset($_GET['month']) ? intval($_GET['month']) : '';
$dy = isset($_GET['day']) ? intval($_GET['day']) : '';
$f_name = $_GET['name'] ?? '';

if ($mo < 1 || $mo > 12) {
    $mo = '';
}
if ($dy < 1 || $dy > 31) {
    $dy = '';
}

$dateCond = "c.status IN ('Completed','Active','Extended')";
if ($dy && $mo) {
    $dateStr = sprintf('%s-%02d-%02d', $yr, $mo, $dy);
    $dateCond .= " AND DATE(c.start_datetime) = '$dateStr'";
} elseif ($mo) {
    $dateCond .= " AND YEAR(c.start_datetime) = $yr AND MONTH(c.start_datetime) = $mo";
} else {
    $dateCond .= " AND YEAR(c.start_datetime) = $yr";
}

/* filtering - same pattern as records/stations.php */
$conditions = [];
if (!empty($f_name)) $conditions[] = "(s.station_name LIKE '%" . sanitize($conn, $f_name) . "%' OR s.station_code LIKE '%" . sanitize($conn, $f_name) . "%')";
$whereClause = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

// CSV Download handler
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csvResult = $conn->query("
        SELECT s.station_code, s.station_name,
        COUNT(c.contract_id) as total_transactions,
        COALESCE(SUM(c.total_amount), 0) as total_revenue,
        COALESCE(AVG(c.total_amount), 0) as avg_revenue
        FROM stations s
        LEFT JOIN lockers l ON s.station_id=l.station_id
        LEFT JOIN contracts c ON l.locker_id=c.locker_id AND $dateCond
        WHERE $whereClause
        GROUP BY s.station_id
        ORDER BY total_revenue DESC
    ");
    $filename = 'Revenue_Report_' . $yr . ($mo ? '_' . str_pad($mo, 2, '0', STR_PAD_LEFT) : '') . ($dy ? '_' . str_pad($dy, 2, '0', STR_PAD_LEFT) : '') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Station Code', 'Station Name', 'Transactions', 'Total Revenue', 'Average Revenue']);
    while ($row = $csvResult->fetch_assoc()) {
        fputcsv($out, [$row['station_code'], $row['station_name'], $row['total_transactions'], $row['total_revenue'], $row['avg_revenue']]);
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';

// Base query for total count (for pagination)
$countSql = "SELECT COUNT(*) as cnt FROM (
    SELECT s.station_id
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id AND $dateCond
    WHERE $whereClause
    GROUP BY s.station_id
) sub";
$totalRows = $conn->query($countSql)->fetch_assoc()['cnt'];

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Main query with pagination
$result = $conn->query("
    SELECT s.station_code, s.station_name,
    COUNT(c.contract_id) as total_transactions,
    COALESCE(SUM(c.total_amount), 0) as total_revenue,
    COALESCE(AVG(c.total_amount), 0) as avg_revenue
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id AND $dateCond
    WHERE $whereClause
    GROUP BY s.station_id
    ORDER BY total_revenue DESC
    LIMIT $perPage OFFSET $offset
");

// Summary totals
$totals = $conn->query("
    SELECT COUNT(*) as cnt, COALESCE(SUM(c.total_amount),0) as total, COALESCE(AVG(c.total_amount),0) as avg_amt
    FROM contracts c
    JOIN lockers l ON c.locker_id=l.locker_id
    WHERE $dateCond
")->fetch_assoc();

// Chart data: top 10 stations by revenue
$chartQuery = $conn->query("
    SELECT s.station_code,
    COALESCE(SUM(c.total_amount), 0) as total_revenue,
    COALESCE(AVG(c.total_amount), 0) as avg_revenue
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id AND $dateCond
    WHERE $whereClause
    GROUP BY s.station_id
    HAVING total_revenue > 0
    ORDER BY total_revenue DESC
    LIMIT 10
");
$chartLabels = []; $chartTotal = []; $chartAvg = [];
while ($cr = $chartQuery->fetch_assoc()) {
    $chartLabels[] = $cr['station_code'];
    $chartTotal[] = round((float)$cr['total_revenue'], 2);
    $chartAvg[] = round((float)$cr['avg_revenue'], 2);
}
?>

<div class="page-header">
    <h3>
        <i class="bi bi-cash-stack" aria-hidden="true"></i> Revenue Report
    </h3>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
    </a>
</div>

<?php if (!empty($chartLabels)): ?>
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Top 10 Stations by Revenue
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="120"></canvas>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/chart.min.js"></script>
<script>
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Total Revenue (₱)', data: <?= json_encode($chartTotal) ?>, backgroundColor: 'rgba(43,159,149,0.7)', borderColor: '#2B9F95', borderWidth: 1 },
                { label: 'Avg Revenue (₱)', data: <?= json_encode($chartAvg) ?>, backgroundColor: 'rgba(255,193,7,0.7)', borderColor: '#ffc107', borderWidth: 1 }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } }, plugins: { legend: { position: 'top' } } }
    });
</script>
<?php endif; ?>

<div class="filter-form">
    <form method="GET" id="reportForm" class="row g-2 align-items-end" role="search" aria-label="Filter report">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Station Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_name) ?>"
                   placeholder="Search stations..."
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
                            <?= $yr == $y ? 'selected' : '' ?>>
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
                            <?= $mo == $m ? 'selected' : '' ?>>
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
                            <?= $dy == $d ? 'selected' : '' ?>>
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
        <i class="bi bi-cash-stack" aria-hidden="true"></i> Revenue Report &ndash; <?= $yr ?><?= $mo ? ' / ' . date('F', mktime(0, 0, 0, $mo, 1)) : '' ?><?= $dy ? ' / ' . $dy : '' ?>
    </h4>
    <p class="mb-0">Total Transactions: <?= $totals['cnt'] ?> | Total Revenue: <?= formatCurrency($totals['total']) ?> | Average: <?= formatCurrency($totals['avg_amt']) ?></p>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> rows</p>
<div class="card report-table">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th scope="col">Station Code</th>
                    <th scope="col">Station Name</th>
                    <th scope="col">Transactions</th>
                    <th scope="col">Total Revenue</th>
                    <th scope="col">Average Revenue</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No data for selected period.</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['station_code'] ?></td>
                    <td><?= $row['station_name'] ?></td>
                    <td><?= $row['total_transactions'] ?></td>
                    <td><?= formatCurrency($row['total_revenue']) ?></td>
                    <td><?= formatCurrency($row['avg_revenue']) ?></td>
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

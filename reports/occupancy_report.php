<?php
/**
 * File:        occupancy_report.php
 * Description: Locker Utilization Report — shows completed rentals and total
 *              hours occupied per locker category with time-dimension filtering.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Locker Utilization Report';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

// Locker Utilization: completed rentals and total hours occupied per locker category
$selYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$selMonth = isset($_GET['month']) ? intval($_GET['month']) : '';
$selDay = isset($_GET['day']) ? intval($_GET['day']) : '';
$f_name = $_GET['name'] ?? '';

if ($selMonth < 1 || $selMonth > 12) {
    $selMonth = '';
}
if ($selDay < 1 || $selDay > 31) {
    $selDay = '';
}

$dateFilter = "1=1";
if (!empty($selDay) && !empty($selMonth)) {
    $targetDate = sprintf('%s-%02d-%02d', $selYear, $selMonth, $selDay);
    $dateFilter .= " AND DATE(c.start_datetime) = '$targetDate'";
} elseif (!empty($selMonth)) {
    $dateFilter .= " AND YEAR(c.start_datetime) = $selYear AND MONTH(c.start_datetime) = $selMonth";
} else {
    $dateFilter .= " AND YEAR(c.start_datetime) = $selYear";
}

/* filtering - same pattern as records/stations.php */
$conditions = [];
if (!empty($f_name)) $conditions[] = "(lc.category_code LIKE '%" . sanitize($conn, $f_name) . "%' OR lc.size_name LIKE '%" . sanitize($conn, $f_name) . "%')";
$catWhere = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

// CSV Download handler
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csvResult = $conn->query("
        SELECT lc.category_code, lc.size_name,
        COUNT(c.contract_id) as completed_rentals,
        COALESCE(SUM(TIMESTAMPDIFF(HOUR, c.start_datetime, c.end_datetime)), 0) as total_hours_occupied
        FROM locker_categories lc
        LEFT JOIN lockers l ON lc.category_id=l.category_id
        LEFT JOIN contracts c ON l.locker_id=c.locker_id
            AND c.status = 'Completed' AND $dateFilter
        WHERE $catWhere
        GROUP BY lc.category_id
        ORDER BY completed_rentals DESC
    ");
    $filename = 'Locker_Utilization_Report_' . $selYear . ($selMonth ? '_' . str_pad($selMonth, 2, '0', STR_PAD_LEFT) : '') . ($selDay ? '_' . str_pad($selDay, 2, '0', STR_PAD_LEFT) : '') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Category Code', 'Size Name', 'Completed Rentals', 'Total Hours Occupied']);
    while ($row = $csvResult->fetch_assoc()) {
        fputcsv($out, [$row['category_code'], $row['size_name'], $row['completed_rentals'], $row['total_hours_occupied']]);
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';

// Count for pagination
$countSql = "SELECT COUNT(*) as cnt FROM (
    SELECT lc.category_id
    FROM locker_categories lc
    LEFT JOIN lockers l ON lc.category_id=l.category_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id
        AND c.status = 'Completed' AND $dateFilter
    WHERE $catWhere
    GROUP BY lc.category_id
) sub";
$totalRows = $conn->query($countSql)->fetch_assoc()['cnt'];

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("
    SELECT lc.category_code, lc.size_name,
    COUNT(c.contract_id) as completed_rentals,
    COALESCE(SUM(TIMESTAMPDIFF(HOUR, c.start_datetime, c.end_datetime)), 0) as total_hours_occupied
    FROM locker_categories lc
    LEFT JOIN lockers l ON lc.category_id=l.category_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id
        AND c.status = 'Completed' AND $dateFilter
    WHERE $catWhere
    GROUP BY lc.category_id
    ORDER BY completed_rentals DESC
    LIMIT $perPage OFFSET $offset");

$totals = $conn->query("SELECT COUNT(*) as rentals, COALESCE(SUM(TIMESTAMPDIFF(HOUR, c.start_datetime, c.end_datetime)),0) as hours FROM contracts c WHERE c.status = 'Completed' AND $dateFilter")->fetch_assoc();

// Chart data: top 10 categories by completed rentals
$chartQuery = $conn->query("
    SELECT lc.size_name,
    COUNT(c.contract_id) as completed_rentals,
    COALESCE(SUM(TIMESTAMPDIFF(HOUR, c.start_datetime, c.end_datetime)), 0) as total_hours_occupied
    FROM locker_categories lc
    LEFT JOIN lockers l ON lc.category_id=l.category_id
    LEFT JOIN contracts c ON l.locker_id=c.locker_id
        AND c.status = 'Completed' AND $dateFilter
    WHERE $catWhere
    GROUP BY lc.category_id
    HAVING completed_rentals > 0
    ORDER BY completed_rentals DESC
    LIMIT 10
");
$chartLabels = []; $chartRentals = []; $chartHours = [];
while ($cr = $chartQuery->fetch_assoc()) {
    $chartLabels[] = $cr['size_name'];
    $chartRentals[] = (int)$cr['completed_rentals'];
    $chartHours[] = (int)$cr['total_hours_occupied'];
}

?>

<div class="page-header">
    <h3>
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Locker Utilization Report
    </h3>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
    </a>
</div>

<?php if (!empty($chartLabels)): ?>
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Locker Utilization by Category
    </div>
    <div class="card-body">
        <canvas id="occupancyChart" height="120"></canvas>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/chart.min.js"></script>
<script>
    new Chart(document.getElementById('occupancyChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Completed Rentals', data: <?= json_encode($chartRentals) ?>, backgroundColor: 'rgba(43,159,149,0.7)', borderColor: '#2B9F95', borderWidth: 1, yAxisID: 'y' },
                { label: 'Total Hours Occupied', data: <?= json_encode($chartHours) ?>, backgroundColor: 'rgba(255,193,7,0.7)', borderColor: '#ffc107', borderWidth: 1, yAxisID: 'y1' }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Rentals' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Hours' } }
            },
            plugins: { legend: { position: 'top' } }
        }
    });
</script>
<?php endif; ?>

<div class="filter-form">
    <form method="GET" id="reportForm" class="row g-2 align-items-end" role="search" aria-label="Filter report">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Category Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
                   class="form-control form-control-sm"
                   value="<?= htmlspecialchars($f_name) ?>"
                   placeholder="Search categories..."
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
                            <?= $selYear == $y ? 'selected' : '' ?>>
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
                            <?= $selMonth == $m ? 'selected' : '' ?>>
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
                            <?= $selDay == $d ? 'selected' : '' ?>>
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
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Locker Utilization &ndash; <?= $selYear ?><?= $selMonth ? ' / ' . date('F', mktime(0, 0, 0, $selMonth, 1)) : '' ?><?= $selDay ? ' / ' . $selDay : '' ?>
    </h4>
    <p class="mb-0">Total Completed Rentals: <?= $totals['rentals'] ?> | Total Hours Occupied: <?= number_format($totals['hours']) ?></p>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> rows</p>
<div class="card report-table">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th scope="col">Category Code</th>
                    <th scope="col">Size Name</th>
                    <th scope="col">Completed Rentals</th>
                    <th scope="col">Total Hours Occupied</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">No data for selected period.</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['category_code'] ?></td>
                    <td><?= $row['size_name'] ?></td>
                    <td><?= $row['completed_rentals'] ?></td>
                    <td><?= number_format($row['total_hours_occupied']) ?></td>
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

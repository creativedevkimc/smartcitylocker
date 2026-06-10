<?php
/**
 * File:        maintenance_report.php
 * Description: Maintenance Incident Report — shows broken locker reports and
 *              average resolution time per station with time-dimension filtering.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Maintenance Incident Report';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

// Maintenance Incident Report: (number of broken locker reports and average resolution time) per station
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

$dateCond = "1=1";
if ($selDay && $selMonth) {
    $dt = sprintf('%s-%02d-%02d', $selYear, $selMonth, $selDay);
    $dateCond .= " AND DATE(mt.reported_datetime) = '$dt'";
} elseif ($selMonth) {
    $dateCond .= " AND YEAR(mt.reported_datetime) = $selYear AND MONTH(mt.reported_datetime) = $selMonth";
} else {
    $dateCond .= " AND YEAR(mt.reported_datetime) = $selYear";
}

/* filtering - same pattern as records/stations.php */
$conditions = [];
if (!empty($f_name)) $conditions[] = "(s.station_name LIKE '%" . sanitize($conn, $f_name) . "%' OR s.station_code LIKE '%" . sanitize($conn, $f_name) . "%')";
$whereClause = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

// CSV Download handler
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csvResult = $conn->query("
        SELECT s.station_code, s.station_name,
        COUNT(mt.ticket_id) as broken_locker_reports,
        AVG(CASE WHEN mt.resolved_datetime IS NOT NULL THEN TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime) END) as avg_resolution_hours
        FROM stations s
        LEFT JOIN lockers l ON s.station_id=l.station_id
        LEFT JOIN maintenance_tickets mt ON l.locker_id=mt.locker_id AND $dateCond
        WHERE $whereClause
        GROUP BY s.station_id
        ORDER BY broken_locker_reports DESC
    ");
    $filename = 'Maintenance_Report_' . $selYear . ($selMonth ? '_' . str_pad($selMonth, 2, '0', STR_PAD_LEFT) : '') . ($selDay ? '_' . str_pad($selDay, 2, '0', STR_PAD_LEFT) : '') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Station Code', 'Station Name', 'Broken Locker Reports', 'Avg Resolution Time (hrs)']);
    while ($row = $csvResult->fetch_assoc()) {
        fputcsv($out, [$row['station_code'], $row['station_name'], $row['broken_locker_reports'], $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A']);
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';

// Count for pagination
$countSql = "SELECT COUNT(*) as cnt FROM (
    SELECT s.station_id
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN maintenance_tickets mt ON l.locker_id=mt.locker_id AND $dateCond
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
    COUNT(mt.ticket_id) as broken_locker_reports,
    AVG(CASE WHEN mt.resolved_datetime IS NOT NULL THEN TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime) END) as avg_resolution_hours
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN maintenance_tickets mt ON l.locker_id=mt.locker_id AND $dateCond
    WHERE $whereClause
    GROUP BY s.station_id
    ORDER BY broken_locker_reports DESC
    LIMIT $perPage OFFSET $offset
");

// Summary totals
$totals = $conn->query("
    SELECT COUNT(*) as total_reports,
    AVG(CASE WHEN mt.resolved_datetime IS NOT NULL THEN TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime) END) as overall_avg_hours
    FROM maintenance_tickets mt
    JOIN lockers l ON mt.locker_id=l.locker_id
    WHERE $dateCond
")->fetch_assoc();

// Chart data: top 10 stations by broken locker reports
$chartQuery = $conn->query("
    SELECT s.station_code,
    COUNT(mt.ticket_id) as broken_locker_reports,
    AVG(CASE WHEN mt.resolved_datetime IS NOT NULL THEN TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime) END) as avg_resolution_hours
    FROM stations s
    LEFT JOIN lockers l ON s.station_id=l.station_id
    LEFT JOIN maintenance_tickets mt ON l.locker_id=mt.locker_id AND $dateCond
    WHERE $whereClause
    GROUP BY s.station_id
    HAVING broken_locker_reports > 0
    ORDER BY broken_locker_reports DESC
    LIMIT 10
");
$chartLabels = []; $chartReports = []; $chartAvgHrs = [];
while ($cr = $chartQuery->fetch_assoc()) {
    $chartLabels[] = $cr['station_code'];
    $chartReports[] = (int)$cr['broken_locker_reports'];
    $chartAvgHrs[] = $cr['avg_resolution_hours'] ? round((float)$cr['avg_resolution_hours'], 1) : 0;
}

?>

<div class="page-header">
    <h3>
        <i class="bi bi-tools" aria-hidden="true"></i> Maintenance Incident Report
    </h3>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
    </a>
</div>

<?php if (!empty($chartLabels)): ?>
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Top 10 Stations by Broken Locker Reports
    </div>
    <div class="card-body">
        <canvas id="maintenanceChart" height="120"></canvas>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/chart.min.js"></script>
<script>
    new Chart(document.getElementById('maintenanceChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Broken Locker Reports', data: <?= json_encode($chartReports) ?>, backgroundColor: 'rgba(220,53,69,0.7)', borderColor: '#dc3545', borderWidth: 1 },
                { label: 'Avg Resolution Time (hrs)', data: <?= json_encode($chartAvgHrs) ?>, backgroundColor: 'rgba(255,193,7,0.7)', borderColor: '#ffc107', borderWidth: 1 }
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
                   value="<?= htmlspecialchars($f_name) ?>" placeholder="Search stations..." onchange="this.form.submit();"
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
                    onchange="updateDays(); this.form.submit();">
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
            <select name="day" id="filter_day" class="form-select form-select-sm" onchange="this.form.submit();">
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
        <i class="bi bi-tools" aria-hidden="true"></i> Maintenance Incident Report &ndash; <?= $selYear ?><?= $selMonth ? ' / ' . date('F', mktime(0, 0, 0, $selMonth, 1)) : '' ?><?= $selDay ? ' / ' . $selDay : '' ?>
    </h4>
    <p class="mb-0">Total Broken Locker Reports: <?= $totals['total_reports'] ?> | Overall Avg Resolution Time: <?= $totals['overall_avg_hours'] ? round($totals['overall_avg_hours'],1).' hrs' : 'N/A' ?></p>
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
                    <th scope="col">Broken Locker Reports</th>
                    <th scope="col">Avg Resolution Time (hrs)</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">No data for selected period.</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['station_code'] ?></td>
                    <td><?= $row['station_name'] ?></td>
                    <td><?= $row['broken_locker_reports'] ?></td>
                    <td><?= $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A' ?></td>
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

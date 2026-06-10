<?php
/**
 * File:        staff_performance_report.php
 * Description: Staff Performance Report — shows tickets resolved and average
 *              resolution hours per maintenance staff with time-dimension filtering.
 * Author:      Salim — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Staff Performance Report';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

// Staff Performance: number of maintenance tickets resolved per staff member
$rptYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$rptMonth = isset($_GET['month']) ? intval($_GET['month']) : '';
$rptDay = isset($_GET['day']) ? intval($_GET['day']) : '';
$f_name = $_GET['name'] ?? '';

if ($rptMonth < 1 || $rptMonth > 12) {
    $rptMonth = '';
}
if ($rptDay < 1 || $rptDay > 31) {
    $rptDay = '';
}

$dateFilter = "1=1";
if (!empty($rptDay) && !empty($rptMonth)) {
    $targetDate = sprintf('%s-%02d-%02d', $rptYear, $rptMonth, $rptDay);
    $dateFilter .= " AND DATE(mt.resolved_datetime) = '$targetDate'";
} elseif (!empty($rptMonth)) {
    $dateFilter .= " AND YEAR(mt.resolved_datetime) = $rptYear AND MONTH(mt.resolved_datetime) = $rptMonth";
} else {
    $dateFilter .= " AND YEAR(mt.resolved_datetime) = $rptYear";
}

/* filtering - same pattern as records/stations.php */
$conditions = [];
if (!empty($f_name)) $conditions[] = "(ms.last_name LIKE '%" . sanitize($conn, $f_name) . "%' OR ms.first_name LIKE '%" . sanitize($conn, $f_name) . "%' OR ms.staff_number LIKE '%" . sanitize($conn, $f_name) . "%')";
$staffWhere = count($conditions) > 0 ? implode(' AND ', $conditions) : '1=1';

// CSV Download handler
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csvResult = $conn->query("
        SELECT ms.staff_number, CONCAT(ms.last_name, ', ', ms.first_name) as staff_name,
        ms.shift_schedule,
        COUNT(mt.ticket_id) as tickets_resolved,
        AVG(TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime)) as avg_resolution_hours
        FROM maintenance_staff ms
        LEFT JOIN maintenance_tickets mt ON ms.staff_id=mt.staff_id
            AND mt.status = 'Resolved' AND $dateFilter
        WHERE $staffWhere
        GROUP BY ms.staff_id
        ORDER BY tickets_resolved DESC
    ");
    $filename = 'Staff_Performance_Report_' . $rptYear . ($rptMonth ? '_' . str_pad($rptMonth, 2, '0', STR_PAD_LEFT) : '') . ($rptDay ? '_' . str_pad($rptDay, 2, '0', STR_PAD_LEFT) : '') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Staff No.', 'Name', 'Shift Schedule', 'Tickets Resolved', 'Avg Resolution (hrs)']);
    while ($row = $csvResult->fetch_assoc()) {
        fputcsv($out, [$row['staff_number'], $row['staff_name'], $row['shift_schedule'], $row['tickets_resolved'], $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A']);
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';

// Count for pagination
$countSql = "SELECT COUNT(*) as cnt FROM (
    SELECT ms.staff_id
    FROM maintenance_staff ms
    LEFT JOIN maintenance_tickets mt ON ms.staff_id=mt.staff_id
        AND mt.status = 'Resolved' AND $dateFilter
    WHERE $staffWhere
    GROUP BY ms.staff_id
) sub";
$totalRows = $conn->query($countSql)->fetch_assoc()['cnt'];

$perPage = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$totalPages = max(1, ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$result = $conn->query("
    SELECT ms.staff_number, CONCAT(ms.last_name, ', ', ms.first_name) as staff_name,
    ms.shift_schedule,
    COUNT(mt.ticket_id) as tickets_resolved,
    AVG(TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime)) as avg_resolution_hours
    FROM maintenance_staff ms
    LEFT JOIN maintenance_tickets mt ON ms.staff_id=mt.staff_id
        AND mt.status = 'Resolved' AND $dateFilter
    WHERE $staffWhere
    GROUP BY ms.staff_id
    ORDER BY tickets_resolved DESC
    LIMIT $perPage OFFSET $offset");

$totalResolved = $conn->query("SELECT COUNT(*) as cnt FROM maintenance_tickets mt WHERE mt.status = 'Resolved' AND $dateFilter")->fetch_assoc()['cnt'];

// Chart data: top 10 staff by tickets resolved
$chartQuery = $conn->query("
    SELECT CONCAT(ms.last_name, ', ', LEFT(ms.first_name,1), '.') as short_name,
    COUNT(mt.ticket_id) as tickets_resolved
    FROM maintenance_staff ms
    LEFT JOIN maintenance_tickets mt ON ms.staff_id=mt.staff_id
        AND mt.status = 'Resolved' AND $dateFilter
    WHERE $staffWhere
    GROUP BY ms.staff_id
    HAVING tickets_resolved > 0
    ORDER BY tickets_resolved DESC
    LIMIT 10
");
$chartLabels = []; $chartResolved = [];
while ($cr = $chartQuery->fetch_assoc()) {
    $chartLabels[] = $cr['short_name'];
    $chartResolved[] = (int)$cr['tickets_resolved'];
}

?>

<div class="page-header">
    <h3>
        <i class="bi bi-person-gear" aria-hidden="true"></i> Staff Performance Report
    </h3>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard
    </a>
</div>

<?php if (!empty($chartLabels)): ?>
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        <i class="bi bi-bar-chart" aria-hidden="true"></i> Top 10 Staff by Tickets Resolved
    </div>
    <div class="card-body">
        <canvas id="staffChart" height="120"></canvas>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/chart.min.js"></script>
<script>
    new Chart(document.getElementById('staffChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Tickets Resolved', data: <?= json_encode($chartResolved) ?>, backgroundColor: 'rgba(82,13,194,0.7)', borderColor: '#520dc2', borderWidth: 1 }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }, plugins: { legend: { position: 'top' } } }
    });
</script>
<?php endif; ?>

<div class="filter-form">
    <form method="GET" id="reportForm" class="row g-2 align-items-end" role="search" aria-label="Filter report">
        <div class="col-md-3">
            <label for="filter-name" class="form-label">Name</label>
            <input type="text"
                   name="name"
                   id="filter-name"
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
                    required onchange="updateDays(); this.form.submit();"
            >
                <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                    <option value="<?= $y ?>"
                            <?= $rptYear == $y ? 'selected' : '' ?>>
                        <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filter_month" class="form-label">Month</label>
            <select name="month" id="filter_month" class="form-select form-select-sm" onchange="updateDays(); this.form.submit();">
                <option value="">
                    All Months
                </option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>"
                            <?= $rptMonth == $m ? 'selected' : '' ?>>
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
                            <?= $rptDay == $d ? 'selected' : '' ?>>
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
        <i class="bi bi-person-gear" aria-hidden="true"></i> Staff Performance &ndash; <?= $rptYear ?><?= $rptMonth ? ' / ' . date('F', mktime(0, 0, 0, $rptMonth, 1)) : '' ?><?= $rptDay ? ' / ' . $rptDay : '' ?>
    </h4>
    <p class="mb-0">Total Tickets Resolved: <?= $totalResolved ?></p>
</div>

<p class="text-muted mb-2">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> rows</p>
<div class="card report-table">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th scope="col">Staff No.</th>
                    <th scope="col">Name</th>
                    <th scope="col">Shift Schedule</th>
                    <th scope="col">Tickets Resolved</th>
                    <th scope="col">Avg Resolution (hrs)</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No data for selected period.</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['staff_number'] ?></td>
                    <td><?= $row['staff_name'] ?></td>
                    <td><?= $row['shift_schedule'] ?></td>
                    <td><?= $row['tickets_resolved'] ?></td>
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

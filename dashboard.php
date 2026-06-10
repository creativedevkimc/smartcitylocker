<?php
/**
 * File:        dashboard.php
 * Description: Admin dashboard — displays records overview, locker status
 *              breakdown, rentals & revenue stats, recent rentals table,
 *              and quick-action links.
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
requireLogin();

// ── Records Overview ──
$userCount    = $conn->query("SELECT COUNT(*) as n FROM users")->fetch_assoc()['n'];
$stationCount = $conn->query("SELECT COUNT(*) as n FROM stations")->fetch_assoc()['n'];
$lockerCount  = $conn->query("SELECT COUNT(*) as n FROM lockers")->fetch_assoc()['n'];
$staffCount   = $conn->query("SELECT COUNT(*) as n FROM maintenance_staff")->fetch_assoc()['n'];

// ── Locker Status Breakdown ──
$freeLockers = $conn->query("SELECT COUNT(*) as n FROM lockers WHERE status='Available'")->fetch_assoc()['n'];
$busyLockers = $conn->query("SELECT COUNT(*) as n FROM lockers WHERE status='Occupied'")->fetch_assoc()['n'];
$oosLockers  = $conn->query("SELECT COUNT(*) as n FROM lockers WHERE status='Out of Service'")->fetch_assoc()['n'];

// ── Rentals & Revenue ──
$activeContracts = $conn->query("SELECT COUNT(*) as n FROM contracts WHERE status IN ('Active','Extended') AND end_datetime >= NOW()")->fetch_assoc()['n'];
$overdueContracts = $conn->query("SELECT COUNT(*) as n FROM contracts WHERE status IN ('Active','Extended') AND end_datetime < NOW()")->fetch_assoc()['n'];
$completedContracts = $conn->query("SELECT COUNT(*) as n FROM contracts WHERE status='Completed'")->fetch_assoc()['n'];
$totalRev = $conn->query("SELECT COALESCE(SUM(c.total_amount),0) + COALESCE((SELECT SUM(r.penalty_amount) FROM returns r JOIN contracts c2 ON r.contract_id=c2.contract_id WHERE c2.status='Completed'),0) as n FROM contracts c WHERE c.status='Completed'")->fetch_assoc()['n'];
$openTickets = $conn->query("SELECT COUNT(*) as n FROM maintenance_tickets WHERE status IN ('Open','In Progress')")->fetch_assoc()['n'];
?>

<div class="page-header">
    <h3>
        <i class="bi bi-speedometer2" aria-hidden="true"></i> Dashboard
    </h3>
</div>

<!-- Row 1: Records Overview -->
<h6 class="text-muted text-uppercase mb-2"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Records Overview</h6>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card-info">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-info" aria-hidden="true"><i class="bi bi-people"></i></div>
                <h2><?= $userCount ?></h2>
                <p>Registered Users</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card-indigo">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-indigo" aria-hidden="true"><i class="bi bi-building-lock"></i></div>
                <h2><?= $stationCount ?></h2>
                <p>Stations</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card-warning">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-warning" aria-hidden="true"><i class="bi bi-lock"></i></div>
                <h2><?= $lockerCount ?></h2>
                <p>Total Lockers</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-primary" aria-hidden="true"><i class="bi bi-person-gear"></i></div>
                <h2><?= $staffCount ?></h2>
                <p>Maintenance Staff</p>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Locker Status Breakdown -->
<h6 class="text-muted text-uppercase mb-2"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Locker Status</h6>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4">
        <div class="card border-0 stat-card-success-soft">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-success" aria-hidden="true"><i class="bi bi-unlock"></i></div>
                <h2 class="stat-h2-success"><?= $freeLockers ?></h2>
                <p>Available</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="card border-0 stat-card-warning-soft">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-warning" aria-hidden="true"><i class="bi bi-lock"></i></div>
                <h2 class="stat-h2-warning"><?= $busyLockers ?></h2>
                <p>Occupied</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="card border-0 stat-card-danger-soft">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-danger" aria-hidden="true"><i class="bi bi-tools"></i></div>
                <h2 class="stat-h2-danger"><?= $oosLockers ?></h2>
                <p>Out of Service</p>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Rentals & Maintenance -->
<h6 class="text-muted text-uppercase mb-2"><i class="bi bi-activity" aria-hidden="true"></i> Rentals &amp; Maintenance</h6>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg">
        <div class="card">
            <div class="card-body dashboard-stat stat-card-gray-soft">
                <div class="stat-icon stat-icon-gray" aria-hidden="true"><i class="bi bi-check2-circle"></i></div>
                <h2 class="stat-h2-gray"><?= $completedContracts ?></h2>
                <p>Completed Rentals</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card border-0 stat-card-info-soft">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-info" aria-hidden="true"><i class="bi bi-cash-stack"></i></div>
                <h2 class="stat-h2-info"><?= formatCurrency($totalRev) ?></h2>
                <p>Total Revenue</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card border-0 stat-card-danger-soft">
            <div class="card-body dashboard-stat">
                <div class="stat-icon stat-icon-danger" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
                <h2 class="stat-h2-danger"><?= $openTickets ?></h2>
                <p>Open Tickets</p>
            </div>
        </div>
    </div>
</div>

<!-- Recent Rentals & Quick Actions -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Recent Rentals
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-hover table-sm mb-0" aria-label="Recent rental transactions">
                    <thead>
                        <tr>
                            <th scope="col">Contract No.</th>
                            <th scope="col">User</th>
                            <th scope="col">Status</th>
                            <th scope="col">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $recent = $conn->query("SELECT c.contract_number, CONCAT(u.first_name,' ',u.last_name) as user_name, c.total_amount,
                        CASE WHEN c.status IN ('Active','Extended') AND c.end_datetime < NOW() THEN 'Overdue' ELSE c.status END as display_status
                        FROM contracts c JOIN users u ON c.user_id=u.user_id ORDER BY c.created_at DESC LIMIT 10");
                    while ($row = $recent->fetch_assoc()):
                    ?>
                    <tr>
                        <td><strong><?= $row['contract_number'] ?></strong></td>
                        <td><?= $row['user_name'] ?></td>
                        <td><?= getStatusBadge($row['display_status']) ?></td>
                        <td><?= formatCurrency($row['total_amount']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-lightning" aria-hidden="true"></i> Quick Actions
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>/transactions/book_locker.php" class="btn btn-outline-info">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i> Book a Locker
                    </a>
                    <a href="<?= BASE_URL ?>/transactions/return_locker.php" class="btn btn-outline-warning">
                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i> Checkout / Return
                    </a>
                    <a href="<?= BASE_URL ?>/transactions/create_ticket.php" class="btn btn-outline-danger">
                        <i class="bi bi-wrench" aria-hidden="true"></i> Create Ticket
                    </a>
                    <a href="<?= BASE_URL ?>/reports/revenue_report.php" class="btn btn-outline-success">
                        <i class="bi bi-bar-chart" aria-hidden="true"></i> View Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

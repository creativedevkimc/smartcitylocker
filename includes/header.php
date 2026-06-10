<?php
/**
 * File:        header.php
 * Description: Shared page header — HTML head, responsive navbar with Records,
 *              Transactions, and Reports dropdowns, and flash-message display.
 * Author:      Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
if (!isset($pageTitle)) $pageTitle = 'Smart Locker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Smart City Transit Locker Network - Administration Panel">
    <title><?= $pageTitle ?> - Smart City Transit Locker Network</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/img/favicon.svg">
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/style.css" rel="stylesheet">
</head>
<body>
<!-- Skip to main content (WCAG 2.4.1) -->
<a href="#main-content" class="skip-link">Skip to main content</a>

<?php if (isLoggedIn()): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark" role="navigation" aria-label="Main navigation">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= BASE_URL ?>/dashboard.php">
            <i class="bi bi-lock" aria-hidden="true"></i> Smart Locker
        </a>
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
                aria-controls="navbarNav"
                aria-expanded="false"
                aria-label="Toggle navigation menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-clipboard-check" aria-hidden="true"></i> Records
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/stations.php">
                                <i class="bi bi-building-lock me-2" aria-hidden="true"></i>Stations
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/users.php">
                                <i class="bi bi-people me-2" aria-hidden="true"></i>Users
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/locker_sizes.php">
                                <i class="bi bi-grid me-2" aria-hidden="true"></i>Locker Categories
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/staff.php">
                                <i class="bi bi-person-gear me-2" aria-hidden="true"></i>Maintenance Staff
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/lockers.php">
                                <i class="bi bi-lock me-2" aria-hidden="true"></i>Locker Units
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/records/contracts.php">
                                <i class="bi bi-file-earmark-text me-2" aria-hidden="true"></i>Contracts
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i> Transactions
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/book_locker.php">
                                <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Book Locker
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/return_locker.php">
                                <i class="bi bi-arrow-return-left me-2" aria-hidden="true"></i>Checkout / Return Locker
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/extend_rental.php">
                                <i class="bi bi-clock-history me-2" aria-hidden="true"></i>Extend Locker Rental
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/cancel_booking.php">
                                <i class="bi bi-x-circle me-2" aria-hidden="true"></i>Cancel Booking
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/create_ticket.php">
                                <i class="bi bi-wrench me-2" aria-hidden="true"></i>Create Maintenance Ticket
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/transactions/resolve_ticket.php">
                                <i class="bi bi-check-circle me-2" aria-hidden="true"></i>Resolve Maintenance
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bar-chart" aria-hidden="true"></i> Reports
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/reports/revenue_report.php">
                                <i class="bi bi-cash-stack me-2" aria-hidden="true"></i>Revenue Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/reports/user_activity_report.php">
                                <i class="bi bi-activity me-2" aria-hidden="true"></i>User Engagement Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/reports/staff_performance_report.php">
                                <i class="bi bi-person-check me-2" aria-hidden="true"></i>Staff Performance Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/reports/occupancy_report.php">
                                <i class="bi bi-pie-chart me-2" aria-hidden="true"></i>Locker Utilization Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/reports/maintenance_report.php">
                                <i class="bi bi-tools me-2" aria-hidden="true"></i>Maintenance Incident Report
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link" aria-label="Logged in as <?= $_SESSION['full_name'] ?? 'Admin' ?>">
                        <i class="bi bi-person-circle" aria-hidden="true"></i> <?= $_SESSION['full_name'] ?? 'Admin' ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/logout.php" aria-label="Logout">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
<main id="main-content" class="container-fluid mt-3" role="main">
<?php
$flash = getFlashMessage();
if ($flash):
?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert" id="flashAlert">
    <i class="bi bi-<?= $flash['type']==='success' ? 'check-circle' : ($flash['type']==='danger' ? 'exclamation-triangle' : 'info-circle') ?>" aria-hidden="true"></i>
    <?= $flash['message'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close alert"></button>
</div>
<script>
setTimeout(function(){
    var el = document.getElementById('flashAlert');
    if(el){ el.classList.remove('show'); setTimeout(function(){ el.remove(); }, 300); }
}, 5000);
</script>
<?php endif; ?>

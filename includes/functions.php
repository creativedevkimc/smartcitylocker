<?php
/**
 * File:        functions.php
 * Description: Shared utility functions used across the application — input
 *              sanitization, redirect, flash messages, auto-numbering,
 *              date/currency formatting, status badges, and pagination.
 * Author:      Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

// utility functions used across the whole app

// clean user input before using it in queries
function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

function redirect($url) {
    header("Location: $url");
    exit();
}

// flash messages - store in session, show once then clear
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (!isset($_SESSION['flash'])) return null;
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $msg;
}

// auto-generate sequential numbers like USR00001, CTR00002 etc
function generateNumber($prefix, $conn, $table, $column) {
    $r = $conn->query("SELECT MAX(CAST(SUBSTRING($column, LENGTH('$prefix') + 1) AS UNSIGNED)) as mx FROM $table");
    $maxNum = $r->fetch_assoc()['mx'] ?? 0;
    return $prefix . str_pad($maxNum + 1, 5, '0', STR_PAD_LEFT);
}

function formatDateTime($dt) {
    if (empty($dt)) return 'N/A';
    return date('M d, Y h:i A', strtotime($dt));
}

function formatCurrency($amt) {
    return '₱' . number_format($amt, 2);
}

function getCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

// returns a bootstrap badge with the right color for each status
function getStatusBadge($status) {
    $map = [
        'Active' => 'soft-green', 'Inactive' => 'soft-gray', 'Suspended' => 'soft-red',
        'Available' => 'soft-green', 'Occupied' => 'soft-yellow',
        'Out of Service' => 'soft-red', 'Under Maintenance' => 'soft-orange',
        'Completed' => 'soft-gray', 'Cancelled' => 'soft-red',
        'Overdue' => 'soft-pink', 'Extended' => 'soft-indigo',
        'On Leave' => 'soft-yellow',
        'Open' => 'soft-red', 'In Progress' => 'soft-cyan', 'Resolved' => 'soft-green',
        'Low' => 'soft-gray', 'Medium' => 'soft-yellow', 'High' => 'soft-orange', 'Urgent' => 'soft-red'
    ];
    $cls = $map[$status] ?? 'soft-gray';
    return "<span class='badge badge-$cls'>$status</span>";
}

/**
 * Render Bootstrap pagination nav.
 * @param int    $currentPage  Current page number (1-based)
 * @param int    $totalPages   Total number of pages
 * @param array  $queryParams  Existing GET parameters to preserve in links
 */
function renderPagination($currentPage, $totalPages, $queryParams = []) {
    if ($totalPages <= 1) return;

    // remove 'page' from params so we can set it ourselves
    unset($queryParams['page']);
    $qs = http_build_query($queryParams);
    $prefix = '?' . ($qs ? $qs . '&' : '');

    echo '<nav aria-label="Page navigation" class="mt-3">';
    echo '<ul class="pagination justify-content-center mb-0">';

    // Previous
    $prevDisabled = $currentPage <= 1 ? ' disabled' : '';
    $prevPage = max(1, $currentPage - 1);
    echo "<li class='page-item{$prevDisabled}'>";
    echo "<a class='page-link' href='{$prefix}page={$prevPage}'>&laquo; Previous</a>";
    echo "</li>";

    // Page numbers — show max 7 pages with ellipsis
    $startPage = max(1, $currentPage - 3);
    $endPage = min($totalPages, $currentPage + 3);

    if ($startPage > 1) {
        echo "<li class='page-item'><a class='page-link' href='{$prefix}page=1'>1</a></li>";
        if ($startPage > 2) {
            echo "<li class='page-item disabled'><span class='page-link'>&hellip;</span></li>";
        }
    }

    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = $i == $currentPage ? ' active' : '';
        echo "<li class='page-item{$active}'>";
        echo "<a class='page-link' href='{$prefix}page={$i}'>{$i}</a>";
        echo "</li>";
    }

    if ($endPage < $totalPages) {
        if ($endPage < $totalPages - 1) {
            echo "<li class='page-item disabled'><span class='page-link'>&hellip;</span></li>";
        }
        echo "<li class='page-item'><a class='page-link' href='{$prefix}page={$totalPages}'>{$totalPages}</a></li>";
    }

    // Next
    $nextDisabled = $currentPage >= $totalPages ? ' disabled' : '';
    $nextPage = min($totalPages, $currentPage + 1);
    echo "<li class='page-item{$nextDisabled}'>";
    echo "<a class='page-link' href='{$prefix}page={$nextPage}'>Next &raquo;</a>";
    echo "</li>";

    echo '</ul>';
    echo '</nav>';
}
?>

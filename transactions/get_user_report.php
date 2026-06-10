<?php
/**
 * File:        get_user_report.php
 * Description: AJAX endpoint — returns pending user reports for a given locker
 *              as JSON (used by Create Ticket to pre-fill issue details).
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
requireLogin();
header('Content-Type: application/json');

$user_id = intval($_GET['user_id'] ?? 0);
if ($user_id == 0) {
    echo json_encode([]);
    exit;
}

// Check if user_reports table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'user_reports'");
if ($tableCheck->num_rows === 0) {
    echo json_encode([]);
    exit;
}

$result = $conn->query("
    SELECT ur.report_id, ur.locker_id, ur.issue_type, ur.description,
           l.locker_code, s.station_name, lc.size_name,
           c.contract_number
    FROM user_reports ur
    JOIN lockers l ON ur.locker_id = l.locker_id
    JOIN stations s ON l.station_id = s.station_id
    JOIN locker_categories lc ON l.category_id = lc.category_id
    LEFT JOIN contracts c ON c.user_id = ur.user_id AND c.locker_id = ur.locker_id AND c.status IN ('Active','Extended')
    WHERE ur.user_id = $user_id AND ur.status = 'Pending'
    ORDER BY ur.created_at DESC
");

if (!$result) {
    echo json_encode([]);
    exit;
}

$reports = [];
while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}
echo json_encode($reports);
?>

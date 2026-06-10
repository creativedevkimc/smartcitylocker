<?php
/**
 * File:        get_user_locker.php
 * Description: AJAX endpoint — returns lockers currently rented by a given user
 *              as JSON (used by Return / Cancel / Extend dropdowns).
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

// Exclude lockers that already have an Open or In Progress maintenance ticket
$result = $conn->query("
    SELECT l.locker_id, l.locker_code, l.station_id, s.station_name, lc.category_code, lc.size_name,
           c.contract_number, c.contract_id
    FROM contracts c
    JOIN lockers l ON c.locker_id = l.locker_id
    JOIN stations s ON l.station_id = s.station_id
    JOIN locker_categories lc ON l.category_id = lc.category_id
    WHERE c.user_id = $user_id AND c.status IN ('Active', 'Extended')
    AND l.locker_id NOT IN (
        SELECT mt.locker_id FROM maintenance_tickets mt
        WHERE mt.status IN ('Open', 'In Progress')
    )
    ORDER BY c.start_datetime DESC
");

$lockers = [];
while ($row = $result->fetch_assoc()) {
    $lockers[] = $row;
}
echo json_encode($lockers);
?>

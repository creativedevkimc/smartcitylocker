<?php
/**
 * File:        get_lockers.php
 * Description: AJAX endpoint — returns available lockers at a given station
 *              as JSON (used by Book Locker dropdown).
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
requireLogin();
header('Content-Type: application/json');

$station_id = intval($_GET['station_id'] ?? 0);
$result = $conn->query("SELECT l.locker_id, l.locker_code, lc.category_code, lc.size_name, lc.hourly_rate, lc.daily_rate
    FROM lockers l
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE l.station_id=$station_id AND l.status='Available' AND lc.status='Active'
    ORDER BY l.locker_code");

$lockers = [];
while ($row = $result->fetch_assoc()) {
    $lockers[] = $row;
}
echo json_encode($lockers);
?>

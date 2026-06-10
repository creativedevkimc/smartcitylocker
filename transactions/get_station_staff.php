<?php
/**
 * File:        get_station_staff.php
 * Description: AJAX endpoint — returns maintenance staff at a given station
 *              as JSON (used by Create Ticket staff dropdown).
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

require_once '../config/database.php';
requireLogin();
header('Content-Type: application/json');

$station_id = intval($_GET['station_id'] ?? 0);
if ($station_id == 0) {
    echo json_encode(['same_station' => [], 'other_stations' => []]);
    exit;
}

// Get the city of the selected station for proximity sorting
$stationInfo = $conn->query("SELECT city FROM stations WHERE station_id = $station_id")->fetch_assoc();
$stationCity = $stationInfo ? $conn->real_escape_string($stationInfo['city']) : '';

// Determine the current shift based on time of day
// Morning = 06:00-13:59, Afternoon = 14:00-21:59, Night = 22:00-05:59
// Rotating and Weekend staff are always considered a partial match
$currentHour = (int)date('H');
if ($currentHour >= 6 && $currentHour < 14) {
    $currentShift = 'Morning';
} elseif ($currentHour >= 14 && $currentHour < 22) {
    $currentShift = 'Afternoon';
} else {
    $currentShift = 'Night';
}
$isWeekend = (date('N') >= 6); // 6=Saturday, 7=Sunday

// Staff at the same station — sorted by best shift match
$sameResult = $conn->query("
    SELECT ms.staff_id, ms.staff_number, ms.last_name, ms.first_name, ms.shift_schedule,
    CASE
        WHEN ms.shift_schedule = '$currentShift' THEN 0
        WHEN ms.shift_schedule = 'Rotating' THEN 1
        WHEN '$isWeekend' = '1' AND ms.shift_schedule = 'Weekend' THEN 1
        ELSE 2
    END AS shift_priority
    FROM maintenance_staff ms
    WHERE ms.station_id = $station_id AND ms.status = 'Active'
    ORDER BY shift_priority, ms.last_name, ms.first_name
");
$sameStation = [];
while ($row = $sameResult->fetch_assoc()) {
    unset($row['shift_priority']);
    $sameStation[] = $row;
}

// Fallback staff from other stations — sorted by:
// 1. Same city first (nearest), then other cities
// 2. Best shift match within each group
$otherResult = $conn->query("
    SELECT ms.staff_id, ms.staff_number, ms.last_name, ms.first_name, ms.shift_schedule,
           s.station_name, s.city,
    CASE WHEN s.city = '$stationCity' THEN 0 ELSE 1 END AS city_priority,
    CASE
        WHEN ms.shift_schedule = '$currentShift' THEN 0
        WHEN ms.shift_schedule = 'Rotating' THEN 1
        WHEN '$isWeekend' = '1' AND ms.shift_schedule = 'Weekend' THEN 1
        ELSE 2
    END AS shift_priority
    FROM maintenance_staff ms
    JOIN stations s ON ms.station_id = s.station_id
    WHERE ms.station_id != $station_id AND ms.status = 'Active'
    ORDER BY city_priority, shift_priority, s.station_name, ms.last_name, ms.first_name
");
$otherStations = [];
while ($row = $otherResult->fetch_assoc()) {
    unset($row['city_priority'], $row['shift_priority']);
    $otherStations[] = $row;
}

echo json_encode([
    'same_station' => $sameStation,
    'other_stations' => $otherStations,
    'station_city' => $stationCity
]);
?>

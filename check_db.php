<?php
require_once 'config/database.php';

try {
    // Check if tables exist
    $tables = ['users', 'stations', 'locker_categories', 'lockers', 'contracts', 'maintenance_staff', 'bookings', 'returns', 'extensions', 'maintenance_tickets', 'user_reports', 'cancellations', 'admin_users'];
    $missing = [];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $missing[] = $table;
        }
    }
    if (empty($missing)) {
        echo "All tables exist.\n";
        // Check sample data
        $userCount = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
        echo "Users: $userCount\n";
        $stationCount = $conn->query("SELECT COUNT(*) as c FROM stations")->fetch_assoc()['c'];
        echo "Stations: $stationCount\n";
        $lockerCount = $conn->query("SELECT COUNT(*) as c FROM lockers")->fetch_assoc()['c'];
        echo "Lockers: $lockerCount\n";
        echo "Database setup appears complete.\n";
    } else {
        echo "Missing tables: " . implode(', ', $missing) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
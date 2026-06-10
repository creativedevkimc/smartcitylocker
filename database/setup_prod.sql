-- =============================================================================
-- File:        setup_infinityfree_optimized.sql
-- Description: Full database schema for Smart City Transit Locker Network 
--              (Rewritten for Shared Hosting / No Routine Privileges)
-- =============================================================================

-- =============================================
-- CORE RECORD TABLES (5 Tables)
-- =============================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    commuter_number VARCHAR(20) NOT NULL UNIQUE,
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    email_address VARCHAR(150) NOT NULL UNIQUE,
    phone_number VARCHAR(20) NOT NULL,
    address TEXT,
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stations (
    station_id INT AUTO_INCREMENT PRIMARY KEY,
    station_code VARCHAR(10) NOT NULL UNIQUE,
    station_name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    operating_hours VARCHAR(50) DEFAULT '05:00-23:00',
    status ENUM('Active', 'Inactive', 'Under Maintenance') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS locker_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_code VARCHAR(10) NOT NULL UNIQUE,
    size_name VARCHAR(50) NOT NULL,
    description TEXT,
    width_cm DECIMAL(5,1) NOT NULL,
    height_cm DECIMAL(5,1) NOT NULL,
    depth_cm DECIMAL(5,1) NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lockers (
    locker_id INT AUTO_INCREMENT PRIMARY KEY,
    locker_code VARCHAR(20) NOT NULL UNIQUE,
    station_id INT NOT NULL,
    category_id INT NOT NULL,
    floor_number INT DEFAULT 1,
    locker_number VARCHAR(10) NOT NULL,
    status ENUM('Available', 'Occupied', 'Out of Service') DEFAULT 'Available',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (station_id) REFERENCES stations(station_id),
    FOREIGN KEY (category_id) REFERENCES locker_categories(category_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contracts (
    contract_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_number VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    locker_id INT NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    actual_return_datetime DATETIME NULL,
    rental_type ENUM('Hourly', 'Daily') NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('Active', 'Completed', 'Cancelled', 'Overdue', 'Extended') DEFAULT 'Active',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (locker_id) REFERENCES lockers(locker_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_staff (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    staff_number VARCHAR(20) NOT NULL UNIQUE,
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    email_address VARCHAR(150) NOT NULL UNIQUE,
    phone_number VARCHAR(20) NOT NULL,
    shift_schedule VARCHAR(100) DEFAULT 'Morning',
    station_id INT NULL,
    status ENUM('Active', 'Inactive', 'On Leave') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (station_id) REFERENCES stations(station_id)
) ENGINE=InnoDB;

-- =============================================
-- TRANSACTION TABLES
-- =============================================

CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    booking_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    booked_by VARCHAR(100),
    remarks TEXT,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS returns (
    return_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    return_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    condition_notes TEXT,
    penalty_amount DECIMAL(10,2) DEFAULT 0.00,
    total_paid DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS extensions (
    extension_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    old_end_datetime DATETIME NOT NULL,
    new_end_datetime DATETIME NOT NULL,
    extension_amount DECIMAL(10,2) NOT NULL,
    extension_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_tickets (
    ticket_id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(20) NOT NULL UNIQUE,
    locker_id INT NOT NULL,
    reported_by INT NULL,
    staff_id INT NULL,
    issue_type ENUM('Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other') NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
    status ENUM('Open', 'In Progress', 'Resolved') DEFAULT 'Open',
    reported_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_datetime DATETIME NULL,
    resolution_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (locker_id) REFERENCES lockers(locker_id),
    FOREIGN KEY (reported_by) REFERENCES users(user_id),
    FOREIGN KEY (staff_id) REFERENCES maintenance_staff(staff_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    locker_id INT NOT NULL,
    issue_type ENUM('Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('Pending', 'Reviewed', 'Ticket Created') DEFAULT 'Pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (locker_id) REFERENCES lockers(locker_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cancellations (
    cancellation_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    reason TEXT,
    refund_amount DECIMAL(10,2) DEFAULT 0.00,
    penalty_amount DECIMAL(10,2) DEFAULT 0.00,
    settled TINYINT(1) DEFAULT 0,
    settled_datetime DATETIME DEFAULT NULL,
    cancelled_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_users (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert Admin
INSERT IGNORE INTO admin_users (username, password, full_name) VALUES
('admin', '$2y$10$3FZBB29chtMRwOBd.KsVN.tUXnK24ZEdfCIp26ikPnRzwKyhpPfMC', 'System Administrator');


-- =============================================
-- DATA GENERATOR (NO PROCEDURES REQUIRED)
-- =============================================

-- Step 1: Create a temporary sequence table to simulate a loop
CREATE TABLE _numbers (n INT);
INSERT INTO _numbers (n) VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10);
CREATE TABLE _seq AS SELECT (t1.n - 1) * 100 + (t2.n - 1) * 10 + t3.n AS n FROM _numbers t1 JOIN _numbers t2 JOIN _numbers t3;

-- Step 2: Locker Categories (100 records)
INSERT IGNORE INTO locker_categories (category_code, size_name, description, width_cm, height_cm, depth_cm, hourly_rate, daily_rate)
SELECT 
    CONCAT(ELT(b, 'XS', 'SM', 'MD', 'LG', 'XL'), '-', LEFT(ELT(t, 'Standard', 'Premium', 'VIP', 'Economy'), 1), z),
    CONCAT(ELT(b, 'Extra Small', 'Small', 'Medium', 'Large', 'Extra Large'), ' ', ELT(t, 'Standard', 'Premium', 'VIP', 'Economy')),
    CONCAT('Tier ', t, ' zone ', z),
    ELT(b, 30.0, 35.0, 40.0, 45.0, 55.0) + (t - 1) * 2.0,
    ELT(b, 30.0, 40.0, 50.0, 60.0, 75.0) + (t - 1) * 2.0,
    ELT(b, 45.0, 50.0, 55.0, 60.0, 65.0) + (t - 1) * 1.5,
    ROUND(ELT(b, 15.00, 25.00, 35.00, 50.00, 70.00) * (1 + (t - 1) * 0.15 + (z - 1) * 0.05), 2),
    ROUND(ELT(b, 100.00, 150.00, 200.00, 300.00, 400.00) * (1 + (t - 1) * 0.15 + (z - 1) * 0.05), 2)
FROM (SELECT n, FLOOR((n-1)/20)+1 AS b, FLOOR(((n-1) MOD 20)/5)+1 AS t, ((n-1) MOD 5)+1 AS z FROM _seq WHERE n <= 100) as sub;

-- Step 3: Stations (100 records)
INSERT IGNORE INTO stations (station_code, station_name, address, city) VALUES
('STN001', 'North Avenue MRT', 'EDSA cor. North Avenue', 'Quezon City'),
('STN002', 'Quezon Avenue MRT', 'EDSA cor. Quezon Avenue', 'Quezon City'),
('STN003', 'GMA Kamuning MRT', 'EDSA cor. Kamuning Road', 'Quezon City'),
('STN004', 'Cubao MRT', 'EDSA cor. Aurora Blvd', 'Quezon City'),
('STN005', 'Santolan MRT', 'EDSA cor. Santolan Road', 'Pasig City'),
('STN006', 'Ortigas MRT', 'EDSA cor. Ortigas Avenue', 'Pasig City'),
('STN007', 'Shaw Boulevard MRT', 'EDSA cor. Shaw Blvd', 'Mandaluyong City'),
('STN008', 'Boni MRT', 'EDSA cor. Boni Avenue', 'Mandaluyong City'),
('STN009', 'Guadalupe MRT', 'EDSA cor. JP Rizal', 'Makati City'),
('STN010', 'Buendia MRT', 'EDSA cor. Buendia Avenue', 'Makati City'),
('STN011', 'Ayala MRT', 'EDSA cor. Ayala Avenue', 'Makati City'),
('STN012', 'Magallanes MRT', 'EDSA cor. Magallanes', 'Makati City'),
('STN013', 'Taft Avenue MRT', 'EDSA cor. Taft Avenue', 'Pasay City'),
('STN014', 'Baclaran LRT', 'Redemptorist Road', 'Paranaque City'),
('STN015', 'EDSA LRT', 'EDSA cor. Taft Avenue', 'Pasay City'),
('STN016', 'Libertad LRT', 'Taft Avenue cor. Libertad', 'Pasay City'),
('STN017', 'Gil Puyat LRT', 'Taft Avenue cor. Gil Puyat', 'Makati City'),
('STN018', 'Vito Cruz LRT', 'Taft Avenue cor. Vito Cruz', 'Manila'),
('STN019', 'Pedro Gil LRT', 'Taft Avenue cor. Pedro Gil', 'Manila'),
('STN020', 'UN Avenue LRT', 'Taft Avenue cor. UN Avenue', 'Manila');

INSERT IGNORE INTO stations (station_code, station_name, address, city)
SELECT 
    CONCAT('STN', LPAD(n, 3, '0')),
    CONCAT(ELT(1 + MOD(n, 10), 'Quezon City', 'Makati City', 'Pasig City', 'Mandaluyong City', 'Pasay City', 'Manila', 'Taguig City', 'Paranaque City', 'Caloocan City', 'Marikina City'), ' Station ', n),
    CONCAT('Station ', n, ' Main Road'),
    ELT(1 + MOD(n, 10), 'Quezon City', 'Makati City', 'Pasig City', 'Mandaluyong City', 'Pasay City', 'Manila', 'Taguig City', 'Paranaque City', 'Caloocan City', 'Marikina City')
FROM _seq WHERE n >= 21 AND n <= 100;

-- Step 4: Users (110 records)
INSERT IGNORE INTO users (commuter_number, last_name, first_name, email_address, phone_number, address, status)
SELECT 
    CONCAT('CMT', LPAD(n, 5, '0')),
    ELT(1 + MOD(n, 30), 'Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Rivera', 'Gonzales', 'Ramos', 'Aquino', 'Bautista', 'Villanueva', 'Dela Cruz', 'Fernandez', 'Lopez', 'Martinez', 'Hernandez', 'Perez', 'Castillo', 'Morales', 'Rodriguez', 'Sanchez', 'Velasco', 'Valdez', 'Vargas', 'Velazquez', 'Villa', 'Villegas', 'Villar'),
    ELT(1 + MOD(n, 50), 'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Rosa', 'Carlos', 'Elena', 'Miguel', 'Sofia', 'Antonio', 'Carmen', 'Luis', 'Teresa', 'Ramon', 'Isabel', 'Fernando', 'Patricia', 'Ricardo', 'Gloria', 'Pablo', 'Aurora', 'Domingo', 'Angeles', 'Francisco', 'Araceli', 'Guillermo', 'Annunciata', 'Hector', 'Angelica', 'Ignacio', 'Antonietta', 'Jacinto', 'Beatrice', 'Javier', 'Benilda', 'Jaime', 'Bonifacia', 'Jorge', 'Brisa', 'Jerome', 'Candelaria', 'Jesus', 'Caridad', 'Joaquin', 'Carlota', 'Joel', 'Celeste', 'Joselito', 'Consuelo'),
    CONCAT('user', n, '@email.com'),
    CONCAT('09', LPAD(MOD(n*1234567, 1000000000), 9, '0')),
    CONCAT('Brgy. ', MOD(n, 100)+1, ', Metro Manila'),
    ELT(1 + MOD(n, 3), 'Active', 'Active', 'Inactive')
FROM _seq WHERE n <= 110;

-- Step 5: Lockers (120 records)
INSERT IGNORE INTO lockers (locker_code, station_id, category_id, floor_number, locker_number, status)
SELECT 
    CONCAT('LKR-', LPAD(FLOOR((n-1)/6)+1, 3, '0'), '-', LPAD(((n-1) MOD 6)+1, 3, '0')),
    1 + MOD(n*7, 100),
    1 + MOD(n*13, 100),
    1 + MOD(n, 3),
    CONCAT(1 + MOD(n, 3), LPAD(((n-1) MOD 20)+1, 2, '0')),
    ELT(1 + MOD(n, 4), 'Available', 'Available', 'Available', 'Out of Service')
FROM _seq WHERE n <= 120;

-- Step 6: Contracts (120 records)
INSERT IGNORE INTO contracts (contract_number, user_id, locker_id, start_datetime, end_datetime, actual_return_datetime, rental_type, total_amount, status)
SELECT 
    CONCAT('CTR', LPAD(n, 6, '0')),
    1 + MOD(n, 110),
    1 + MOD(n, 120),
    DATE_SUB(NOW(), INTERVAL MOD(n, 180)+1 DAY),
    DATE_ADD(DATE_SUB(NOW(), INTERVAL MOD(n, 180)+1 DAY), INTERVAL MOD(n, 24)+1 HOUR),
    IF(MOD(n, 4) = 0, NULL, DATE_ADD(DATE_SUB(NOW(), INTERVAL MOD(n, 180)+1 DAY), INTERVAL MOD(n, 24)+2 HOUR)),
    ELT(1 + MOD(n, 2), 'Hourly', 'Daily'),
    15.00 + MOD(n, 300),
    ELT(1 + MOD(n, 4), 'Active', 'Completed', 'Completed', 'Cancelled')
FROM _seq WHERE n <= 120;

-- Step 7: Bookings & Returns
INSERT IGNORE INTO bookings (contract_id, booking_datetime, booked_by, remarks)
SELECT contract_id, start_datetime, 'System', 'Auto-generated booking'
FROM contracts;

INSERT IGNORE INTO returns (contract_id, return_datetime, condition_notes, penalty_amount, total_paid)
SELECT contract_id, actual_return_datetime, 'Good condition', 0.00, total_amount
FROM contracts WHERE status = 'Completed' AND actual_return_datetime IS NOT NULL;

-- Step 8: Maintenance Staff (100 records)
INSERT IGNORE INTO maintenance_staff (staff_number, last_name, first_name, email_address, phone_number, shift_schedule, station_id, status)
SELECT 
    CONCAT('STF', LPAD(n, 5, '0')),
    ELT(1 + MOD(n, 20), 'Dimaculangan', 'Pangilinan', 'Soriano', 'Manalo', 'Tolentino', 'Buenaventura', 'Salazar', 'Magbanua', 'Villareal', 'Ocampo', 'Dalisay', 'Magbanua', 'Lontoc', 'Dimaano', 'Sumulong', 'Macapagal', 'Dagohoy', 'Balagta', 'Dimacula', 'Dimayacyac'),
    ELT(1 + MOD(n, 40), 'Marco', 'Dante', 'Leo', 'Nico', 'Renzo', 'Paolo', 'Gino', 'Tomas', 'Benny', 'Ariel', 'Alfonso', 'Adrian', 'Andres', 'Angelo', 'Armando', 'Arnaldo', 'Arnesto', 'Arthur', 'Arturo', 'Aurelio', 'Austin', 'Basilio', 'Basil', 'Benedicto', 'Benjamin', 'Benito', 'Bernard', 'Bernardino', 'Bernardo', 'Bernicio', 'Berto', 'Bertrand', 'Bienvenido', 'Billy', 'Blaise', 'Baltazar', 'Bobie', 'Boris', 'Bradley', 'Brandon'),
    CONCAT('staff', n, '@smartlocker.ph'),
    CONCAT('09', LPAD(MOD(n*9876543, 1000000000), 9, '0')),
    ELT(1 + MOD(n, 5), 'Morning', 'Afternoon', 'Night', 'Rotating', 'Weekend'),
    1 + MOD(n, 100),
    ELT(1 + MOD(n, 3), 'Active', 'Active', 'On Leave')
FROM _seq WHERE n <= 100;

-- Step 9: Historical Tickets (90 records)
INSERT IGNORE INTO maintenance_tickets (ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status, reported_datetime, resolved_datetime, resolution_notes)
SELECT 
    CONCAT('TKT', LPAD(n, 5, '0')),
    1 + MOD(n*17, 120),
    1 + MOD(n*23, 110),
    1 + MOD(n*31, 100),
    ELT(1 + MOD(n, 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other'),
    ELT(1 + MOD(n, 5), 'Lock mechanism jammed', 'Door hinge broken', 'Interior needs cleaning', 'Keypad not responding', 'Dent on locker door'),
    ELT(1 + MOD(n, 4), 'Low', 'Medium', 'High', 'Urgent'),
    'Resolved',
    DATE_SUB(NOW(), INTERVAL 30+MOD(n, 60) DAY),
    DATE_SUB(NOW(), INTERVAL MOD(n, 30) DAY),
    'Issue fixed and tested'
FROM _seq WHERE n <= 90;

-- Step 10: Active Tickets (10 records)
INSERT IGNORE INTO maintenance_tickets (ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status, reported_datetime)
SELECT 
    CONCAT('TKT', LPAD(n+90, 5, '0')),
    1 + MOD((n+90)*17, 120),
    1 + MOD((n+90)*23, 110),
    1 + MOD((n+90)*31, 100),
    ELT(1 + MOD(n, 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other'),
    ELT(1 + MOD(n, 5), 'Lock mechanism jammed', 'Door hinge broken', 'Interior needs cleaning', 'Keypad not responding', 'Dent on locker door'),
    ELT(1 + MOD(n, 4), 'Low', 'Medium', 'High', 'Urgent'),
    'In Progress',
    DATE_SUB(NOW(), INTERVAL MOD(n, 10) DAY)
FROM _seq WHERE n <= 10;

-- Step 11: User Reports
INSERT IGNORE INTO user_reports (user_id, locker_id, issue_type, description, status)
SELECT c.user_id, c.locker_id, 
    ELT(1 + MOD(c.contract_id, 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other'),
    ELT(1 + MOD(c.contract_id, 5), 'Lock mechanism is jammed', 'Keypad not working', 'Locker is dirty', 'Door has a dent', 'Strange noise coming from locker'),
    'Ticket Created'
FROM contracts c WHERE c.status = 'Active' LIMIT 10;

-- Step 12: Sync Locker Statuses
UPDATE lockers l
INNER JOIN contracts c ON l.locker_id = c.locker_id AND c.status IN ('Active', 'Extended')
SET l.status = 'Occupied'
WHERE l.status != 'Out of Service';

-- Cleanup Sequence Tables
DROP TABLE IF EXISTS _seq;
DROP TABLE IF EXISTS _numbers;
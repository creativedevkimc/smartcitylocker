-- =============================================================================
-- File:        setup.sql
-- Description: Full database schema for Smart City Transit Locker Network —
--              creates all 13 tables (core records, contracts, transaction logs,
--              user reports, admin users), stored procedures for sample data
--              generation, and 100+ sample records per core table.
-- Author:      Group 13 — IS226 Web Information Systems
-- Project:     Smart City Transit Locker Network
-- =============================================================================

DROP DATABASE IF EXISTS smart_locker_db;
CREATE DATABASE smart_locker_db;
USE smart_locker_db;

-- =============================================
-- CORE RECORD TABLES (5 Tables)
-- =============================================

-- Table 1: Users (Commuters who rent lockers)
CREATE TABLE users (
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

-- Table 2: Stations (Transit stations with lockers)
CREATE TABLE stations (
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

-- Table 3: Locker Categories (Size categories and pricing)
CREATE TABLE locker_categories (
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

-- Table 4: Lockers (Individual locker units)
CREATE TABLE lockers (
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

-- Table 5: Contracts (Rental agreements)
CREATE TABLE contracts (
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

-- Table 6: Maintenance Staff
CREATE TABLE maintenance_staff (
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

-- Bookings log (for Book Locker transaction)
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    booking_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    booked_by VARCHAR(100),
    remarks TEXT,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

-- Returns log (for Return/Checkout Locker transaction)
CREATE TABLE returns (
    return_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    return_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    condition_notes TEXT,
    penalty_amount DECIMAL(10,2) DEFAULT 0.00,
    total_paid DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;

-- Extensions log (for Extend Rental transaction)
CREATE TABLE extensions (
    extension_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    old_end_datetime DATETIME NOT NULL,
    new_end_datetime DATETIME NOT NULL,
    extension_amount DECIMAL(10,2) NOT NULL,
    extension_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contract_id) REFERENCES contracts(contract_id)
) ENGINE=InnoDB;



-- Maintenance Tickets (for Create/Resolve Maintenance transactions)
CREATE TABLE maintenance_tickets (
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


-- User Reports (users submit issue reports, admin creates tickets from them)
CREATE TABLE user_reports (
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

-- Transaction table for cancelled contracts
CREATE TABLE cancellations (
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


-- Admin users table for login
CREATE TABLE admin_users (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert default admin (password: admin123)
INSERT INTO admin_users (username, password, full_name) VALUES
('admin', '$2y$10$3FZBB29chtMRwOBd.KsVN.tUXnK24ZEdfCIp26ikPnRzwKyhpPfMC', 'System Administrator');


-- =============================================
-- SAMPLE DATA (100+ records per core table)
-- =============================================

-- Locker Categories (100 records - 5 base sizes x 4 tiers x 5 zones)
DELIMITER //
CREATE PROCEDURE populate_categories()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE base_code VARCHAR(10);
    DECLARE base_name VARCHAR(50);
    DECLARE tier VARCHAR(20);
    DECLARE zone VARCHAR(20);
    DECLARE bw DECIMAL(5,1);
    DECLARE bh DECIMAL(5,1);
    DECLARE bd DECIMAL(5,1);
    DECLARE bhr DECIMAL(10,2);
    DECLARE bdr DECIMAL(10,2);
    DECLARE b INT DEFAULT 1;
    DECLARE t INT DEFAULT 1;
    DECLARE z INT DEFAULT 1;
    WHILE b <= 5 DO
        SET base_code = ELT(b, 'XS', 'SM', 'MD', 'LG', 'XL');
        SET base_name = ELT(b, 'Extra Small', 'Small', 'Medium', 'Large', 'Extra Large');
        SET bw = ELT(b, 30.0, 35.0, 40.0, 45.0, 55.0);
        SET bh = ELT(b, 30.0, 40.0, 50.0, 60.0, 75.0);
        SET bd = ELT(b, 45.0, 50.0, 55.0, 60.0, 65.0);
        SET bhr = ELT(b, 15.00, 25.00, 35.00, 50.00, 70.00);
        SET bdr = ELT(b, 100.00, 150.00, 200.00, 300.00, 400.00);
        SET t = 1;
        WHILE t <= 4 DO
            SET tier = ELT(t, 'Standard', 'Premium', 'VIP', 'Economy');
            SET z = 1;
            WHILE z <= 5 DO
                SET zone = ELT(z, 'Zone A', 'Zone B', 'Zone C', 'Zone D', 'Zone E');
                INSERT IGNORE INTO locker_categories (category_code, size_name, description, width_cm, height_cm, depth_cm, hourly_rate, daily_rate)
                VALUES (
                    CONCAT(base_code, '-', LEFT(tier, 1), z),
                    CONCAT(base_name, ' ', tier),
                    CONCAT(base_name, ' locker - ', tier, ' tier for ', zone),
                    bw + (t - 1) * 2.0,
                    bh + (t - 1) * 2.0,
                    bd + (t - 1) * 1.5,
                    ROUND(bhr * (1 + (t - 1) * 0.15 + (z - 1) * 0.05), 2),
                    ROUND(bdr * (1 + (t - 1) * 0.15 + (z - 1) * 0.05), 2)
                );
                SET i = i + 1;
                SET z = z + 1;
            END WHILE;
            SET t = t + 1;
        END WHILE;
        SET b = b + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_categories();
DROP PROCEDURE populate_categories;

-- Stations (100 stations - 20 real + 80 generated)
INSERT INTO stations (station_code, station_name, address, city) VALUES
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

-- Generate 80 more stations via procedure
DELIMITER //
CREATE PROCEDURE populate_extra_stations()
BEGIN
    DECLARE i INT DEFAULT 21;
    DECLARE cty VARCHAR(100);
    DECLARE stype VARCHAR(20);
    WHILE i <= 100 DO
        SET cty = ELT(1 + FLOOR(RAND() * 10), 'Quezon City', 'Makati City', 'Pasig City', 'Mandaluyong City', 'Pasay City', 'Manila', 'Taguig City', 'Paranaque City', 'Caloocan City', 'Marikina City');
        SET stype = ELT(1 + FLOOR(RAND() * 4), 'MRT', 'LRT', 'Bus Terminal', 'Transit Hub');
        INSERT IGNORE INTO stations (station_code, station_name, address, city)
        VALUES (
            CONCAT('STN', LPAD(i, 3, '0')),
            CONCAT(cty, ' ', stype, ' ', i),
            CONCAT('Station ', i, ' Main Road, ', cty),
            cty
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_extra_stations();
DROP PROCEDURE populate_extra_stations;

-- Users (110 records)
DELIMITER //
CREATE PROCEDURE populate_users()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE fname VARCHAR(100);
    DECLARE lname VARCHAR(100);
    DECLARE stat VARCHAR(10);
    WHILE i <= 110 DO
        SET fname = ELT(1 + FLOOR(RAND() * 50), 'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Rosa', 'Carlos', 'Elena', 'Miguel', 'Sofia', 'Antonio', 'Carmen', 'Luis', 'Teresa', 'Ramon', 'Isabel', 'Fernando', 'Patricia', 'Ricardo', 'Gloria', 'Pablo', 'Aurora', 'Domingo', 'Angeles', 'Francisco', 'Araceli', 'Guillermo', 'Annunciata', 'Hector', 'Angelica', 'Ignacio', 'Antonietta', 'Jacinto', 'Beatrice', 'Javier', 'Benilda', 'Jaime', 'Bonifacia', 'Jorge', 'Brisa', 'Jerome', 'Candelaria', 'Jesus', 'Caridad', 'Joaquin', 'Carlota', 'Joel', 'Celeste', 'Joselito', 'Consuelo');
        SET lname = ELT(1 + FLOOR(RAND() * 30), 'Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Rivera', 'Gonzales', 'Ramos', 'Aquino', 'Bautista', 'Villanueva', 'Dela Cruz', 'Fernandez', 'Lopez', 'Martinez', 'Hernandez', 'Perez', 'Castillo', 'Morales', 'Rodriguez', 'Sanchez', 'Velasco', 'Valdez', 'Vargas', 'Velazquez', 'Villa', 'Villegas', 'Villar');
        SET stat = ELT(1 + FLOOR(RAND() * 3), 'Active', 'Active', 'Inactive');
        INSERT IGNORE INTO users (commuter_number, last_name, first_name, email_address, phone_number, address, status)
        VALUES (
            CONCAT('CMT', LPAD(i, 5, '0')),
            lname,
            fname,
            CONCAT(LOWER(fname), '.', LOWER(REPLACE(lname, ' ', '')), i, '@email.com'),
            CONCAT('09', LPAD(FLOOR(RAND() * 1000000000), 9, '0')),
            CONCAT('Brgy. ', i, ', Metro Manila'),
            stat
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_users();
DROP PROCEDURE populate_users;

-- Lockers (120 records - spread across 100 stations)
DELIMITER //
CREATE PROCEDURE populate_lockers()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE sid INT;
    DECLARE sz INT;
    DECLARE fl INT;
    WHILE i <= 120 DO
        SET sid = 1 + FLOOR(RAND() * 100);
        SET sz = 1 + FLOOR(RAND() * 100);
        SET fl = 1 + FLOOR(RAND() * 3);
        INSERT IGNORE INTO lockers (locker_code, station_id, category_id, floor_number, locker_number, status)
        VALUES (
            CONCAT('LKR-', LPAD(FLOOR(i / 6) + 1, 3, '0'), '-', LPAD(MOD(i, 6) + 1, 3, '0')),
            sid, sz, fl,
            CONCAT(fl, LPAD(MOD(i, 20) + 1, 2, '0')),
            ELT(1 + FLOOR(RAND() * 4), 'Available', 'Available', 'Available', 'Out of Service')
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_lockers();
DROP PROCEDURE populate_lockers;

-- Contracts (120 records - realistic: each user has at most 1 active contract, no double-booked lockers)
DELIMITER //
CREATE PROCEDURE populate_contracts()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE uid INT;
    DECLARE lid INT;
    DECLARE sdate DATETIME;
    DECLARE edate DATETIME;
    DECLARE rtype VARCHAR(10);
    DECLARE amt DECIMAL(10,2);
    DECLARE cstat VARCHAR(20);
    DECLARE user_has_active INT;
    DECLARE locker_has_active INT;

    WHILE i <= 120 DO
        SET uid = 1 + FLOOR(RAND() * 110);
        SET lid = 1 + FLOOR(RAND() * 120);
        SET rtype = ELT(1 + FLOOR(RAND() * 2), 'Hourly', 'Daily');

        -- Check if this user already has an active contract
        SELECT COUNT(*) INTO user_has_active FROM contracts
        WHERE user_id = uid AND status IN ('Active', 'Extended');

        -- Check if this locker already has an active contract
        SELECT COUNT(*) INTO locker_has_active FROM contracts
        WHERE locker_id = lid AND status IN ('Active', 'Extended');

        -- Decide status: only allow Active if user and locker are both free
        IF user_has_active = 0 AND locker_has_active = 0 AND RAND() < 0.25 THEN
            -- Active contract: started recently, ends in the future
            SET cstat = 'Active';
            SET sdate = DATE_SUB(NOW(), INTERVAL FLOOR(1 + RAND() * 5) DAY);
            IF rtype = 'Hourly' THEN
                SET edate = DATE_ADD(NOW(), INTERVAL FLOOR(1 + RAND() * 12) HOUR);
                SET amt = TIMESTAMPDIFF(HOUR, sdate, edate) * (15 + FLOOR(RAND() * 55));
            ELSE
                SET edate = DATE_ADD(NOW(), INTERVAL FLOOR(1 + RAND() * 7) DAY);
                SET amt = DATEDIFF(edate, sdate) * (100 + FLOOR(RAND() * 300));
            END IF;
        ELSE
            -- Past contract: completed or cancelled
            SET cstat = ELT(1 + FLOOR(RAND() * 3), 'Completed', 'Completed', 'Cancelled');
            SET sdate = DATE_SUB(NOW(), INTERVAL FLOOR(10 + RAND() * 170) DAY);
            IF rtype = 'Hourly' THEN
                SET edate = DATE_ADD(sdate, INTERVAL (1 + FLOOR(RAND() * 12)) HOUR);
                SET amt = TIMESTAMPDIFF(HOUR, sdate, edate) * (15 + FLOOR(RAND() * 55));
            ELSE
                SET edate = DATE_ADD(sdate, INTERVAL (1 + FLOOR(RAND() * 7)) DAY);
                SET amt = DATEDIFF(edate, sdate) * (100 + FLOOR(RAND() * 300));
            END IF;
        END IF;

        -- Ensure amount is at least the minimum
        SET amt = GREATEST(amt, 15.00);

        INSERT IGNORE INTO contracts (contract_number, user_id, locker_id, start_datetime, end_datetime, actual_return_datetime, rental_type, total_amount, status)
        VALUES (
            CONCAT('CTR', LPAD(i, 6, '0')),
            uid, lid, sdate, edate,
            IF(cstat = 'Completed', DATE_ADD(edate, INTERVAL FLOOR(RAND() * 3) HOUR), NULL),
            rtype, amt, cstat
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_contracts();
DROP PROCEDURE populate_contracts;

-- Bookings (from contracts)
INSERT INTO bookings (contract_id, booking_datetime, booked_by, remarks)
SELECT contract_id, created_at, 'System', 'Auto-generated booking'
FROM contracts;

-- Returns (from completed contracts)
INSERT INTO returns (contract_id, return_datetime, condition_notes, penalty_amount, total_paid)
SELECT contract_id, actual_return_datetime, 'Good condition', 0.00, total_amount
FROM contracts WHERE status = 'Completed' AND actual_return_datetime IS NOT NULL;



-- Maintenance Staff (100 records)
DELIMITER //
CREATE PROCEDURE populate_staff()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE fn VARCHAR(100);
    DECLARE ln VARCHAR(100);
    DECLARE sched VARCHAR(100);
    DECLARE sid INT;
    WHILE i <= 100 DO
        SET fn = ELT(1 + FLOOR(RAND() * 40), 'Marco', 'Dante', 'Leo', 'Nico', 'Renzo', 'Paolo', 'Gino', 'Tomas', 'Benny', 'Ariel', 'Alfonso', 'Adrian', 'Andres', 'Angelo', 'Armando', 'Arnaldo', 'Arnesto', 'Arthur', 'Arturo', 'Aurelio', 'Austin', 'Basilio', 'Basil', 'Benedicto', 'Benjamin', 'Benito', 'Bernard', 'Bernardino', 'Bernardo', 'Bernicio', 'Berto', 'Bertrand', 'Bienvenido', 'Billy', 'Blaise', 'Baltazar', 'Bobie', 'Boris', 'Bradley', 'Brandon');
        SET ln = ELT(1 + FLOOR(RAND() * 20), 'Dimaculangan', 'Pangilinan', 'Soriano', 'Manalo', 'Tolentino', 'Buenaventura', 'Salazar', 'Magbanua', 'Villareal', 'Ocampo', 'Dalisay', 'Magbanua', 'Lontoc', 'Dimaano', 'Sumulong', 'Macapagal', 'Dagohoy', 'Balagta', 'Dimacula', 'Dimayacyac');
        SET sched = ELT(1 + FLOOR(RAND() * 5), 'Morning', 'Afternoon', 'Night', 'Rotating', 'Weekend');
        SET sid = 1 + FLOOR(RAND() * 100);
        INSERT IGNORE INTO maintenance_staff (staff_number, last_name, first_name, email_address, phone_number, shift_schedule, station_id, status)
        VALUES (
            CONCAT('STF', LPAD(i, 5, '0')),
            ln, fn,
            CONCAT(LOWER(fn), '.', LOWER(ln), i, '@smartlocker.ph'),
            CONCAT('09', LPAD(FLOOR(RAND() * 1000000000), 9, '0')),
            sched, sid,
            ELT(1 + FLOOR(RAND() * 3), 'Active', 'Active', 'On Leave')
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_staff();
DROP PROCEDURE populate_staff;

-- Maintenance Tickets
-- First: 90 resolved historical tickets (random lockers/users, all resolved)
DELIMITER //
CREATE PROCEDURE populate_tickets()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE lid INT;
    DECLARE msid INT;
    DECLARE rby INT;
    DECLARE itype VARCHAR(20);
    DECLARE prio VARCHAR(10);
    WHILE i <= 90 DO
        SET lid = 1 + FLOOR(RAND() * 120);
        SET msid = 1 + FLOOR(RAND() * 100);
        SET rby = 1 + FLOOR(RAND() * 110);
        SET itype = ELT(1 + FLOOR(RAND() * 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other');
        SET prio = ELT(1 + FLOOR(RAND() * 4), 'Low', 'Medium', 'High', 'Urgent');
        INSERT IGNORE INTO maintenance_tickets (ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status, reported_datetime, resolved_datetime, resolution_notes)
        VALUES (
            CONCAT('TKT', LPAD(i, 5, '0')),
            lid, rby, msid, itype,
            ELT(1 + FLOOR(RAND() * 5), 'Lock mechanism jammed', 'Door hinge broken', 'Interior needs cleaning', 'Keypad not responding', 'Dent on locker door'),
            prio, 'Resolved',
            DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 90) DAY),
            DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 30) DAY),
            'Issue fixed and tested'
        );
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;
CALL populate_tickets();
DROP PROCEDURE populate_tickets;

-- Second: In Progress tickets from ACTUAL contract holders (proper workflow data)
-- Each user who has an active contract reports an issue on their own locker
-- Only 10 tickets so the remaining contract holders stay available in create ticket dropdown
DELIMITER //
CREATE PROCEDURE populate_active_tickets()
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_uid INT;
    DECLARE v_lid INT;
    DECLARE v_sid INT;
    DECLARE v_staff INT;
    DECLARE v_cnt INT DEFAULT 91;
    DECLARE v_itype VARCHAR(20);
    DECLARE v_prio VARCHAR(10);
    DECLARE cur CURSOR FOR
        SELECT c.user_id, c.locker_id, l.station_id
        FROM contracts c
        JOIN lockers l ON c.locker_id = l.locker_id
        JOIN users u ON c.user_id = u.user_id
        WHERE c.status IN ('Active','Extended') AND u.status = 'Active'
        ORDER BY RAND() LIMIT 10;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO v_uid, v_lid, v_sid;
        IF done THEN LEAVE read_loop; END IF;
        -- Find staff at same station, fallback to any active staff
        SET v_staff = NULL;
        SELECT staff_id INTO v_staff FROM maintenance_staff WHERE station_id=v_sid AND status='Active' LIMIT 1;
        IF v_staff IS NULL THEN
            SELECT staff_id INTO v_staff FROM maintenance_staff WHERE status='Active' LIMIT 1;
        END IF;
        SET v_itype = ELT(1 + FLOOR(RAND() * 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other');
        SET v_prio = ELT(1 + FLOOR(RAND() * 4), 'Low', 'Medium', 'High', 'Urgent');
        INSERT IGNORE INTO maintenance_tickets (ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status, reported_datetime)
        VALUES (
            CONCAT('TKT', LPAD(v_cnt, 5, '0')),
            v_lid, v_uid, v_staff, v_itype,
            ELT(1 + FLOOR(RAND() * 5), 'Lock mechanism jammed', 'Door hinge broken', 'Interior needs cleaning', 'Keypad not responding', 'Dent on locker door'),
            v_prio, 'In Progress',
            DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 10) DAY)
        );
        -- Locker goes out of service when ticket is in progress
        UPDATE lockers SET status='Out of Service' WHERE locker_id=v_lid;
        SET v_cnt = v_cnt + 1;
    END LOOP;
    CLOSE cur;
END //
DELIMITER ;
CALL populate_active_tickets();
DROP PROCEDURE populate_active_tickets;



-- User Reports (sample reports from users with active rentals)
-- Reports for users who already have In Progress tickets get 'Ticket Created' status
INSERT INTO user_reports (user_id, locker_id, issue_type, description, status)
SELECT c.user_id, c.locker_id,
    ELT(1 + FLOOR(RAND() * 5), 'Mechanical', 'Electrical', 'Cleaning', 'Damage', 'Other'),
    ELT(1 + FLOOR(RAND() * 5), 'Lock mechanism is jammed and won''t open', 'Keypad buttons not responding to input', 'Locker interior is dirty and needs cleaning', 'Door has a dent and doesn''t close properly', 'Strange noise coming from locker when opening'),
    IF(EXISTS(SELECT 1 FROM maintenance_tickets mt WHERE mt.locker_id=c.locker_id AND mt.reported_by=c.user_id AND mt.status='In Progress'), 'Ticket Created', 'Pending')
FROM contracts c
JOIN users u ON c.user_id = u.user_id
WHERE c.status IN ('Active', 'Extended') AND u.status = 'Active'
AND c.locker_id NOT IN (
    SELECT mt2.locker_id FROM maintenance_tickets mt2 WHERE mt2.status='In Progress'
)
LIMIT 10;

-- Also add 'Ticket Created' reports for users whose tickets are already In Progress
INSERT INTO user_reports (user_id, locker_id, issue_type, description, status)
SELECT mt.reported_by, mt.locker_id, mt.issue_type, mt.description, 'Ticket Created'
FROM maintenance_tickets mt
WHERE mt.status = 'In Progress' AND mt.reported_by IS NOT NULL;


-- Sync locker statuses: mark lockers with active/extended contracts as Occupied
-- (but NOT lockers that are Out of Service due to maintenance)
UPDATE lockers l
INNER JOIN contracts c ON l.locker_id = c.locker_id AND c.status IN ('Active', 'Extended')
SET l.status = 'Occupied'
WHERE l.status != 'Out of Service';

<?php
/**
 * Database Connection Configuration
 * Project: Parking Information and Locator System (Kathmandu)
 * Parking Information and Locator System Database Configuration
 * 
 * Configured to work out of the box with XAMPP (Apache + MySQL) and fallback environments.
 */

// Enable error reporting to prevent silent 500 errors
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

// Primary MySQL configuration (override via environment variables; defaults match XAMPP)
$envHost = getenv('MYSQL_HOST');
$envPort = getenv('MYSQL_PORT');
$dbHost = ($envHost !== false && $envHost !== '') ? $envHost : '127.0.0.1';
$dbPort = ($envPort !== false && $envPort !== '') ? $envPort : '3306';
$dbName = (getenv('MYSQL_DATABASE') !== false && getenv('MYSQL_DATABASE') !== '') ? getenv('MYSQL_DATABASE') : 'parking_locator';
$dbUser = (getenv('MYSQL_USER') !== false && getenv('MYSQL_USER') !== '') ? getenv('MYSQL_USER') : 'root';
$dbPass = (getenv('MYSQL_PASSWORD') !== false) ? getenv('MYSQL_PASSWORD') : '';

function getDbConnection() {
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass, $envHost, $envPort;
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // Try primary MySQL server when the PDO MySQL driver is available
    $candidateHosts = extension_loaded('pdo_mysql')
        ? (($envHost !== false && $envHost !== '') ? [$dbHost] : array_unique([$dbHost, 'localhost', '127.0.0.1']))
        : [];
    $candidatePorts = ($envPort !== false && $envPort !== '') ? [$dbPort] : array_unique([$dbPort, '3306', '3307']);

    foreach ($candidateHosts as $h) {
        foreach ($candidatePorts as $p) {
            // Attempt direct connection to the database
            try {
                $dsn = "mysql:host={$h};port={$p};dbname={$dbName};charset=utf8mb4";
                $conn = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);

                // Ensure all tables and updated columns exist
                ensureDatabaseTablesExist($conn);
                $pdo = $conn;
                return $pdo;
            } catch (Throwable $e) {
                // If the MySQL server is alive but database doesn't exist yet, attempt auto-creation
                try {
                    $serverConn = new PDO("mysql:host={$h};port={$p};charset=utf8mb4", $dbUser, $dbPass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    $serverConn->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

                    $conn = new PDO("mysql:host={$h};port={$p};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);

                    ensureDatabaseTablesExist($conn);
                    $pdo = $conn;
                    return $pdo;
                } catch (Throwable $serverErr) {
                    // Try next host/port combo
                    continue;
                }
            }
        }
    }

    // Fallback: Local SQLite database (enables instant preview and execution without active MySQL daemon)
    $sqliteFile = dirname(__DIR__) . '/database/parking_locator.sqlite';
    if (file_exists($sqliteFile) && extension_loaded('pdo_sqlite')) {
        try {
            $conn = new PDO("sqlite:" . $sqliteFile);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo = $conn;
            return $pdo;
        } catch (Throwable $sqliteErr) {
            // SQLite failed, proceed to friendly diagnostic guide
        }
    }

    // If both MySQL and SQLite are unreachable, render an instructional XAMPP setup page with HTTP 200
    http_response_code(200);
    renderDatabaseDiagnosticPage($dbName);
    exit;
}

/**
 * Auto-checks and populates schema if tables or new columns are missing,
 * with active self-healing for MySQL Error 1146 and Error 1932.
 */
function ensureDatabaseTablesExist($conn, $force = false) {
    if (!$conn) return;

    try {
        $driver = $conn->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'mysql') return;

        // Core required tables and their exact DDL
        $tables = [
            'admins' => "CREATE TABLE IF NOT EXISTS `admins` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `username` varchar(50) NOT NULL,
              `password` varchar(255) NOT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `username` (`username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'parking_facilities' => "CREATE TABLE IF NOT EXISTS `parking_facilities` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `name` varchar(150) NOT NULL,
              `address` varchar(255) NOT NULL,
              `area` varchar(100) NOT NULL,
              `latitude` decimal(10,8) NOT NULL,
              `longitude` decimal(11,8) NOT NULL,
              `payment_type` enum('free','paid') NOT NULL DEFAULT 'paid',
              `parking_fee` varchar(100) DEFAULT NULL,
              `vehicle_type` enum('car','motorcycle','both') NOT NULL DEFAULT 'both',
              `total_capacity` int(11) NOT NULL DEFAULT 50,
              `available_spaces` int(11) NOT NULL DEFAULT 20,
              `capacity_bike` int(11) NOT NULL DEFAULT 30,
              `available_bike` int(11) NOT NULL DEFAULT 12,
              `capacity_car` int(11) NOT NULL DEFAULT 20,
              `available_car` int(11) NOT NULL DEFAULT 8,
              `opening_time` time DEFAULT '07:00:00',
              `closing_time` time DEFAULT '21:00:00',
              `contact` varchar(50) DEFAULT NULL,
              `description` text DEFAULT NULL,
              `image` varchar(255) DEFAULT NULL,
              `status` enum('active','inactive') NOT NULL DEFAULT 'active',
              `last_verified` date NOT NULL,
              `last_spaces_update` datetime DEFAULT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_area` (`area`),
              KEY `idx_payment` (`payment_type`),
              KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'parking_reports' => "CREATE TABLE IF NOT EXISTS `parking_reports` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `parking_id` int(11) NOT NULL,
              `issue_type` varchar(100) NOT NULL,
              `message` text NOT NULL,
              `reporter_contact` varchar(100) DEFAULT NULL,
              `status` enum('pending','reviewed','resolved') NOT NULL DEFAULT 'pending',
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `parking_id` (`parking_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'facility_operators' => "CREATE TABLE IF NOT EXISTS `facility_operators` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `facility_id` int(11) NOT NULL,
              `username` varchar(60) NOT NULL,
              `password` varchar(255) NOT NULL,
              `operator_name` varchar(100) NOT NULL,
              `gate_name` varchar(100) NOT NULL DEFAULT 'Main Gate',
              `contact_number` varchar(30) DEFAULT NULL,
              `status` enum('active','inactive') NOT NULL DEFAULT 'active',
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `username` (`username`),
              KEY `facility_id` (`facility_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'parked_vehicles' => "CREATE TABLE IF NOT EXISTS `parked_vehicles` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `facility_id` int(11) NOT NULL,
              `ticket_number` varchar(50) NOT NULL,
              `vehicle_type` enum('car','bike') NOT NULL DEFAULT 'car',
              `plate_number` varchar(50) NOT NULL,
              `driver_phone` varchar(30) DEFAULT NULL,
              `entry_time` datetime DEFAULT CURRENT_TIMESTAMP,
              `exit_time` datetime DEFAULT NULL,
              `status` enum('parked','exited') NOT NULL DEFAULT 'parked',
              `operator_id` int(11) DEFAULT NULL,
              `fee_charged` decimal(8,2) DEFAULT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `facility_id` (`facility_id`),
              KEY `status` (`status`),
              KEY `plate_number` (`plate_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'parking_space_logs' => "CREATE TABLE IF NOT EXISTS `parking_space_logs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `facility_id` int(11) NOT NULL,
              `action_type` enum('entry','exit','manual_set') NOT NULL,
              `vehicle_type` enum('car','bike','both') NOT NULL DEFAULT 'both',
              `change_amount` int(11) NOT NULL DEFAULT 1,
              `available_before` int(11) NOT NULL,
              `available_after` int(11) NOT NULL,
              `note` varchar(255) DEFAULT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `facility_id` (`facility_id`),
              KEY `created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ];

        @$conn->exec("SET FOREIGN_KEY_CHECKS = 0");
        foreach ($tables as $tblName => $ddl) {
            $tableExists = false;
            if (!$force) {
                try {
                    $conn->query("SELECT 1 FROM `{$tblName}` LIMIT 1");
                    $tableExists = true;
                } catch (Throwable $chkErr) {
                    $tableExists = false;
                    if (strpos($chkErr->getMessage(), '1932') !== false || stripos($chkErr->getMessage(), "doesn't exist in engine") !== false) {
                        @$conn->exec("DROP TABLE IF EXISTS `{$tblName}`");
                    }
                }
            }

            if (!$tableExists || $force) {
                try {
                    $conn->exec($ddl);
                } catch (Throwable $createErr) {
                    @$conn->exec("DROP TABLE IF EXISTS `{$tblName}`");
                    try {
                        $conn->exec($ddl);
                    } catch (Throwable $createErr2) {}
                }
            }
        }
        @$conn->exec("SET FOREIGN_KEY_CHECKS = 1");

        // Check if sub-capacity columns exist, add if missing
        try {
            $cols = $conn->query("SHOW COLUMNS FROM parking_facilities LIKE 'available_bike'")->fetchAll();
            if (empty($cols)) {
                @$conn->exec("ALTER TABLE parking_facilities ADD COLUMN `available_bike` int(11) NOT NULL DEFAULT 12");
                @$conn->exec("ALTER TABLE parking_facilities ADD COLUMN `capacity_bike` int(11) NOT NULL DEFAULT 30");
                @$conn->exec("ALTER TABLE parking_facilities ADD COLUMN `available_car` int(11) NOT NULL DEFAULT 8");
                @$conn->exec("ALTER TABLE parking_facilities ADD COLUMN `capacity_car` int(11) NOT NULL DEFAULT 20");
                @$conn->exec("ALTER TABLE parking_facilities ADD COLUMN `last_spaces_update` datetime DEFAULT NULL");
            }
        } catch (Throwable $t) {}

        // Ensure at least default facilities exist
        try {
            $c = (int)$conn->query("SELECT COUNT(*) FROM parking_facilities")->fetchColumn();
            if ($c === 0) {
                seedEmbeddedData($conn);
            }
        } catch (Throwable $t) {}

        // Ensure admin account exists
        try {
            $adminCount = (int)$conn->query("SELECT COUNT(*) FROM admins")->fetchColumn();
            if ($adminCount === 0) {
                $adminHash = '$2y$10$FcYWiEB53kt68JdNVVs9S.bO//nIEhqh8VvSj6oHv9rYt6AQPElcS';
                $conn->exec("INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES (1, 'admin', '{$adminHash}', NOW())");
            }
        } catch (Throwable $t) {}

        // Ensure sample reports exist if empty
        try {
            $repCount = (int)$conn->query("SELECT COUNT(*) FROM parking_reports")->fetchColumn();
            if ($repCount === 0) {
                $conn->exec("INSERT INTO `parking_reports` (`id`, `parking_id`, `issue_type`, `message`, `reporter_contact`, `status`, `created_at`) VALUES
                (1, 3, 'Fee Discrepancy', 'The rate for four-wheelers was updated to Rs. 40/hr during weekend peak hours.', 'ramesh@example.com', 'pending', NOW()),
                (2, 1, 'Timings Verification', 'Closing time on public holidays extended up to 23:30.', 'sita@example.com', 'reviewed', NOW())");
            }
        } catch (Throwable $t) {}

    } catch (Throwable $e) {}
}

/**
 * Repairs corrupted or missing MySQL tables by dropping orphaned structures
 * and importing the full schema and default data using both dump and embedded SQL.
 */
function repairAndPopulateMysqlDatabase($conn) {
    global $dbName;
    try {
        @$conn->exec("SET FOREIGN_KEY_CHECKS = 0");
        @$conn->exec("DROP TABLE IF EXISTS `parking_space_logs`");
        @$conn->exec("DROP TABLE IF EXISTS `parked_vehicles`");
        @$conn->exec("DROP TABLE IF EXISTS `facility_operators`");
        @$conn->exec("DROP TABLE IF EXISTS `parking_reports`");
        @$conn->exec("DROP TABLE IF EXISTS `parking_facilities`");
        @$conn->exec("DROP TABLE IF EXISTS `admins`");
        @$conn->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Throwable $t) {}

    // First attempt: Import parking_locator.sql if present
    $sqlFile = dirname(__DIR__) . '/database/parking_locator.sql';
    $importedOk = false;
    if (file_exists($sqlFile)) {
        $importedOk = importSqlDumpFile($conn, $sqlFile);
    }

    // Verify if parking_facilities is now accessible
    $accessible = false;
    try {
        $conn->query("SELECT id FROM parking_facilities LIMIT 1");
        $accessible = true;
    } catch (Throwable $t) {
        $accessible = false;
    }

    // Second attempt: Execute self-contained embedded DDL & Seed if SQL file failed or was missing
    if (!$accessible) {
        createEmbeddedTables($conn);
        seedEmbeddedData($conn);

        try {
            $conn->query("SELECT id FROM parking_facilities LIMIT 1");
            $accessible = true;
        } catch (Throwable $t) {
            $accessible = false;
        }
    }

    // Third attempt: If severe XAMPP tablespace mismatch (Error 1932/1146), recreate database container
    if (!$accessible) {
        try {
            @$conn->exec("DROP DATABASE IF EXISTS `{$dbName}`");
            @$conn->exec("CREATE DATABASE `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            @$conn->exec("USE `{$dbName}`");
            createEmbeddedTables($conn);
            seedEmbeddedData($conn);
        } catch (Throwable $t2) {}
    }
}

/**
 * Creates all tables directly using embedded DDL (independent of external file presence)
 */
function createEmbeddedTables($conn) {
    try {
        @$conn->exec("SET FOREIGN_KEY_CHECKS = 0");

        $conn->exec("CREATE TABLE IF NOT EXISTS `admins` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `username` varchar(50) NOT NULL,
          `password` varchar(255) NOT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS `parking_facilities` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `name` varchar(150) NOT NULL,
          `address` varchar(255) NOT NULL,
          `area` varchar(100) NOT NULL,
          `latitude` decimal(10,8) NOT NULL,
          `longitude` decimal(11,8) NOT NULL,
          `payment_type` enum('free','paid') NOT NULL DEFAULT 'paid',
          `parking_fee` varchar(100) DEFAULT NULL,
          `vehicle_type` enum('car','motorcycle','both') NOT NULL DEFAULT 'both',
          `total_capacity` int(11) NOT NULL DEFAULT 50,
          `available_spaces` int(11) NOT NULL DEFAULT 20,
          `capacity_bike` int(11) NOT NULL DEFAULT 30,
          `available_bike` int(11) NOT NULL DEFAULT 12,
          `capacity_car` int(11) NOT NULL DEFAULT 20,
          `available_car` int(11) NOT NULL DEFAULT 8,
          `opening_time` time DEFAULT '07:00:00',
          `closing_time` time DEFAULT '21:00:00',
          `contact` varchar(50) DEFAULT NULL,
          `description` text DEFAULT NULL,
          `image` varchar(255) DEFAULT NULL,
          `status` enum('active','inactive') NOT NULL DEFAULT 'active',
          `last_verified` date NOT NULL,
          `last_spaces_update` datetime DEFAULT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime DEFAULT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_area` (`area`),
          KEY `idx_payment` (`payment_type`),
          KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS `parking_reports` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `parking_id` int(11) NOT NULL,
          `issue_type` varchar(100) NOT NULL,
          `message` text NOT NULL,
          `reporter_contact` varchar(100) DEFAULT NULL,
          `status` enum('pending','reviewed','resolved') NOT NULL DEFAULT 'pending',
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `parking_id` (`parking_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        createParkingSpaceLogsTable($conn);
        createFacilityOperatorsTable($conn);
        createParkedVehiclesTable($conn);

        @$conn->exec("SET FOREIGN_KEY_CHECKS = 1");
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function createFacilityOperatorsTable($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `facility_operators` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `facility_id` int(11) NOT NULL,
          `username` varchar(60) NOT NULL,
          `password` varchar(255) NOT NULL,
          `operator_name` varchar(100) NOT NULL,
          `gate_name` varchar(100) NOT NULL DEFAULT 'Main Gate',
          `contact_number` varchar(30) DEFAULT NULL,
          `status` enum('active','inactive') NOT NULL DEFAULT 'active',
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `username` (`username`),
          KEY `facility_id` (`facility_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $t) {}
}

function createParkedVehiclesTable($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `parked_vehicles` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `facility_id` int(11) NOT NULL,
          `ticket_number` varchar(50) NOT NULL,
          `vehicle_type` enum('car','bike') NOT NULL DEFAULT 'car',
          `plate_number` varchar(50) NOT NULL,
          `driver_phone` varchar(30) DEFAULT NULL,
          `entry_time` datetime DEFAULT CURRENT_TIMESTAMP,
          `exit_time` datetime DEFAULT NULL,
          `status` enum('parked','exited') NOT NULL DEFAULT 'parked',
          `operator_id` int(11) DEFAULT NULL,
          `fee_charged` decimal(8,2) DEFAULT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `facility_id` (`facility_id`),
          KEY `status` (`status`),
          KEY `plate_number` (`plate_number`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $t) {}
}

function createParkingSpaceLogsTable($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `parking_space_logs` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `facility_id` int(11) NOT NULL,
          `action_type` enum('entry','exit','manual_set') NOT NULL,
          `vehicle_type` enum('car','bike','both') NOT NULL DEFAULT 'both',
          `change_amount` int(11) NOT NULL DEFAULT 1,
          `available_before` int(11) NOT NULL,
          `available_after` int(11) NOT NULL,
          `note` varchar(255) DEFAULT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `facility_id` (`facility_id`),
          KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $t) {}
}

/**
 * Seeds default administrator, Kathmandu parking facilities, and operator accounts
 */
function seedEmbeddedData($conn) {
    try {
        // Seed default admin
        $adminHash = '$2y$10$FcYWiEB53kt68JdNVVs9S.bO//nIEhqh8VvSj6oHv9rYt6AQPElcS'; // password: admin123
        $conn->exec("INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
        (1, 'admin', '{$adminHash}', NOW())
        ON DUPLICATE KEY UPDATE `username` = `username`");

        // Seed 15 Kathmandu Verified Parking Locations
        $conn->exec("INSERT INTO `parking_facilities` (`id`, `name`, `address`, `area`, `latitude`, `longitude`, `payment_type`, `parking_fee`, `vehicle_type`, `total_capacity`, `available_spaces`, `capacity_bike`, `available_bike`, `capacity_car`, `available_car`, `opening_time`, `closing_time`, `contact`, `description`, `image`, `status`, `last_verified`, `created_at`) VALUES
        (1, 'Chhaya Center Underground Parking', 'Amrit Marg, Thamel', 'Thamel', 27.71490000, 85.31220000, 'paid', 'Rs. 50/hr (Car), Rs. 25/hr (Bike)', 'both', 120, 38, 80, 26, 40, 12, '06:00:00', '23:00:00', '01-4256789', 'Multi-level basement parking with security personnel, lighting, and CCTV monitoring. Convenient for visitors to central Thamel and Chhaya Center shopping complex.', 'chhaya_center.jpg', 'active', '2026-09-01', NOW()),
        (2, 'Thamel Marg Open Parking Area', 'Thamel Marg, Near Kathmandu Guest House', 'Thamel', 27.71610000, 85.31050000, 'paid', 'Rs. 25/hr (Bike)', 'motorcycle', 60, 14, 60, 14, 0, 0, '07:00:00', '22:00:00', '9841234567', 'Designated outdoor two-wheeler parking lot managed by local ward committee for tourist area visitors.', NULL, 'active', '2026-08-28', NOW()),
        (3, 'Dharahara Underground Smart Parking', 'Khichapokhari, New Road', 'New Road', 27.70060000, 85.31220000, 'paid', 'Rs. 40/hr (Car), Rs. 20/hr (Bike)', 'both', 250, 95, 180, 70, 70, 25, '06:00:00', '22:00:00', '01-4221144', 'Spacious modern multi-level underground parking facility constructed near reconstructed Dharahara with dedicated lanes for two-wheelers and four-wheelers.', 'dharahara_parking.jpg', 'active', '2026-09-04', NOW()),
        (4, 'Khichapokhari Municipal Bike Stand', 'Khichapokhari Marg', 'New Road', 27.70280000, 85.31170000, 'paid', 'Rs. 20/hr', 'motorcycle', 80, 9, 80, 9, 0, 0, '08:00:00', '20:30:00', NULL, 'Open municipal motorcycle stand located within walking distance of Bishal Bazar and New Road gate.', NULL, 'active', '2026-09-02', NOW()),
        (5, 'Baneshwor Complex Customer Parking', 'New Baneshwor Chowk', 'Baneshwor', 27.69180000, 85.34210000, 'free', 'Free for customers', 'both', 50, 18, 35, 14, 15, 4, '08:00:00', '21:00:00', '01-4498877', 'Ground level dedicated customer parking lot situated behind commercial offices and banks at Baneshwor junction.', NULL, 'active', '2026-08-20', NOW()),
        (6, 'Eyeplex Mall Basement Parking', 'Main Road, New Baneshwor', 'Baneshwor', 27.69020000, 85.33750000, 'paid', 'Rs. 50/hr (Car), Rs. 25/hr (Bike)', 'both', 90, 27, 60, 19, 30, 8, '08:30:00', '22:30:00', '01-4471234', 'Covered underground parking for moviegoers and commercial shoppers with paved ramps and guard assistance.', 'eyeplex_mall.jpg', 'active', '2026-09-05', NOW()),
        (7, 'Putalisadak Commercial Complex Parking', 'Putalisadak Main Road', 'Putalisadak', 27.70580000, 85.32160000, 'paid', 'Rs. 40/hr (Car), Rs. 20/hr (Bike)', 'both', 45, 6, 30, 4, 15, 2, '07:30:00', '20:00:00', '9851098765', 'Off-street parking lot serving educational consultancies, computer hardware stores, and offices along Putalisadak corridor.', NULL, 'active', '2026-08-15', NOW()),
        (8, 'City Center Multi-Story Parking', 'Kamalpokhari, Near Putalisadak', 'Putalisadak', 27.70880000, 85.32430000, 'paid', 'Rs. 50/hr (Car), Rs. 25/hr (Bike)', 'both', 150, 52, 100, 36, 50, 16, '09:00:00', '22:00:00', '01-4011555', 'Covered multi-level parking complex inside City Center shopping mall with elevator access and automated barrier gates.', 'city_center.jpg', 'active', '2026-09-03', NOW()),
        (9, 'Kalanki Underpass Roadside Parking Bay', 'Kalanki Chowk West', 'Kalanki', 27.69370000, 85.28180000, 'free', 'Free public bay', 'both', 30, 0, 20, 0, 10, 0, '06:00:00', '20:00:00', NULL, 'Designated public roadside parking bay designated by traffic police near Kalanki junction for short halts.', NULL, 'active', '2026-08-10', NOW()),
        (10, 'Makalu Complex Parking', 'Ring Road, Kalanki', 'Kalanki', 27.69520000, 85.28340000, 'paid', 'Rs. 30/hr (Car), Rs. 15/hr (Bike)', 'both', 40, 15, 25, 10, 15, 5, '07:00:00', '21:00:00', '9803123456', 'Paved commercial ground parking facility suitable for commuter vehicles and local shoppers.', NULL, 'active', '2026-08-30', NOW()),
        (11, 'Labim Mall Underground Parking', 'Pulchowk, Lalitpur', 'Patan', 27.67780000, 85.31680000, 'paid', 'Rs. 60/hr (Car), Rs. 30/hr (Bike)', 'both', 180, 64, 120, 45, 60, 19, '08:00:00', '23:00:00', '01-5536789', 'Modern double-level basement facility with digital ticket validation, well-marked bays, and direct elevator access to mall floors.', 'labim_mall.jpg', 'active', '2026-09-05', NOW()),
        (12, 'Mangal Bazar Heritage Parking Lot', 'Patan Durbar Square West', 'Patan', 27.67290000, 85.32450000, 'paid', 'Rs. 25/hr (Bike), Rs. 50/hr (Car)', 'both', 70, 11, 50, 8, 20, 3, '07:00:00', '20:00:00', '01-5522334', 'Designated municipal vehicle parking lot for visitors to Patan Durbar Square and surrounding handicraft markets.', NULL, 'active', '2026-09-02', NOW()),
        (13, 'Bhatbhateni Maharajgunj Parking', 'Narayan Gopal Chowk, Maharajgunj', 'Maharajgunj', 27.73620000, 85.33120000, 'free', 'Free with store purchase', 'both', 110, 42, 70, 28, 40, 14, '07:30:00', '21:30:00', '01-4720123', 'Dedicated multi-story and ground customer parking with trolley bays and attendant assistance.', 'bhatbhateni_parking.jpg', 'active', '2026-09-01', NOW()),
        (14, 'TUTH Hospital Visitor Parking', 'Teaching Hospital Gate, Maharajgunj', 'Maharajgunj', 27.73480000, 85.33010000, 'paid', 'Rs. 20/hr (Bike), Rs. 40/hr (Car)', 'both', 100, 16, 65, 11, 35, 5, '00:00:00', '23:59:59', '01-4412303', 'Round-the-clock hospital visitor parking lot with paved sections for emergency vehicles, staff, and patient visitors.', NULL, 'active', '2026-08-25', NOW()),
        (15, 'Basantapur Public Scooter Stand', 'Ganga Path, Basantapur', 'Kathmandu Durbar Square', 27.70320000, 85.30890000, 'paid', 'Rs. 20/hr', 'motorcycle', 85, 3, 85, 3, 0, 0, '07:00:00', '21:00:00', NULL, 'Open air motorcycle and scooter parking space adjacent to ancient Durbar Square heritage perimeter.', NULL, 'active', '2026-09-04', NOW())
        ON DUPLICATE KEY UPDATE `name` = `name`");

        // Seed default facility operator accounts
        $opPass = '$2y$10$1oHqoDWslHgtrbsT16vvHuuR2oWuKYHwHaOOOftjT.f7Fil0sgJeq'; // password: gate123
        $conn->exec("INSERT INTO `facility_operators` (`id`, `facility_id`, `username`, `password`, `operator_name`, `gate_name`, `contact_number`, `status`, `created_at`) VALUES
        (1, 1, 'operator_chhaya', '{$opPass}', 'Ramesh Thapa', 'Chhaya Barrier Gate 1', '9841000001', 'active', NOW()),
        (2, 2, 'operator_thamel', '{$opPass}', 'Bikash Shrestha', 'Thamel Entry Booth', '9841000002', 'active', NOW()),
        (3, 3, 'operator_dharahara', '{$opPass}', 'Sunil Maharjan', 'East Barrier Gate #1', '9841000003', 'active', NOW()),
        (4, 4, 'operator_khicha', '{$opPass}', 'Prakash Lama', 'Khichapokhari Stand Booth', '9841000004', 'active', NOW()),
        (5, 5, 'operator_baneshwor', '{$opPass}', 'Anil Karki', 'Baneshwor Main Gate', '9841000005', 'active', NOW()),
        (6, 6, 'operator_eyeplex', '{$opPass}', 'Dhiraj Adhikari', 'Basement Ramp Gate', '9841000006', 'active', NOW()),
        (7, 7, 'operator_putalisadak', '{$opPass}', 'Dipen Tamang', 'Putalisadak Gate', '9841000007', 'active', NOW()),
        (8, 8, 'operator_citycenter', '{$opPass}', 'Sabin Joshi', 'Multi-Story Barrier #1', '9841000008', 'active', NOW()),
        (9, 9, 'operator_kalanki', '{$opPass}', 'Nabin Pokharel', 'Kalanki Ward Attendant', '9841000009', 'active', NOW()),
        (10, 10, 'operator_makalu', '{$opPass}', 'Santosh Rai', 'Makalu Complex Gate', '9841000010', 'active', NOW()),
        (11, 11, 'operator_labim', '{$opPass}', 'Subash Shrestha', 'Labim Basement Gate #1', '9841000011', 'active', NOW()),
        (12, 12, 'operator_mangal', '{$opPass}', 'Ashok Dangol', 'Patan Heritage Booth', '9841000012', 'active', NOW()),
        (13, 13, 'operator_bhatbhateni', '{$opPass}', 'Kiran Giri', 'Bhatbhateni North Gate', '9841000013', 'active', NOW()),
        (14, 14, 'operator_tuth', '{$opPass}', 'Manoj Chaudhary', 'Emergency Visitor Barrier', '9841000014', 'active', NOW()),
        (15, 15, 'operator_basantapur', '{$opPass}', 'Raju Shakya', 'Ganga Path Stand Booth', '9841000015', 'active', NOW())
        ON DUPLICATE KEY UPDATE `operator_name` = `operator_name`");

        // Seed initial gate logs
        $conn->exec("INSERT INTO `parking_space_logs` (`id`, `facility_id`, `action_type`, `vehicle_type`, `change_amount`, `available_before`, `available_after`, `note`, `created_at`) VALUES
        (1, 1, 'entry', 'car', -1, 39, 38, 'Vehicle BA 02 CHA 1190 checked in at Barrier Gate #1', NOW() - INTERVAL 12 MINUTE),
        (2, 3, 'exit', 'bike', 1, 94, 95, 'Vehicle Pradesh 3-02-001 PA 4401 checked out at East Gate', NOW() - INTERVAL 5 MINUTE),
        (3, 11, 'entry', 'car', -1, 65, 64, 'Vehicle BA 01 JA 5510 checked in at Basement Level 1 Gate', NOW() - INTERVAL 2 MINUTE)
        ON DUPLICATE KEY UPDATE `note` = `note`");

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Imports SQL dump statements safely
 */
function importSqlDumpFile($conn, $filePath, $filterKeywords = []) {
    if (!file_exists($filePath)) return false;
    $content = file_get_contents($filePath);
    if ($content === false || trim($content) === '') return false;

    // Remove block comments /* ... */
    $cleaned = preg_replace('!/\*.*?\*/!s', '', $content);
    // Remove single line comments -- ...
    $cleaned = preg_replace('/--[^\r\n]*/', '', $cleaned);

    // Split on semicolons that terminate statements
    $statements = preg_split('/;(?:\s*[\r\n]+|$)/', $cleaned);

    @$conn->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if (empty($stmt)) continue;
        if (stripos($stmt, 'CREATE DATABASE') === 0 || stripos($stmt, 'USE ') === 0) continue;
        if (!empty($filterKeywords)) {
            $matches = false;
            foreach ($filterKeywords as $kw) {
                if (stripos($stmt, $kw) !== false) {
                    $matches = true;
                    break;
                }
            }
            if (!$matches) continue;
        }
        try {
            $conn->exec($stmt);
        } catch (Throwable $t) {}
    }
    @$conn->exec("SET FOREIGN_KEY_CHECKS = 1");
    return true;
}

/**
 * Renders a user-friendly XAMPP troubleshooting guide instead of a blank 500 error
 */
function renderDatabaseDiagnosticPage($dbName) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Setup Required | Parking Locator</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center min-vh-100 py-5">
        <div class="container" style="max-width: 650px;">
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-warning bg-opacity-25 border-bottom border-warning border-opacity-25 p-4 text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-white text-warning shadow-sm mb-3">
                        <i class="bi bi-database-exclamation fs-1"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-1">MySQL Database Connection Needed</h4>
                    <p class="text-secondary small mb-0">Project: Parking Information and Locator System (Kathmandu)</p>
                </div>
                <div class="card-body p-4 p-md-5">
                    <p class="text-secondary mb-4">
                        The application could not establish a connection to your MySQL service on <code>localhost:3306</code>.
                        If you are using <strong>XAMPP</strong> on Windows or Mac, please follow these quick steps:
                    </p>

                    <div class="d-flex flex-column gap-3 mb-4">
                        <div class="d-flex align-items-start gap-3 p-3 bg-light rounded-3 border">
                            <span class="badge bg-primary text-white rounded-circle p-2 px-2.5">1</span>
                            <div>
                                <strong class="d-block text-dark">Open XAMPP Control Panel</strong>
                                <span class="text-muted small">Launch the XAMPP application from your Desktop or Start Menu.</span>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3 p-3 bg-light rounded-3 border">
                            <span class="badge bg-primary text-white rounded-circle p-2 px-2.5">2</span>
                            <div>
                                <strong class="d-block text-dark">Start MySQL Module</strong>
                                <span class="text-muted small">In the <strong>MySQL</strong> row, click the <strong>Start</strong> button. Make sure the status turns green.</span>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3 p-3 bg-light rounded-3 border">
                            <span class="badge bg-primary text-white rounded-circle p-2 px-2.5">3</span>
                            <div>
                                <strong class="d-block text-dark">Import Database (Auto or phpMyAdmin)</strong>
                                <span class="text-muted small">
                                    The system will automatically create <code><?php echo htmlspecialchars($dbName); ?></code> upon page refresh. Alternatively, open <a href="http://localhost/phpmyadmin/" target="_blank">phpMyAdmin</a> and import <code>database/parking_locator.sql</code>.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="text-center pt-2">
                        <button onclick="window.location.reload();" class="btn btn-primary px-4 py-2 fw-semibold">
                            <i class="bi bi-arrow-clockwise me-1"></i> Refresh & Connect Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}

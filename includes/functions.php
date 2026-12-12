<?php
require_once dirname(__DIR__) . '/config/database.php';

if (!function_exists('handleMissingTableException')) {
    function handleMissingTableException($db, Throwable $e) {
        $msg = $e->getMessage();
        if (strpos($msg, '1146') !== false || strpos($msg, '1932') !== false || strpos($msg, '42S02') !== false || stripos($msg, "doesn't exist") !== false) {
            if (function_exists('ensureDatabaseTablesExist')) {
                ensureDatabaseTablesExist($db, true);
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('e')) {
    function e($data) {
        if (is_array($data)) {
            return array_map('e', $data);
        }
        return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('getActiveAdminToken')) {
    function getActiveAdminToken() {
        if (!empty($_SESSION['admin_token'])) {
            return $_SESSION['admin_token'];
        }
        if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
            $_SESSION['admin_token'] = bin2hex(random_bytes(16));
            return $_SESSION['admin_token'];
        }
        return '';
    }
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function getBaseUrl() {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($scriptName));
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '';
    }

    $dir = preg_replace('#/(admin|api|operator)(/.*)?$#i', '', $dir);
    $normalized = '/' . trim($dir, '/');
    return $normalized === '/' ? '' : $normalized;
}

function formatTime($timeString) {
    if (empty($timeString)) {
        return 'Not specified';
    }
    $timestamp = strtotime($timeString);
    if (!$timestamp) {
        return $timeString;
    }
    return date('g:i A', $timestamp);
}

function formatDate($dateString) {
    if (empty($dateString)) {
        return 'Not specified';
    }
    $timestamp = strtotime($dateString);
    if (!$timestamp) {
        return $dateString;
    }
    return date('j F Y', $timestamp);
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $meters = $earthRadius * $c;

    if ($meters < 1000) {
        $formatted = round($meters) . ' m away';
    } else {
        $km = round($meters / 1000, 1);
        $formatted = $km . ' km away';
    }

    return [
        'meters' => round($meters),
        'formatted' => $formatted
    ];
}

function getKathmanduLandmarks() {
    return [
        'thamel' => [
            'name' => 'Thamel',
            'latitude' => 27.7154,
            'longitude' => 85.3123
        ],
        'new road' => [
            'name' => 'New Road',
            'latitude' => 27.7025,
            'longitude' => 85.3120
        ],
        'baneshwor' => [
            'name' => 'New Baneshwor',
            'latitude' => 27.6915,
            'longitude' => 85.3420
        ],
        'putalisadak' => [
            'name' => 'Putalisadak',
            'latitude' => 27.7060,
            'longitude' => 85.3215
        ],
        'kalanki' => [
            'name' => 'Kalanki',
            'latitude' => 27.6935,
            'longitude' => 85.2815
        ],
        'patan' => [
            'name' => 'Patan Durbar Square',
            'latitude' => 27.6744,
            'longitude' => 85.3248
        ],
        'maharajgunj' => [
            'name' => 'Maharajgunj',
            'latitude' => 27.7350,
            'longitude' => 85.3310
        ],
        'kathmandu durbar square' => [
            'name' => 'Kathmandu Durbar Square',
            'latitude' => 27.7042,
            'longitude' => 85.3072
        ],
        'basantapur' => [
            'name' => 'Basantapur',
            'latitude' => 27.7035,
            'longitude' => 85.3085
        ],
        'pulchowk' => [
            'name' => 'Pulchowk',
            'latitude' => 27.6780,
            'longitude' => 85.3170
        ],
        'kamalpokhari' => [
            'name' => 'Kamalpokhari',
            'latitude' => 27.7090,
            'longitude' => 85.3245
        ],
        'durbarmarg' => [
            'name' => 'Durbar Marg',
            'latitude' => 27.7115,
            'longitude' => 85.3175
        ],
        'koteshwor' => [
            'name' => 'Koteshwor',
            'latitude' => 27.6775,
            'longitude' => 85.3485
        ],
        'chabahil' => [
            'name' => 'Chabahil',
            'latitude' => 27.7170,
            'longitude' => 85.3460
        ]
    ];
}

function resolveDestinationCoordinates($query) {
    $cleaned = strtolower(trim($query));
    $landmarks = getKathmanduLandmarks();

    foreach ($landmarks as $key => $data) {
        if (strpos($cleaned, $key) !== false || strpos($key, $cleaned) !== false) {
            return [
                'name' => $data['name'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude']
            ];
        }
    }

    $db = getDbConnection();
    try {
        $stmt = $db->prepare("SELECT name, area, latitude, longitude FROM parking_facilities WHERE status = 'active' AND (LOWER(area) LIKE :q OR LOWER(name) LIKE :q OR LOWER(address) LIKE :q) LIMIT 1");
        $stmt->execute([':q' => '%' . $cleaned . '%']);
        $facility = $stmt->fetch();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare("SELECT name, area, latitude, longitude FROM parking_facilities WHERE status = 'active' AND (LOWER(area) LIKE :q OR LOWER(name) LIKE :q OR LOWER(address) LIKE :q) LIMIT 1");
                $stmt->execute([':q' => '%' . $cleaned . '%']);
                $facility = $stmt->fetch();
            } catch (Throwable $e2) {
                $facility = null;
            }
        } else {
            $facility = null;
        }
    }

    if ($facility) {
        return [
            'name' => $facility['area'],
            'latitude' => (float)$facility['latitude'],
            'longitude' => (float)$facility['longitude']
        ];
    }

    return null;
}

function getParkingById($id) {
    $db = getDbConnection();
    try {
        $stmt = $db->prepare("SELECT * FROM parking_facilities WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare("SELECT * FROM parking_facilities WHERE id = ?");
                $stmt->execute([(int)$id]);
                return $stmt->fetch();
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function getActiveParking($filters = []) {
    $db = getDbConnection();
    $sql = "SELECT * FROM parking_facilities WHERE status = 'active'";
    $params = [];

    if (!empty($filters['payment_type']) && $filters['payment_type'] !== 'all') {
        $sql .= " AND payment_type = :payment";
        $params[':payment'] = $filters['payment_type'];
    }

    if (!empty($filters['vehicle_type']) && $filters['vehicle_type'] !== 'all') {
        if ($filters['vehicle_type'] === 'car') {
            $sql .= " AND (vehicle_type = 'car' OR vehicle_type = 'both')";
        } elseif ($filters['vehicle_type'] === 'motorcycle') {
            $sql .= " AND (vehicle_type = 'motorcycle' OR vehicle_type = 'both')";
        } elseif ($filters['vehicle_type'] === 'both') {
            $sql .= " AND vehicle_type = 'both'";
        }
    }

    if (!empty($filters['area'])) {
        $sql .= " AND area = :area";
        $params[':area'] = $filters['area'];
    }

    if (!empty($filters['search'])) {
        $sql .= " AND (name LIKE :s OR address LIKE :s OR area LIKE :s)";
        $params[':s'] = '%' . $filters['search'] . '%';
    }

    $sort = $filters['sort'] ?? 'name_asc';
    if ($sort === 'fee_asc') {
        $sql .= " ORDER BY payment_type ASC, name ASC";
    } elseif ($sort === 'fee_desc') {
        $sql .= " ORDER BY payment_type DESC, name ASC";
    } elseif ($sort === 'latest') {
        $sql .= " ORDER BY last_verified DESC, id DESC";
    } else {
        $sql .= " ORDER BY area ASC, name ASC";
    }

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (Throwable $e2) {
                return [];
            }
        }
        return [];
    }
}

function getAllActiveParking($filters = []) {
    return getActiveParking($filters);
}

function getNearbyParking($destLat, $destLon, $filters = []) {
    $facilities = getActiveParking($filters);
    $results = [];

    foreach ($facilities as $facility) {
        $distanceInfo = calculateDistance(
            $destLat,
            $destLon,
            (float)$facility['latitude'],
            (float)$facility['longitude']
        );

        $facility['distance_meters'] = $distanceInfo['meters'];
        $facility['distance_formatted'] = $distanceInfo['formatted'];
        $results[] = $facility;
    }

    $sort = $filters['sort'] ?? 'nearest';
    if ($sort === 'farthest') {
        usort($results, function($a, $b) {
            return $b['distance_meters'] <=> $a['distance_meters'];
        });
    } elseif ($sort === 'fee_asc') {
        usort($results, function($a, $b) {
            if ($a['payment_type'] === 'free' && $b['payment_type'] !== 'free') return -1;
            if ($a['payment_type'] !== 'free' && $b['payment_type'] === 'free') return 1;
            return $a['distance_meters'] <=> $b['distance_meters'];
        });
    } elseif ($sort === 'fee_desc') {
        usort($results, function($a, $b) {
            if ($a['payment_type'] === 'paid' && $b['payment_type'] !== 'paid') return -1;
            if ($a['payment_type'] !== 'paid' && $b['payment_type'] === 'paid') return 1;
            return $a['distance_meters'] <=> $b['distance_meters'];
        });
    } else {
        usort($results, function($a, $b) {
            return $a['distance_meters'] <=> $b['distance_meters'];
        });
    }

    return $results;
}

function getParkingAreas() {
    $db = getDbConnection();
    $sql = "SELECT area, COUNT(*) as total_facilities,
            SUM(CASE WHEN payment_type = 'free' THEN 1 ELSE 0 END) as free_count,
            SUM(CASE WHEN payment_type = 'paid' THEN 1 ELSE 0 END) as paid_count
            FROM parking_facilities
            WHERE status = 'active'
            GROUP BY area
            ORDER BY area ASC";
    try {
        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->query($sql);
                return $stmt->fetchAll();
            } catch (Throwable $retryErr) {}
        }
        return [];
    }
}

function getAllParkingAdmin($search = '', $area = '', $status = '') {
    $db = getDbConnection();
    $sql = "SELECT * FROM parking_facilities WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (name LIKE :s OR address LIKE :s OR area LIKE :s)";
        $params[':s'] = '%' . $search . '%';
    }

    if (!empty($area)) {
        $sql .= " AND area = :area";
        $params[':area'] = $area;
    }

    if (!empty($status)) {
        $sql .= " AND status = :status";
        $params[':status'] = $status;
    }

    $sql .= " ORDER BY id DESC";
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (Throwable $e2) {}
        }
        return [];
    }
}

if (!function_exists('getAllParkingForAdmin')) {
    function getAllParkingForAdmin($search = '', $area = '', $status = '') {
        return getAllParkingAdmin($search, $area, $status);
    }
}

function getAdminStatistics() {
    $db = getDbConnection();

    try {
        $total = (int)$db->query("SELECT COUNT(*) FROM parking_facilities")->fetchColumn();
        $free = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE payment_type = 'free'")->fetchColumn();
        $paid = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE payment_type = 'paid'")->fetchColumn();
        $active = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE status = 'active'")->fetchColumn();
        $reports = (int)$db->query("SELECT COUNT(*) FROM parking_reports WHERE status = 'pending'")->fetchColumn();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $total = (int)$db->query("SELECT COUNT(*) FROM parking_facilities")->fetchColumn();
                $free = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE payment_type = 'free'")->fetchColumn();
                $paid = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE payment_type = 'paid'")->fetchColumn();
                $active = (int)$db->query("SELECT COUNT(*) FROM parking_facilities WHERE status = 'active'")->fetchColumn();
                $reports = (int)$db->query("SELECT COUNT(*) FROM parking_reports WHERE status = 'pending'")->fetchColumn();
            } catch (Throwable $e2) {
                return ['total' => 0, 'free' => 0, 'paid' => 0, 'active' => 0, 'pending_reports' => 0];
            }
        } else {
            return ['total' => 0, 'free' => 0, 'paid' => 0, 'active' => 0, 'pending_reports' => 0];
        }
    }

    return [
        'total' => $total,
        'free' => $free,
        'paid' => $paid,
        'active' => $active,
        'pending_reports' => $reports
    ];
}

function createParking($data) {
    $db = getDbConnection();
    $sql = "INSERT INTO parking_facilities
            (name, address, area, latitude, longitude, payment_type, parking_fee, vehicle_type, total_capacity, available_spaces, capacity_bike, available_bike, capacity_car, available_car, opening_time, closing_time, contact, description, image, status, last_verified, created_at)
            VALUES (:name, :address, :area, :latitude, :longitude, :payment_type, :parking_fee, :vehicle_type, :total_capacity, :available_spaces, :capacity_bike, :available_bike, :capacity_car, :available_car, :opening_time, :closing_time, :contact, :description, :image, :status, :last_verified, datetime('now'))";

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $sql = str_replace("datetime('now')", "NOW()", $sql);
    }

    $capBike = isset($data['capacity_bike']) ? (int)$data['capacity_bike'] : 30;
    $availBike = isset($data['available_bike']) ? (int)$data['available_bike'] : min(12, $capBike);
    $capCar = isset($data['capacity_car']) ? (int)$data['capacity_car'] : 20;
    $availCar = isset($data['available_car']) ? (int)$data['available_car'] : min(8, $capCar);
    $totalCap = isset($data['total_capacity']) ? (int)$data['total_capacity'] : ($capBike + $capCar);
    $availSpaces = isset($data['available_spaces']) ? (int)$data['available_spaces'] : ($availBike + $availCar);

    try {
        $stmt = $db->prepare($sql);
        $res = $stmt->execute([
            ':name' => $data['name'],
            ':address' => $data['address'],
            ':area' => $data['area'],
            ':latitude' => $data['latitude'],
            ':longitude' => $data['longitude'],
            ':payment_type' => $data['payment_type'],
            ':parking_fee' => $data['parking_fee'] ?? null,
            ':vehicle_type' => $data['vehicle_type'],
            ':total_capacity' => $totalCap,
            ':available_spaces' => $availSpaces,
            ':capacity_bike' => $capBike,
            ':available_bike' => $availBike,
            ':capacity_car' => $capCar,
            ':available_car' => $availCar,
            ':opening_time' => $data['opening_time'] ?? '07:00:00',
            ':closing_time' => $data['closing_time'] ?? '21:00:00',
            ':contact' => $data['contact'] ?? null,
            ':description' => $data['description'] ?? null,
            ':image' => $data['image'] ?? null,
            ':status' => $data['status'] ?? 'active',
            ':last_verified' => $data['last_verified']
        ]);
        if ($res) {
            return (int)$db->lastInsertId();
        }
        return false;
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                $res = $stmt->execute([
                    ':name' => $data['name'],
                    ':address' => $data['address'],
                    ':area' => $data['area'],
                    ':latitude' => $data['latitude'],
                    ':longitude' => $data['longitude'],
                    ':payment_type' => $data['payment_type'],
                    ':parking_fee' => $data['parking_fee'] ?? null,
                    ':vehicle_type' => $data['vehicle_type'],
                    ':total_capacity' => $totalCap,
                    ':available_spaces' => $availSpaces,
                    ':capacity_bike' => $capBike,
                    ':available_bike' => $availBike,
                    ':capacity_car' => $capCar,
                    ':available_car' => $availCar,
                    ':opening_time' => $data['opening_time'] ?? '07:00:00',
                    ':closing_time' => $data['closing_time'] ?? '21:00:00',
                    ':contact' => $data['contact'] ?? null,
                    ':description' => $data['description'] ?? null,
                    ':image' => $data['image'] ?? null,
                    ':status' => $data['status'] ?? 'active',
                    ':last_verified' => $data['last_verified']
                ]);
                if ($res) {
                    return (int)$db->lastInsertId();
                }
                return false;
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function updateParking($id, $data) {
    $db = getDbConnection();
    $sql = "UPDATE parking_facilities SET
            name = :name,
            address = :address,
            area = :area,
            latitude = :latitude,
            longitude = :longitude,
            payment_type = :payment_type,
            parking_fee = :parking_fee,
            vehicle_type = :vehicle_type,
            total_capacity = :total_capacity,
            available_spaces = :available_spaces,
            capacity_bike = :capacity_bike,
            available_bike = :available_bike,
            capacity_car = :capacity_car,
            available_car = :available_car,
            opening_time = :opening_time,
            closing_time = :closing_time,
            contact = :contact,
            description = :description,
            image = :image,
            status = :status,
            last_verified = :last_verified";

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $sql .= ", updated_at = NOW() WHERE id = :id";
    } else {
        $sql .= ", updated_at = datetime('now') WHERE id = :id";
    }

    $capBike = isset($data['capacity_bike']) ? (int)$data['capacity_bike'] : 30;
    $availBike = isset($data['available_bike']) ? (int)$data['available_bike'] : 12;
    $capCar = isset($data['capacity_car']) ? (int)$data['capacity_car'] : 20;
    $availCar = isset($data['available_car']) ? (int)$data['available_car'] : 8;
    $totalCap = isset($data['total_capacity']) ? (int)$data['total_capacity'] : ($capBike + $capCar);
    $availSpaces = isset($data['available_spaces']) ? (int)$data['available_spaces'] : ($availBike + $availCar);

    $params = [
        ':id' => (int)$id,
        ':name' => $data['name'],
        ':address' => $data['address'],
        ':area' => $data['area'],
        ':latitude' => $data['latitude'],
        ':longitude' => $data['longitude'],
        ':payment_type' => $data['payment_type'],
        ':parking_fee' => $data['parking_fee'] ?? null,
        ':vehicle_type' => $data['vehicle_type'],
        ':total_capacity' => $totalCap,
        ':available_spaces' => $availSpaces,
        ':capacity_bike' => $capBike,
        ':available_bike' => $availBike,
        ':capacity_car' => $capCar,
        ':available_car' => $availCar,
        ':opening_time' => $data['opening_time'],
        ':closing_time' => $data['closing_time'],
        ':contact' => $data['contact'] ?? null,
        ':description' => $data['description'] ?? null,
        ':image' => $data['image'] ?? null,
        ':status' => $data['status'],
        ':last_verified' => $data['last_verified']
    ];

    try {
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                return $stmt->execute($params);
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function deleteParking($id) {
    $db = getDbConnection();
    $existing = getParkingById($id);
    if ($existing && !empty($existing['image'])) {
        $imagePath = dirname(__DIR__) . '/uploads/parking/' . $existing['image'];
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }
    }
    try {
        $stmt = $db->prepare("DELETE FROM parking_facilities WHERE id = ?");
        return $stmt->execute([(int)$id]);
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare("DELETE FROM parking_facilities WHERE id = ?");
                return $stmt->execute([(int)$id]);
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function createReport($parkingId, $issueType, $message, $contact = '') {
    $db = getDbConnection();
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $timeFunc = ($driver === 'mysql') ? 'NOW()' : "datetime('now')";
    $sql = "INSERT INTO parking_reports (parking_id, issue_type, message, reporter_contact, status, created_at) VALUES (?, ?, ?, ?, 'pending', {$timeFunc})";
    try {
        $stmt = $db->prepare($sql);
        return $stmt->execute([(int)$parkingId, $issueType, $message, $contact]);
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                return $stmt->execute([(int)$parkingId, $issueType, $message, $contact]);
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function getAllReports($status = '') {
    $db = getDbConnection();
    $sql = "SELECT r.*, p.name as parking_name, p.area as parking_area
            FROM parking_reports r
            LEFT JOIN parking_facilities p ON r.parking_id = p.id";
    $params = [];
    if (!empty($status)) {
        $sql .= " WHERE r.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY r.id DESC";
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (Throwable $e2) {}
        }
        return [];
    }
}

function updateReportStatus($reportId, $status) {
    $db = getDbConnection();
    try {
        $stmt = $db->prepare("UPDATE parking_reports SET status = ? WHERE id = ?");
        return $stmt->execute([$status, (int)$reportId]);
    } catch (Throwable $e) {
        if (handleMissingTableException($db, $e)) {
            try {
                $stmt = $db->prepare("UPDATE parking_reports SET status = ? WHERE id = ?");
                return $stmt->execute([$status, (int)$reportId]);
            } catch (Throwable $e2) {}
        }
        return false;
    }
}

function formatRealtimeSpacesData($facility) {
    $totalCapacity = (int)($facility['total_capacity'] ?? 50);
    $availableSpaces = (int)($facility['available_spaces'] ?? 20);
    $capacityBike = (int)($facility['capacity_bike'] ?? 30);
    $availableBike = (int)($facility['available_bike'] ?? 12);
    $capacityCar = (int)($facility['capacity_car'] ?? 20);
    $availableCar = (int)($facility['available_car'] ?? 8);

    $availableSpaces = max(0, min($totalCapacity, $availableSpaces));
    $availableBike = max(0, min($capacityBike, $availableBike));
    $availableCar = max(0, min($capacityCar, $availableCar));

    $occupied = max(0, $totalCapacity - $availableSpaces);
    $occupancyPercent = ($totalCapacity > 0) ? round(($occupied / $totalCapacity) * 100) : 0;

    if ($availableSpaces <= 0) {
        $statusLevel = 'full';
        $statusText = 'FULL (0 Spots)';
        $badgeClass = 'bg-danger';
        $textColor = 'text-danger';
        $markerColor = '#dc3545';
    } elseif ($availableSpaces <= max(3, round($totalCapacity * 0.15))) {
        $statusLevel = 'limited';
        $statusText = 'Filling Fast (' . $availableSpaces . ' Left)';
        $badgeClass = 'bg-warning text-dark';
        $textColor = 'text-warning';
        $markerColor = '#fd7e14';
    } else {
        $statusLevel = 'available';
        $statusText = 'Available (' . $availableSpaces . ' Free)';
        $badgeClass = 'bg-success';
        $textColor = 'text-success';
        $markerColor = '#198754';
    }

    return [
        'id' => (int)$facility['id'],
        'name' => $facility['name'],
        'area' => $facility['area'],
        'vehicle_type' => $facility['vehicle_type'],
        'total_capacity' => $totalCapacity,
        'available_spaces' => $availableSpaces,
        'occupied_spaces' => $occupied,
        'occupancy_percent' => $occupancyPercent,
        'capacity_bike' => $capacityBike,
        'available_bike' => $availableBike,
        'capacity_car' => $capacityCar,
        'available_car' => $availableCar,
        'status_level' => $statusLevel,
        'status_text' => $statusText,
        'badge_class' => $badgeClass,
        'text_color' => $textColor,
        'marker_color' => $markerColor,
        'latitude' => $facility['latitude'] ?? '27.7100',
        'longitude' => $facility['longitude'] ?? '85.3200',
        'payment_type' => $facility['payment_type'] ?? 'paid',
        'hourly_rate_car' => $facility['hourly_rate_car'] ?? null,
        'hourly_rate_bike' => $facility['hourly_rate_bike'] ?? null,
        'address' => $facility['address'] ?? '',
        'opening_hours' => $facility['opening_hours'] ?? '24/7',
        'contact_number' => $facility['contact_number'] ?? '',
        'last_updated' => $facility['last_spaces_update'] ?? date('Y-m-d H:i:s')
    ];
}

function adjustFacilitySpace($id, $vehicleType, $direction) {
    $facility = getParkingById($id);
    if (!$facility) {
        return ['success' => false, 'error' => 'Facility not found'];
    }

    $capBike = (int)($facility['capacity_bike'] ?? 30);
    $availBike = (int)($facility['available_bike'] ?? 12);
    $capCar = (int)($facility['capacity_car'] ?? 20);
    $availCar = (int)($facility['available_car'] ?? 8);

    if ($vehicleType === 'bike') {
        if ($direction === 'entry') {
            if ($availBike <= 0) return ['success' => false, 'error' => 'No bike spaces available'];
            $availBike--;
        } elseif ($direction === 'exit') {
            if ($availBike >= $capBike) return ['success' => false, 'error' => 'Bike spaces already at maximum capacity'];
            $availBike++;
        }
    } elseif ($vehicleType === 'car') {
        if ($direction === 'entry') {
            if ($availCar <= 0) return ['success' => false, 'error' => 'No car spaces available'];
            $availCar--;
        } elseif ($direction === 'exit') {
            if ($availCar >= $capCar) return ['success' => false, 'error' => 'Car spaces already at maximum capacity'];
            $availCar++;
        }
    } else {
        if ($direction === 'entry') {
            if ($availBike > 0 && ($availCar <= 0 || rand(0, 1) === 0)) {
                $availBike--;
            } elseif ($availCar > 0) {
                $availCar--;
            } else {
                return ['success' => false, 'error' => 'Parking facility is completely full'];
            }
        } else {
            if ($availCar < $capCar && ($availBike >= $capBike || rand(0, 1) === 0)) {
                $availCar++;
            } elseif ($availBike < $capBike) {
                $availBike++;
            }
        }
    }

    $totalAvail = $availBike + $availCar;

    $db = getDbConnection();
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $timeFunc = ($driver === 'mysql') ? 'NOW()' : "datetime('now')";

    $stmt = $db->prepare("UPDATE parking_facilities SET
        available_spaces = ?,
        available_bike = ?,
        available_car = ?,
        last_spaces_update = {$timeFunc}
        WHERE id = ?");
    $stmt->execute([$totalAvail, $availBike, $availCar, (int)$id]);

    try {
        $change = ($direction === 'entry') ? -1 : 1;
        $note = ucfirst($vehicleType) . " " . ($direction === 'entry' ? 'entry recorded at gate' : 'exit recorded at gate');
        $logStmt = $db->prepare("INSERT INTO parking_space_logs (facility_id, action_type, vehicle_type, change_amount, available_before, available_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, {$timeFunc})");
        $logStmt->execute([(int)$id, $direction, $vehicleType, $change, (int)$facility['available_spaces'], $totalAvail, $note]);
    } catch (Exception $logErr) {}

    $updated = getParkingById($id);
    return [
        'success' => true,
        'facility' => formatRealtimeSpacesData($updated),
        'message' => ucfirst($vehicleType) . ' ' . ($direction === 'entry' ? 'entry recorded (-1 spot)' : 'exit recorded (+1 spot)')
    ];
}

function setFacilitySpaces($id, $availableBike, $availableCar) {
    $facility = getParkingById($id);
    if (!$facility) {
        return ['success' => false, 'error' => 'Facility not found'];
    }

    $capBike = (int)($facility['capacity_bike'] ?? 30);
    $capCar = (int)($facility['capacity_car'] ?? 20);

    $availBike = max(0, min($capBike, (int)$availableBike));
    $availCar = max(0, min($capCar, (int)$availableCar));
    $totalAvail = $availBike + $availCar;

    $db = getDbConnection();
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $timeFunc = ($driver === 'mysql') ? 'NOW()' : "datetime('now')";

    $stmt = $db->prepare("UPDATE parking_facilities SET
        available_spaces = ?,
        available_bike = ?,
        available_car = ?,
        last_spaces_update = {$timeFunc}
        WHERE id = ?");
    $stmt->execute([$totalAvail, $availBike, $availCar, (int)$id]);

    try {
        $note = "Manual count adjustment: {$availCar} cars, {$availBike} bikes";
        $logStmt = $db->prepare("INSERT INTO parking_space_logs (facility_id, action_type, vehicle_type, change_amount, available_before, available_after, note, created_at) VALUES (?, 'manual_set', 'both', 0, ?, ?, ?, {$timeFunc})");
        $logStmt->execute([(int)$id, (int)$facility['available_spaces'], $totalAvail, $note]);
    } catch (Exception $logErr) {}

    $updated = getParkingById($id);
    return [
        'success' => true,
        'facility' => formatRealtimeSpacesData($updated),
        'message' => 'Spaces updated successfully'
    ];
}

function getRecentSpaceLogs($limit = 15) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT l.*, f.name as facility_name, f.area as facility_area
            FROM parking_space_logs l
            JOIN parking_facilities f ON l.facility_id = f.id
            ORDER BY l.id DESC LIMIT ?");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getAllRealtimeFacilities() {
    $facilities = getActiveParking();
    $data = [];
    foreach ($facilities as $facility) {
        $data[] = formatRealtimeSpacesData($facility);
    }
    return $data;
}

function getFacilityOperatorByUsername($username) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT o.*, f.name as facility_name, f.area as facility_area
            FROM facility_operators o
            JOIN parking_facilities f ON o.facility_id = f.id
            WHERE o.username = ?");
        $stmt->execute([trim($username)]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function getFacilityOperatorById($id) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT o.*, f.name as facility_name, f.area as facility_area
            FROM facility_operators o
            JOIN parking_facilities f ON o.facility_id = f.id
            WHERE o.id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function getAllOperatorsWithFacility() {
    try {
        $db = getDbConnection();
        $stmt = $db->query("SELECT o.*, f.name as facility_name, f.area as facility_area, f.total_capacity, f.available_spaces
            FROM facility_operators o
            JOIN parking_facilities f ON o.facility_id = f.id
            ORDER BY f.area ASC, f.name ASC");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getOperatorsByFacilityId($facilityId) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT * FROM facility_operators WHERE facility_id = ? ORDER BY id DESC");
        $stmt->execute([(int)$facilityId]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function createFacilityOperator($facilityId, $username, $password, $operatorName, $gateName = 'Main Gate', $contactNumber = null, $status = 'active') {
    try {
        $db = getDbConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $timeFunc = ($driver === 'mysql') ? "NOW()" : "datetime('now')";
        $stmt = $db->prepare("INSERT INTO facility_operators (facility_id, username, password, operator_name, gate_name, contact_number, status, created_at)
                              VALUES (?, ?, ?, ?, ?, ?, ?, {$timeFunc})");
        $ok = $stmt->execute([
            (int)$facilityId,
            trim($username),
            $hash,
            trim($operatorName),
            trim($gateName),
            $contactNumber ? trim($contactNumber) : null,
            $status
        ]);
        if ($ok) {
            return (int)$db->lastInsertId();
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

function updateFacilityOperator($id, $data) {
    try {
        $db = getDbConnection();
        $fields = [];
        $params = [];
        if (isset($data['operator_name'])) {
            $fields[] = "operator_name = ?";
            $params[] = trim($data['operator_name']);
        }
        if (isset($data['gate_name'])) {
            $fields[] = "gate_name = ?";
            $params[] = trim($data['gate_name']);
        }
        if (isset($data['contact_number'])) {
            $fields[] = "contact_number = ?";
            $params[] = !empty($data['contact_number']) ? trim($data['contact_number']) : null;
        }
        if (isset($data['status'])) {
            $fields[] = "status = ?";
            $params[] = $data['status'];
        }
        if (!empty($data['password'])) {
            $fields[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (empty($fields)) {
            return false;
        }
        $params[] = (int)$id;
        $sql = "UPDATE facility_operators SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (Exception $e) {
        return false;
    }
}

function deleteFacilityOperator($id) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("DELETE FROM facility_operators WHERE id = ?");
        return $stmt->execute([(int)$id]);
    } catch (Exception $e) {
        return false;
    }
}

function getParkedVehiclesByFacility($facilityId, $status = 'parked') {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT * FROM parked_vehicles WHERE facility_id = ? AND status = ? ORDER BY entry_time DESC");
        $stmt->execute([(int)$facilityId, $status]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getParkedVehicleById($id) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT * FROM parked_vehicles WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function getParkedVehicleByTicket($ticketNumber) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT * FROM parked_vehicles WHERE ticket_number = ?");
        $stmt->execute([trim($ticketNumber)]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function calculateParkingDurationAndFee($facility, $vehicleType, $entryTime, $exitTime = null) {
    $entryTs = strtotime($entryTime);
    $exitTs = $exitTime ? strtotime($exitTime) : time();
    if ($exitTs < $entryTs) $exitTs = $entryTs;

    $diffSeconds = $exitTs - $entryTs;
    $minutes = (int)ceil($diffSeconds / 60);
    $hours = floor($minutes / 60);
    $remainingMinutes = $minutes % 60;

    $durationFormatted = ($hours > 0) ? "{$hours}h {$remainingMinutes}m" : "{$minutes} mins";

    if (!empty($facility['payment_type']) && $facility['payment_type'] === 'free') {
        return [
            'duration_minutes' => $minutes,
            'duration_formatted' => $durationFormatted,
            'rate_per_hour' => 0,
            'total_fee' => 0,
            'is_free' => true
        ];
    }

    $ratePerHour = ($vehicleType === 'car') ? 40 : 25;
    $feeText = $facility['parking_fee'] ?? '';

    if (!empty($feeText)) {
        if ($vehicleType === 'car' && preg_match('/(?:Rs\.?|रू\.?)\s*(\d+).*?(?:Car|4-Wheeler|Four)/i', $feeText, $m)) {
            $ratePerHour = (int)$m[1];
        } elseif ($vehicleType === 'bike' && preg_match('/(?:Rs\.?|रू\.?)\s*(\d+).*?(?:Bike|Motorcycle|2-Wheeler|Two)/i', $feeText, $m)) {
            $ratePerHour = (int)$m[1];
        } elseif (preg_match('/(?:Rs\.?|रू\.?)\s*(\d+)/i', $feeText, $m)) {
            $ratePerHour = (int)$m[1];
        }
    }

    $chargeableHours = max(1, (int)ceil($minutes / 60));
    $totalFee = $chargeableHours * $ratePerHour;

    return [
        'duration_minutes' => $minutes,
        'duration_formatted' => $durationFormatted,
        'rate_per_hour' => $ratePerHour,
        'total_fee' => $totalFee,
        'is_free' => false
    ];
}

function recordVehicleEntry($facilityId, $vehicleType, $plateNumber, $driverPhone = null, $operatorId = null, $notes = null) {
    $facility = getParkingById($facilityId);
    if (!$facility) {
        return ['success' => false, 'error' => 'Parking facility not found'];
    }

    $plateNumber = strtoupper(trim($plateNumber));
    if (empty($plateNumber)) {
        return ['success' => false, 'error' => 'Vehicle plate number is required'];
    }

    $vehicleType = ($vehicleType === 'bike' || $vehicleType === 'motorcycle') ? 'bike' : 'car';

    $availBike = (int)($facility['available_bike'] ?? 0);
    $availCar = (int)($facility['available_car'] ?? 0);

    if ($vehicleType === 'bike' && $availBike <= 0) {
        return ['success' => false, 'error' => 'No 2-wheeler spaces currently available at ' . $facility['name']];
    }
    if ($vehicleType === 'car' && $availCar <= 0) {
        return ['success' => false, 'error' => 'No 4-wheeler (car) spaces currently available at ' . $facility['name']];
    }

    $db = getDbConnection();
    $existing = $db->prepare("SELECT id, ticket_number FROM parked_vehicles WHERE facility_id = ? AND plate_number = ? AND status = 'parked'");
    $existing->execute([(int)$facilityId, $plateNumber]);
    $alreadyParked = $existing->fetch();
    if ($alreadyParked) {
        return [
            'success' => false,
            'error' => "Vehicle {$plateNumber} is already recorded as inside this facility (Ticket: {$alreadyParked['ticket_number']}). Please check out first."
        ];
    }

    $ticketNumber = 'TKT-' . str_pad($facilityId, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(dechex(time())) . '-' . rand(10, 99);

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $timeFunc = ($driver === 'mysql') ? 'NOW()' : "datetime('now')";

    $insertStmt = $db->prepare("INSERT INTO parked_vehicles (facility_id, ticket_number, vehicle_type, plate_number, driver_phone, entry_time, status, operator_id, created_at) VALUES (?, ?, ?, ?, ?, {$timeFunc}, 'parked', ?, {$timeFunc})");
    $insertStmt->execute([
        (int)$facilityId,
        $ticketNumber,
        $vehicleType,
        $plateNumber,
        !empty($driverPhone) ? trim($driverPhone) : null,
        $operatorId ? (int)$operatorId : null
    ]);
    $vehicleId = $db->lastInsertId();

    if ($vehicleType === 'bike') {
        $availBike = max(0, $availBike - 1);
    } else {
        $availCar = max(0, $availCar - 1);
    }
    $totalAvail = $availBike + $availCar;

    $updateStmt = $db->prepare("UPDATE parking_facilities SET
        available_spaces = ?,
        available_bike = ?,
        available_car = ?,
        last_spaces_update = {$timeFunc}
        WHERE id = ?");
    $updateStmt->execute([$totalAvail, $availBike, $availCar, (int)$facilityId]);

    $logNote = "Vehicle {$plateNumber} (" . ($vehicleType === 'bike' ? '2-Wheeler' : '4-Wheeler') . ") entered & parked [Ticket: {$ticketNumber}]";
    try {
        $logStmt = $db->prepare("INSERT INTO parking_space_logs (facility_id, action_type, vehicle_type, change_amount, available_before, available_after, note, created_at) VALUES (?, 'entry', ?, -1, ?, ?, ?, {$timeFunc})");
        $logStmt->execute([
            (int)$facilityId,
            $vehicleType,
            (int)$facility['available_spaces'],
            $totalAvail,
            $logNote
        ]);
    } catch (Exception $logErr) {}

    $updatedFacility = getParkingById($facilityId);
    $freshVehicle = getParkedVehicleById($vehicleId);

    return [
        'success' => true,
        'ticket' => $freshVehicle,
        'facility' => formatRealtimeSpacesData($updatedFacility),
        'message' => "Vehicle {$plateNumber} checked in successfully. Barrier open."
    ];
}

function recordVehicleExit($vehicleIdOrTicket, $operatorId = null, $customFee = null) {
    $db = getDbConnection();

    if (is_numeric($vehicleIdOrTicket)) {
        $stmt = $db->prepare("SELECT * FROM parked_vehicles WHERE id = ?");
        $stmt->execute([(int)$vehicleIdOrTicket]);
    } else {
        $stmt = $db->prepare("SELECT * FROM parked_vehicles WHERE ticket_number = ? OR plate_number = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([trim($vehicleIdOrTicket), strtoupper(trim($vehicleIdOrTicket))]);
    }
    $vehicle = $stmt->fetch();

    if (!$vehicle) {
        return ['success' => false, 'error' => 'Parked vehicle record not found.'];
    }

    if ($vehicle['status'] === 'exited') {
        return ['success' => false, 'error' => 'This vehicle has already exited on ' . $vehicle['exit_time']];
    }

    $facilityId = (int)$vehicle['facility_id'];
    $facility = getParkingById($facilityId);
    if (!$facility) {
        return ['success' => false, 'error' => 'Associated facility not found'];
    }

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $timeFunc = ($driver === 'mysql') ? 'NOW()' : "datetime('now')";

    $calc = calculateParkingDurationAndFee($facility, $vehicle['vehicle_type'], $vehicle['entry_time']);
    $finalFee = ($customFee !== null && $customFee !== '') ? (float)$customFee : $calc['total_fee'];

    $updVehicle = $db->prepare("UPDATE parked_vehicles SET status = 'exited', exit_time = {$timeFunc}, fee_charged = ? WHERE id = ?");
    $updVehicle->execute([$finalFee, (int)$vehicle['id']]);

    $capBike = (int)($facility['capacity_bike'] ?? 30);
    $availBike = (int)($facility['available_bike'] ?? 0);
    $capCar = (int)($facility['capacity_car'] ?? 20);
    $availCar = (int)($facility['available_car'] ?? 0);

    if ($vehicle['vehicle_type'] === 'bike') {
        $availBike = min($capBike, $availBike + 1);
    } else {
        $availCar = min($capCar, $availCar + 1);
    }
    $totalAvail = $availBike + $availCar;

    $updFac = $db->prepare("UPDATE parking_facilities SET
        available_spaces = ?,
        available_bike = ?,
        available_car = ?,
        last_spaces_update = {$timeFunc}
        WHERE id = ?");
    $updFac->execute([$totalAvail, $availBike, $availCar, $facilityId]);

    $logNote = "Vehicle {$vehicle['plate_number']} exited [Ticket: {$vehicle['ticket_number']} | {$calc['duration_formatted']} | Rs. {$finalFee}]";
    try {
        $logStmt = $db->prepare("INSERT INTO parking_space_logs (facility_id, action_type, vehicle_type, change_amount, available_before, available_after, note, created_at) VALUES (?, 'exit', ?, 1, ?, ?, ?, {$timeFunc})");
        $logStmt->execute([
            $facilityId,
            $vehicle['vehicle_type'],
            (int)$facility['available_spaces'],
            $totalAvail,
            $logNote
        ]);
    } catch (Exception $logErr) {}

    $updatedFacility = getParkingById($facilityId);
    $freshVehicle = getParkedVehicleById($vehicle['id']);

    return [
        'success' => true,
        'vehicle' => $freshVehicle,
        'duration_formatted' => $calc['duration_formatted'],
        'fee_charged' => $finalFee,
        'facility' => formatRealtimeSpacesData($updatedFacility),
        'message' => "Vehicle {$vehicle['plate_number']} processed exit. Space freed (+1 spot)."
    ];
}

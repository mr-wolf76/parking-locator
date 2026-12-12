<?php
/**
 * Real-Time Parking Availability API Endpoint
 * Project: Parking Information and Locator System (Kathmandu)
 * 
 * Provides live parking space status via JSON for frontend polling
 * and handles authenticated gate operator vehicle check-in / check-out.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

// Handle GET request: Return live availability data & real-time gate activity feed
if ($method === 'GET') {
    // If request asks for recent gate logs
    if (isset($_GET['logs'])) {
        $limit = isset($_GET['limit']) ? min(30, max(1, (int)$_GET['limit'])) : 12;
        $logs = getRecentSpaceLogs($limit);
        echo json_encode([
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'logs' => $logs
        ]);
        exit;
    }

    $facilityId = isset($_GET['id']) ? (int)$_GET['id'] : null;

    if ($facilityId) {
        $facility = getParkingById($facilityId);
        if (!$facility) {
            echo json_encode(['success' => false, 'error' => 'Parking facility not found']);
            exit;
        }

        $response = [
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'facility' => formatRealtimeSpacesData($facility)
        ];

        // If operator or admin requests active parked vehicles list
        if (isset($_GET['parked']) && (isOperatorLoggedIn() || isAdminLoggedIn())) {
            $response['parked_vehicles'] = getParkedVehiclesByFacility($facilityId, 'parked');
        }

        echo json_encode($response);
        exit;
    }

    // Return all facilities live data
    $allFacilities = getAllRealtimeFacilities();
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'count' => count($allFacilities),
        'facilities' => $allFacilities
    ]);
    exit;
}

// Handle POST request: Authenticated gate operator vehicle entry & exit
if ($method === 'POST') {
    // Support JSON payload or standard form POST
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = $input['action'] ?? '';

    // Check authorization: Must be logged in as an operator or admin
    $isOp = isOperatorLoggedIn();
    $isAdmin = isAdminLoggedIn();

    if (!$isOp && !$isAdmin) {
        http_response_code(401);
        echo json_encode([
            'success' => false, 
            'error' => 'Unauthorized: Gate operator login required to record vehicle entry or exit.'
        ]);
        exit;
    }

    $loggedOp = getLoggedInOperator();
    $operatorId = $loggedOp ? $loggedOp['id'] : null;

    // Action 1: Vehicle Check-In (Entry)
    if ($action === 'entry' || $action === 'checkin') {
        $facilityId = (int)($input['facility_id'] ?? 0);

        // Security check: If logged in as operator, ensure they only modify their assigned facility
        if ($isOp && (int)$loggedOp['facility_id'] !== $facilityId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Forbidden: You can only record vehicle movements for your assigned facility (' . $loggedOp['facility_name'] . ').']);
            exit;
        }

        $vehicleType = $input['vehicle_type'] ?? 'car';
        $plateNumber = $input['plate_number'] ?? '';
        $driverPhone = $input['driver_phone'] ?? null;
        $notes = $input['notes'] ?? null;

        if (!$facilityId) {
            echo json_encode(['success' => false, 'error' => 'Missing facility ID']);
            exit;
        }

        if (empty(trim($plateNumber))) {
            echo json_encode(['success' => false, 'error' => 'Please provide the vehicle plate/registration number']);
            exit;
        }

        $result = recordVehicleEntry($facilityId, $vehicleType, $plateNumber, $driverPhone, $operatorId, $notes);
        echo json_encode($result);
        exit;
    }

    // Action 2: Vehicle Check-Out (Exit)
    if ($action === 'exit' || $action === 'checkout') {
        $vehicleIdOrTicket = $input['vehicle_id'] ?? $input['ticket_number'] ?? $input['plate_number'] ?? null;
        $customFee = isset($input['fee']) ? $input['fee'] : null;

        if (!$vehicleIdOrTicket) {
            echo json_encode(['success' => false, 'error' => 'Missing ticket number, vehicle ID, or plate number']);
            exit;
        }

        // Verify facility authorization if operator
        if ($isOp) {
            $db = getDbConnection();
            if (is_numeric($vehicleIdOrTicket)) {
                $chk = $db->prepare("SELECT facility_id FROM parked_vehicles WHERE id = ?");
                $chk->execute([(int)$vehicleIdOrTicket]);
            } else {
                $chk = $db->prepare("SELECT facility_id FROM parked_vehicles WHERE ticket_number = ? OR plate_number = ?");
                $chk->execute([trim($vehicleIdOrTicket), strtoupper(trim($vehicleIdOrTicket))]);
            }
            $vh = $chk->fetch();
            if ($vh && (int)$vh['facility_id'] !== (int)$loggedOp['facility_id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Forbidden: This vehicle is parked at another facility.']);
                exit;
            }
        }

        $result = recordVehicleExit($vehicleIdOrTicket, $operatorId, $customFee);
        echo json_encode($result);
        exit;
    }

    // Action 3: Manual Space Calibration (Operator shift count sync)
    if ($action === 'set' || $action === 'calibrate') {
        $facilityId = (int)($input['facility_id'] ?? 0);

        if ($isOp && (int)$loggedOp['facility_id'] !== $facilityId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Forbidden: You can only calibrate spaces for your assigned facility.']);
            exit;
        }

        $availableBike = isset($input['available_bike']) ? (int)$input['available_bike'] : 0;
        $availableCar = isset($input['available_car']) ? (int)$input['available_car'] : 0;

        if (!$facilityId) {
            echo json_encode(['success' => false, 'error' => 'Missing facility ID']);
            exit;
        }

        $result = setFacilitySpaces($facilityId, $availableBike, $availableCar);
        echo json_encode($result);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action specified. Supported: entry, exit, calibrate']);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unsupported request method']);


<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireOperatorAuth();

$operator = getLoggedInOperator();
$facilityId = (int)$operator['facility_id'];
$facility = getParkingById($facilityId);

if (!$facility) {
    die("Error: Assigned parking facility record not found.");
}

$activeParked = getParkedVehiclesByFacility($facilityId, 'parked');
$totalParkedCount = count($activeParked);

$recentFacilityLogs = [];
try {
    $db = getDbConnection();
    $logStmt = $db->prepare("SELECT * FROM parking_space_logs WHERE facility_id = ? ORDER BY id DESC LIMIT 8");
    $logStmt->execute([$facilityId]);
    $recentFacilityLogs = $logStmt->fetchAll();
} catch (Throwable $e) {
    $recentFacilityLogs = [];
}

$pageTitle = htmlspecialchars($facility['name']) . ' - Gate Operator Terminal';
$baseUrl = getBaseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $baseUrl; ?>/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
        }
        .font-monospace {
            font-family: 'JetBrains Mono', monospace !important;
        }
        .plate-input {
            font-family: 'JetBrains Mono', monospace !important;
            font-size: 1.15rem;
            letter-spacing: 0.08em;
            font-weight: 700;
        }
        .kpi-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            background: #ffffff;
            transition: box-shadow 0.15s ease;
        }
        .kpi-card:hover {
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        }
        .nav-operator-badge {
            background-color: rgba(16, 185, 129, 0.15);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.3);
            font-size: 0.75rem;
            font-weight: 600;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Top Operator Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-secondary-subtle py-2">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary p-2 text-white rounded">
                    <i class="bi bi-door-open-fill fs-6"></i>
                </span>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-white fw-bold fs-6"><?php echo htmlspecialchars($facility['name']); ?></span>
                        <span class="badge nav-operator-badge px-2 py-0.5 rounded-pill">
                            <i class="bi bi-circle-fill text-success me-1" style="font-size: 0.5rem;"></i> Gate Online
                        </span>
                    </div>
                    <div class="text-white-50 small d-flex align-items-center gap-2">
                        <span><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($facility['area']); ?></span>
                        <span>•</span>
                        <span><?php echo htmlspecialchars($operator['gate_name']); ?></span>
                        <span>•</span>
                        <span>Attendant: <strong class="text-white"><?php echo htmlspecialchars($operator['operator_name']); ?></strong></span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                <a href="<?php echo $baseUrl; ?>/find-parking.php" target="_blank" class="btn btn-outline-light btn-sm" title="View Public Live Map">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Public Map
                </a>
                <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#calibrationModal" title="Calibrate Available Space Counters">
                    <i class="bi bi-sliders me-1"></i> Calibrate Spaces
                </button>
                <a href="<?php echo $baseUrl; ?>/operator/logout.php" class="btn btn-outline-danger btn-sm" title="Sign Out of Gate Terminal">
                    <i class="bi bi-box-arrow-right me-1"></i> Sign Out
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">

        <!-- Global Alert Box -->
        <div id="gateAlertBox" class="alert alert-dismissible fade show d-none mb-4 shadow-sm" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i id="gateAlertIcon" class="bi fs-5"></i>
                <span id="gateAlertText" class="fw-medium"></span>
            </div>
            <button type="button" class="btn-close" onclick="closeGateAlert()" aria-label="Close"></button>
        </div>

        <!-- 4 Key Performance Metric Cards -->
        <div class="row g-3 mb-4">
            <!-- Total Available Spaces -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Available</span>
                        <span id="kpiStatusBadge" class="badge bg-success-subtle text-success border border-success-subtle">Available</span>
                    </div>
                    <div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span id="kpiTotalAvail" class="fs-2 fw-bold text-dark lh-1">
                                <?php echo (int)$facility['available_spaces']; ?>
                            </span>
                            <span class="text-muted small">/ <?php echo (int)$facility['total_capacity']; ?> total bays</span>
                        </div>
                        <?php
                            $occPct = round((((int)$facility['total_capacity'] - (int)$facility['available_spaces']) / max(1, (int)$facility['total_capacity'])) * 100);
                        ?>
                        <div class="progress mt-2" style="height: 6px;">
                            <div id="kpiOccBar" class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $occPct; ?>%;" aria-valuenow="<?php echo $occPct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top">
                        <span>Occupancy Rate</span>
                        <span id="kpiOccPct" class="fw-bold text-dark"><?php echo $occPct; ?>%</span>
                    </div>
                </div>
            </div>

            <!-- Cars (4-Wheelers) -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">
                            <i class="bi bi-car-front-fill text-primary me-1"></i> Cars (4-Wheelers)
                        </span>
                        <span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($facility['payment_type'] === 'free' ? 'Free' : 'Rs. 40-50/hr'); ?></span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span id="kpiCarAvail" class="fs-2 fw-bold text-primary lh-1">
                            <?php echo (int)($facility['available_car'] ?? 0); ?>
                        </span>
                        <span class="text-muted small">/ <?php echo (int)($facility['capacity_car'] ?? 0); ?> spots</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top">
                        <span>Gate Lane</span>
                        <span class="fw-semibold text-success"><i class="bi bi-check-circle me-1"></i>Active</span>
                    </div>
                </div>
            </div>

            <!-- Bikes (2-Wheelers) -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">
                            <i class="bi bi-bicycle text-warning me-1"></i> Bikes (2-Wheelers)
                        </span>
                        <span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($facility['payment_type'] === 'free' ? 'Free' : 'Rs. 20-25/hr'); ?></span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span id="kpiBikeAvail" class="fs-2 fw-bold text-warning lh-1">
                            <?php echo (int)($facility['available_bike'] ?? 0); ?>
                        </span>
                        <span class="text-muted small">/ <?php echo (int)($facility['capacity_bike'] ?? 0); ?> spots</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top">
                        <span>Gate Lane</span>
                        <span class="fw-semibold text-success"><i class="bi bi-check-circle me-1"></i>Active</span>
                    </div>
                </div>
            </div>

            <!-- Parked Inside -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Vehicles Inside</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Active Dwell</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span id="kpiParkedCount" class="fs-2 fw-bold text-dark lh-1">
                            <?php echo $totalParkedCount; ?>
                        </span>
                        <span class="text-muted small">currently parked</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top">
                        <span>Active Tickets</span>
                        <span class="fw-bold text-dark" id="kpiParkedTicketsLabel"><?php echo $totalParkedCount; ?> issued</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2-Column Workstation Layout -->
        <div class="row g-4">
            <!-- Left Column: Vehicle Entry Check-In -->
            <div class="col-12 col-lg-5 col-xl-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success p-2 rounded">
                                <i class="bi bi-box-arrow-in-right fs-6"></i>
                            </span>
                            <h2 class="fs-6 fw-bold mb-0 text-dark">Vehicle Entry Check-In</h2>
                        </div>
                        <span class="badge bg-light text-secondary border font-monospace">ENTRY LANE</span>
                    </div>

                    <div class="card-body p-3 p-md-4">
                        <form id="vehicleEntryForm" onsubmit="handleVehicleEntry(event)">
                            <!-- Vehicle Type Selection -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-dark mb-1">Vehicle Classification</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="vehicle_type" id="vtype_car" value="car" checked autocomplete="off" onchange="updateVehicleType('car')">
                                        <label class="btn btn-outline-primary w-100 py-2.5 text-start d-flex align-items-center gap-2" for="vtype_car">
                                            <i class="bi bi-car-front-fill fs-5"></i>
                                            <div>
                                                <div class="fw-bold small lh-1">Car / 4W</div>
                                                <small class="text-muted" style="font-size:0.75rem;">Four-Wheeler</small>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="vehicle_type" id="vtype_bike" value="bike" autocomplete="off" onchange="updateVehicleType('bike')">
                                        <label class="btn btn-outline-secondary w-100 py-2.5 text-start d-flex align-items-center gap-2" for="vtype_bike">
                                            <i class="bi bi-bicycle fs-5"></i>
                                            <div>
                                                <div class="fw-bold small lh-1">Bike / 2W</div>
                                                <small class="text-muted" style="font-size:0.75rem;">Two-Wheeler</small>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Plate Number Input -->
                            <div class="mb-3">
                                <label for="plateNumber" class="form-label small fw-semibold text-dark mb-1">
                                    Vehicle Plate / Registration Number <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted font-monospace"><i class="bi bi-card-heading"></i></span>
                                    <input type="text" id="plateNumber" name="plate_number" required
                                        placeholder="e.g. BA 2 CHA 8841"
                                        autocomplete="off"
                                        class="form-control plate-input text-uppercase"
                                        autofocus>
                                </div>
                                <div class="form-text small text-muted">Supports Nepal embossed and standard zonal plate numbers.</div>
                            </div>

                            <!-- Driver Mobile (Optional) -->
                            <div class="mb-3">
                                <label for="driverPhone" class="form-label small fw-semibold text-dark mb-1">
                                    Driver Mobile Number <span class="text-muted fw-normal">(Optional)</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" id="driverPhone" name="driver_phone"
                                        placeholder="e.g. 9841XXXXXX"
                                        class="form-control">
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" id="btnRecordEntry" class="btn btn-success w-100 py-2.5 fw-bold shadow-xs">
                                <i class="bi bi-check2-circle me-1"></i> Record Entry &amp; Open Gate
                            </button>
                        </form>

                        <!-- Clean Entry Confirmation Alert -->
                        <div id="latestPassCard" class="alert alert-success border border-success-subtle shadow-sm rounded-3 mt-4 p-3 d-none">
                            <div class="d-flex align-items-center justify-content-between border-bottom border-success-subtle pb-2 mb-2">
                                <span class="fw-bold small text-success d-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> Check-In Recorded
                                </span>
                                <span class="badge bg-dark font-monospace text-white" id="passTicketNo"></span>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size:0.75rem;">Plate Number</span>
                                    <span class="fw-bold font-monospace text-dark fs-6" id="passPlate"></span>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted d-block" style="font-size:0.75rem;">Check-In Time</span>
                                    <span class="fw-semibold text-dark" id="passTime"></span>
                                </div>
                            </div>
                            <div class="small text-muted mt-2 pt-2 border-top border-success-subtle d-flex justify-content-between align-items-center">
                                <span>Facility: <?php echo htmlspecialchars($facility['area']); ?></span>
                                <span class="text-success fw-semibold"><i class="bi bi-arrow-up-circle me-1"></i>Barrier Open</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Vehicle Check-Out & Exit Processing -->
            <div class="col-12 col-lg-7 col-xl-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="d-flex flex-column flex-sm-row sm:align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary p-2 rounded">
                                    <i class="bi bi-box-arrow-right fs-6"></i>
                                </span>
                                <div>
                                    <h2 class="fs-6 fw-bold mb-0 text-dark">Vehicles Currently Parked Inside</h2>
                                    <small class="text-muted">Search plate number to process exit &amp; release space</small>
                                </div>
                            </div>
                            <div class="w-100 w-sm-auto" style="min-width: 240px;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" id="parkedSearchInput" oninput="filterParkedVehicles()"
                                        placeholder="Search plate or ticket..."
                                        class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 440px;">
                            <table class="table table-hover align-middle mb-0" id="parkedTable">
                                <thead class="table-light sticky-top">
                                    <tr class="small text-muted text-uppercase">
                                        <th class="ps-3 py-2.5">Plate / Ticket</th>
                                        <th class="py-2.5">Category</th>
                                        <th class="py-2.5">Check-In</th>
                                        <th class="py-2.5">Duration &amp; Est. Fee</th>
                                        <th class="pe-3 py-2.5 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="parkedTableBody">
                                    <?php if (empty($activeParked)): ?>
                                        <tr id="noParkedRow">
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bi bi-p-circle fs-2 d-block mb-2 text-secondary"></i>
                                                <div class="fw-semibold text-dark">No vehicles currently inside this facility.</div>
                                                <small class="text-muted">Record a vehicle entry on the left to begin active gate tracking.</small>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($activeParked as $vh):
                                            $calc = calculateParkingDurationAndFee($facility, $vh['vehicle_type'], $vh['entry_time']);
                                        ?>
                                            <tr class="parked-vehicle-row" data-plate="<?php echo htmlspecialchars($vh['plate_number']); ?>" data-ticket="<?php echo htmlspecialchars($vh['ticket_number']); ?>">
                                                <td class="ps-3 py-2.5">
                                                    <span class="d-block font-monospace fw-bold text-dark"><?php echo htmlspecialchars($vh['plate_number']); ?></span>
                                                    <small class="font-monospace text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($vh['ticket_number']); ?></small>
                                                </td>
                                                <td class="py-2.5">
                                                    <?php if ($vh['vehicle_type'] === 'bike'): ?>
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                            <i class="bi bi-bicycle me-1"></i> Bike / 2W
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                            <i class="bi bi-car-front-fill me-1"></i> Car / 4W
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2.5 small">
                                                    <div class="text-dark fw-medium"><?php echo date('H:i', strtotime($vh['entry_time'])); ?></div>
                                                    <small class="text-muted"><?php echo date('M d', strtotime($vh['entry_time'])); ?></small>
                                                </td>
                                                <td class="py-2.5 small">
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($calc['duration_formatted']); ?></div>
                                                    <small class="text-muted"><?php echo $calc['is_free'] ? 'Free' : ('Rs. ' . $calc['total_fee']); ?></small>
                                                </td>
                                                <td class="pe-3 py-2.5 text-end">
                                                    <button type="button"
                                                        onclick="openExitModal(<?php echo (int)$vh['id']; ?>, '<?php echo htmlspecialchars($vh['plate_number']); ?>', '<?php echo htmlspecialchars($vh['ticket_number']); ?>', '<?php echo $vh['vehicle_type']; ?>', '<?php echo $vh['entry_time']; ?>')"
                                                        class="btn btn-outline-danger btn-sm px-3 fw-semibold">
                                                        Process Exit <i class="bi bi-arrow-right ms-1"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Gate Activity Log -->
                <div class="card border-0 shadow-sm rounded-3 mt-4">
                    <div class="card-header bg-white border-bottom py-2.5 d-flex justify-content-between align-items-center">
                        <span class="small fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-clock-history text-secondary"></i> Recent Gate Transactions
                        </span>
                        <small class="text-muted">Synchronized with city database</small>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2" id="facilityLogsContainer">
                            <?php if (empty($recentFacilityLogs)): ?>
                                <div class="col-12 text-muted small py-2">No activity logged yet today.</div>
                            <?php else: ?>
                                <?php foreach ($recentFacilityLogs as $log): ?>
                                    <div class="col-12 col-md-6">
                                        <div class="p-2 border rounded bg-light small d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center gap-2 text-truncate">
                                                <?php if ($log['action_type'] === 'entry'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle p-1"><i class="bi bi-box-arrow-in-right"></i></span>
                                                <?php elseif ($log['action_type'] === 'exit'): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle p-1"><i class="bi bi-box-arrow-right"></i></span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle p-1"><i class="bi bi-sliders"></i></span>
                                                <?php endif; ?>
                                                <div class="text-truncate">
                                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($log['note'] ?? 'Gate action'); ?></span>
                                                    <span class="text-muted d-block" style="font-size:0.75rem;">Avail: <strong><?php echo (int)$log['available_after']; ?></strong> bays</span>
                                                </div>
                                            </div>
                                            <span class="text-muted font-monospace small" style="font-size:0.75rem;"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Modal: Vehicle Exit & Settlement -->
    <div class="modal fade" id="exitModal" tabindex="-1" aria-labelledby="exitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-2.5">
                    <h5 class="modal-title fs-6 fw-bold" id="exitModalLabel">
                        <i class="bi bi-box-arrow-right me-1"></i> Confirm Vehicle Exit
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="bg-light p-3 rounded border mb-3 small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Plate Number:</span>
                            <span id="modalExitPlate" class="font-monospace fw-bold text-dark fs-6"></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Ticket Number:</span>
                            <span id="modalExitTicket" class="font-monospace text-secondary"></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Category:</span>
                            <span id="modalExitType" class="fw-semibold text-dark"></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Check-In Time:</span>
                            <span id="modalExitEntryTime" class="text-dark"></span>
                        </div>
                        <div class="d-flex justify-content-between pt-2 fw-bold">
                            <span class="text-dark">Duration Parked:</span>
                            <span id="modalExitDuration" class="text-primary">Calculating...</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="modalExitFee" class="form-label small fw-semibold text-dark">
                            Assessed Parking Fee (NPR)
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-secondary">Rs.</span>
                            <input type="number" id="modalExitFee" min="0" step="5" class="form-control fs-5 fw-bold text-dark">
                        </div>
                        <div class="form-text small text-muted">Standard rate applied per Kathmandu municipal guidelines.</div>
                    </div>

                    <div class="alert alert-info py-2 small mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill fs-6"></i>
                        <span>Confirming checkout raises the barrier gate and immediately increments available spaces (+1).</span>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="btnConfirmExit" onclick="submitVehicleExit()" class="btn btn-danger btn-sm px-3 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Collect Fee &amp; Open Gate
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Calibrate Spaces -->
    <div class="modal fade" id="calibrationModal" tabindex="-1" aria-labelledby="calibrationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning-subtle text-warning-emphasis border-bottom py-2.5">
                    <h5 class="modal-title fs-6 fw-bold" id="calibrationModalLabel">
                        <i class="bi bi-sliders me-1"></i> Calibrate Space Counters
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form onsubmit="submitCalibration(event)">
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">
                            Manually adjust available space counts to reconcile any physical miscounts that occurred during your shift.
                        </p>
                        <div class="mb-3">
                            <label for="calibCar" class="form-label small fw-semibold text-dark">
                                Available Car Spots (Max Capacity: <?php echo (int)($facility['capacity_car'] ?? 0); ?>)
                            </label>
                            <input type="number" id="calibCar" min="0" max="<?php echo (int)($facility['capacity_car'] ?? 0); ?>"
                                value="<?php echo (int)($facility['available_car'] ?? 0); ?>" required class="form-control fw-bold">
                        </div>
                        <div class="mb-3">
                            <label for="calibBike" class="form-label small fw-semibold text-dark">
                                Available Bike Spots (Max Capacity: <?php echo (int)($facility['capacity_bike'] ?? 0); ?>)
                            </label>
                            <input type="number" id="calibBike" min="0" max="<?php echo (int)($facility['capacity_bike'] ?? 0); ?>"
                                value="<?php echo (int)($facility['available_bike'] ?? 0); ?>" required class="form-control fw-bold">
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Save Space Counts</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const FACILITY_ID = <?php echo (int)$facilityId; ?>;
    const API_URL = '<?php echo $baseUrl; ?>/live-spaces.php';

    let currentVehicleType = 'car';
    let selectedExitVehicleId = null;
    let exitModalInstance = null;
    let calibrationModalInstance = null;

    document.addEventListener('DOMContentLoaded', function() {
        var exitModalEl = document.getElementById('exitModal');
        if (exitModalEl) {
            exitModalInstance = new bootstrap.Modal(exitModalEl);
        }
        var calibModalEl = document.getElementById('calibrationModal');
        if (calibModalEl) {
            calibrationModalInstance = new bootstrap.Modal(calibModalEl);
        }
    });

    function updateVehicleType(type) {
        currentVehicleType = type;
        const carRadio = document.getElementById('vtype_car');
        const bikeRadio = document.getElementById('vtype_bike');
        const carLabel = document.querySelector('label[for="vtype_car"]');
        const bikeLabel = document.querySelector('label[for="vtype_bike"]');

        if (type === 'car') {
            carRadio.checked = true;
            carLabel.className = 'btn btn-outline-primary w-100 py-2.5 text-start d-flex align-items-center gap-2 active';
            bikeLabel.className = 'btn btn-outline-secondary w-100 py-2.5 text-start d-flex align-items-center gap-2';
        } else {
            bikeRadio.checked = true;
            bikeLabel.className = 'btn btn-outline-warning w-100 py-2.5 text-start d-flex align-items-center gap-2 active';
            carLabel.className = 'btn btn-outline-secondary w-100 py-2.5 text-start d-flex align-items-center gap-2';
        }
    }

    async function handleVehicleEntry(e) {
        e.preventDefault();
        const plateInput = document.getElementById('plateNumber');
        const phoneInput = document.getElementById('driverPhone');
        const btn = document.getElementById('btnRecordEntry');

        const plateNumber = plateInput.value.trim().toUpperCase();
        const driverPhone = phoneInput.value.trim();

        if (!plateNumber) return;

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Recording Entry...';

        try {
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'entry',
                    facility_id: FACILITY_ID,
                    vehicle_type: currentVehicleType,
                    plate_number: plateNumber,
                    driver_phone: driverPhone
                })
            });

            const data = await res.json();
            if (data.success) {
                showAlert('success', `Vehicle ${plateNumber} checked in successfully. Space allocated.`);
                plateInput.value = '';
                phoneInput.value = '';

                if (data.ticket) {
                    document.getElementById('passTicketNo').textContent = data.ticket.ticket_number;
                    document.getElementById('passPlate').textContent = data.ticket.plate_number;
                    document.getElementById('passTime').textContent = new Date().toLocaleTimeString();
                    document.getElementById('latestPassCard').classList.remove('d-none');
                }

                refreshFacilityData();
            } else {
                showAlert('danger', data.error || 'Failed to record entry.');
            }
        } catch (err) {
            showAlert('danger', 'Network error recording vehicle entry.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Record Entry &amp; Open Gate';
            plateInput.focus();
        }
    }

    function openExitModal(id, plate, ticket, type, entryTime) {
        selectedExitVehicleId = id;
        document.getElementById('modalExitPlate').textContent = plate;
        document.getElementById('modalExitTicket').textContent = ticket;
        document.getElementById('modalExitType').textContent = (type === 'bike' ? 'Bike / 2-Wheeler' : 'Car / 4-Wheeler');

        const entryDate = new Date(entryTime.replace(' ', 'T'));
        document.getElementById('modalExitEntryTime').textContent = entryDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' (' + entryDate.toLocaleDateString([], { month: 'short', day: 'numeric' }) + ')';

        const now = new Date();
        const diffMinutes = Math.max(1, Math.ceil((now - entryDate) / (1000 * 60)));
        const hours = Math.floor(diffMinutes / 60);
        const mins = diffMinutes % 60;
        const durText = hours > 0 ? `${hours} hr ${mins} min` : `${mins} mins`;
        document.getElementById('modalExitDuration').textContent = durText;

        const hourlyRate = (type === 'bike') ? 25 : 40;
        const chargeableHours = Math.max(1, Math.ceil(diffMinutes / 60));
        document.getElementById('modalExitFee').value = chargeableHours * hourlyRate;

        if (exitModalInstance) {
            exitModalInstance.show();
        }
    }

    async function submitVehicleExit() {
        if (!selectedExitVehicleId) return;

        const btn = document.getElementById('btnConfirmExit');
        const fee = document.getElementById('modalExitFee').value;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';

        try {
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'exit',
                    vehicle_id: selectedExitVehicleId,
                    fee: fee
                })
            });

            const data = await res.json();
            if (data.success) {
                if (exitModalInstance) {
                    exitModalInstance.hide();
                }
                showAlert('success', `Vehicle checkout completed. Fee: Rs. ${fee}. 1 spot released live.`);
                refreshFacilityData();
            } else {
                showAlert('danger', data.error || 'Failed to process exit.');
            }
        } catch (err) {
            showAlert('danger', 'Network error processing checkout.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Collect Fee &amp; Open Gate';
        }
    }

    async function submitCalibration(e) {
        e.preventDefault();
        const car = document.getElementById('calibCar').value;
        const bike = document.getElementById('calibBike').value;

        try {
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'calibrate',
                    facility_id: FACILITY_ID,
                    available_car: car,
                    available_bike: bike
                })
            });
            const data = await res.json();
            if (data.success) {
                if (calibrationModalInstance) {
                    calibrationModalInstance.hide();
                }
                showAlert('success', 'Spaces recalibrated successfully.');
                refreshFacilityData();
            } else {
                showAlert('danger', data.error || 'Calibration failed.');
            }
        } catch (err) {
            showAlert('danger', 'Network error calibrating spaces.');
        }
    }

    async function refreshFacilityData() {
        try {
            const res = await fetch(`${API_URL}?id=${FACILITY_ID}&parked=1`);
            const data = await res.json();

            if (data.success && data.facility) {
                const fac = data.facility;
                document.getElementById('kpiTotalAvail').textContent = fac.available_spaces;
                document.getElementById('kpiCarAvail').textContent = fac.available_car;
                document.getElementById('kpiBikeAvail').textContent = fac.available_bike;

                const occ = Math.round(((fac.total_capacity - fac.available_spaces) / fac.total_capacity) * 100);
                document.getElementById('kpiOccBar').style.width = `${occ}%`;
                document.getElementById('kpiOccPct').textContent = `${occ}%`;

                const badge = document.getElementById('kpiStatusBadge');
                if (fac.available_spaces <= 0) {
                    badge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle';
                    badge.textContent = 'Full';
                } else if (fac.available_spaces < 10) {
                    badge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                    badge.textContent = 'Limited';
                } else {
                    badge.className = 'badge bg-success-subtle text-success border border-success-subtle';
                    badge.textContent = 'Available';
                }

                if (data.parked_vehicles) {
                    renderParkedVehiclesTable(data.parked_vehicles);
                }

                refreshAuditLogs();
            }
        } catch (err) {
            console.error('Error polling terminal data:', err);
        }
    }

    function renderParkedVehiclesTable(vehicles) {
        document.getElementById('kpiParkedCount').textContent = vehicles.length;
        document.getElementById('kpiParkedTicketsLabel').textContent = vehicles.length + ' issued';
        const tbody = document.getElementById('parkedTableBody');

        if (!vehicles || vehicles.length === 0) {
            tbody.innerHTML = `
                <tr id="noParkedRow">
                    <td colspan="5" class="text-center py-5 text-muted">
                        <i class="bi bi-p-circle fs-2 d-block mb-2 text-secondary"></i>
                        <div class="fw-semibold text-dark">No vehicles currently inside this facility.</div>
                        <small class="text-muted">Record a vehicle entry on the left to begin active gate tracking.</small>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        const now = new Date();

        vehicles.forEach(vh => {
            const entryDate = new Date(vh.entry_time.replace(' ', 'T'));
            const diffMin = Math.max(1, Math.ceil((now - entryDate) / 60000));
            const hours = Math.floor(diffMin / 60);
            const mins = diffMin % 60;
            const durText = hours > 0 ? `${hours} hr ${mins} min` : `${mins} mins`;
            const rate = (vh.vehicle_type === 'bike') ? 25 : 40;
            const estFee = Math.max(1, Math.ceil(diffMin / 60)) * rate;

            const timeFormatted = entryDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            const dateFormatted = entryDate.toLocaleDateString([], { month: 'short', day: 'numeric' });

            html += `
                <tr class="parked-vehicle-row" data-plate="${escapeHtml(vh.plate_number)}" data-ticket="${escapeHtml(vh.ticket_number)}">
                    <td class="ps-3 py-2.5">
                        <span class="d-block font-monospace fw-bold text-dark">${escapeHtml(vh.plate_number)}</span>
                        <small class="font-monospace text-muted" style="font-size:0.75rem;">${escapeHtml(vh.ticket_number)}</small>
                    </td>
                    <td class="py-2.5">
                        ${vh.vehicle_type === 'bike'
                            ? '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-bicycle me-1"></i> Bike / 2W</span>'
                            : '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-car-front-fill me-1"></i> Car / 4W</span>'
                        }
                    </td>
                    <td class="py-2.5 small">
                        <div class="text-dark fw-medium">${timeFormatted}</div>
                        <small class="text-muted">${dateFormatted}</small>
                    </td>
                    <td class="py-2.5 small">
                        <div class="fw-bold text-dark">${durText}</div>
                        <small class="text-muted">Rs. ${estFee}</small>
                    </td>
                    <td class="pe-3 py-2.5 text-end">
                        <button type="button"
                            onclick="openExitModal(${vh.id}, '${escapeHtml(vh.plate_number)}', '${escapeHtml(vh.ticket_number)}', '${vh.vehicle_type}', '${vh.entry_time}')"
                            class="btn btn-outline-danger btn-sm px-3 fw-semibold">
                            Process Exit <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    async function refreshAuditLogs() {
        try {
            const res = await fetch(`${API_URL}?logs=1&limit=6`);
            const data = await res.json();
            if (data.success && data.logs) {
                const container = document.getElementById('facilityLogsContainer');
                const facilityLogs = data.logs.filter(l => parseInt(l.facility_id) === FACILITY_ID);

                if (facilityLogs.length > 0) {
                    container.innerHTML = facilityLogs.map(log => `
                        <div class="col-12 col-md-6">
                            <div class="p-2 border rounded bg-light small d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2 text-truncate">
                                    <span class="badge ${log.action_type === 'entry' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-primary-subtle text-primary border-primary-subtle'} border p-1">
                                        <i class="bi ${log.action_type === 'entry' ? 'bi-box-arrow-in-right' : 'bi-box-arrow-right'}"></i>
                                    </span>
                                    <div class="text-truncate">
                                        <span class="fw-semibold text-dark">${escapeHtml(log.note || 'Gate Action')}</span>
                                        <span class="text-muted d-block" style="font-size:0.75rem;">Avail: <strong>${log.available_after}</strong> bays</span>
                                    </div>
                                </div>
                                <span class="text-muted font-monospace small" style="font-size:0.75rem;">${log.created_at.split(' ')[1] || ''}</span>
                            </div>
                        </div>
                    `).join('');
                }
            }
        } catch (e) {}
    }

    function filterParkedVehicles() {
        const query = document.getElementById('parkedSearchInput').value.trim().toUpperCase();
        const rows = document.querySelectorAll('.parked-vehicle-row');
        rows.forEach(r => {
            const plate = (r.getAttribute('data-plate') || '').toUpperCase();
            const ticket = (r.getAttribute('data-ticket') || '').toUpperCase();
            if (!query || plate.includes(query) || ticket.includes(query)) {
                r.style.display = '';
            } else {
                r.style.display = 'none';
            }
        });
    }

    function showAlert(type, msg) {
        const box = document.getElementById('gateAlertBox');
        const text = document.getElementById('gateAlertText');
        const icon = document.getElementById('gateAlertIcon');

        box.className = `alert alert-${type} alert-dismissible fade show mb-4 shadow-sm`;
        icon.className = `bi ${type === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger'} fs-5`;
        text.textContent = msg;
        box.classList.remove('d-none');

        setTimeout(() => {
            box.classList.add('d-none');
        }, 5000);
    }

    function closeGateAlert() {
        document.getElementById('gateAlertBox').classList.add('d-none');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    setInterval(refreshFacilityData, 5000);
    </script>
</body>
</html>

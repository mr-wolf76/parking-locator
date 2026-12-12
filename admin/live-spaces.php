<?php
$adminTitle = "Real-Time Parking Spaces Monitor";
require_once __DIR__ . '/admin_header.php';

$facilities = function_exists('getAllParkingForAdmin') ? getAllParkingForAdmin() : (function_exists('getAllParkingAdmin') ? getAllParkingAdmin() : []);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-broadcast text-success me-2"></i>Real-Time Parking Spaces Monitor
        </h4>
        <div class="text-muted small">
            Central live oversight tracking vehicle check-ins and check-outs across Kathmandu.
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?php echo $baseUrl; ?>/operator/login.php" target="_blank" class="btn btn-primary btn-sm px-3 shadow-xs">
            <i class="bi bi-shield-check me-1"></i> Gate Operator Terminals
        </a>
        <a href="<?php echo $baseUrl; ?>/find-parking.php" target="_blank" class="btn btn-outline-secondary btn-sm px-3" title="Open public view in a new tab">
            <i class="bi bi-box-arrow-up-right me-1"></i> Public Map View
        </a>
    </div>
</div>

<div class="alert alert-light border border-primary-subtle d-flex align-items-center gap-3 mb-4 p-3 shadow-xs rounded-3" role="alert">
    <div class="stat-icon-wrapper bg-primary-subtle text-primary shrink-0" style="width: 42px; height: 42px; font-size: 1.25rem;">
        <i class="bi bi-shield-lock-fill"></i>
    </div>
    <div class="small text-secondary">
        <strong class="text-dark">Production Architecture Active:</strong> Each parking facility has its own unique gate operator login credentials. Attendants record vehicle entries and exits at physical gates, which automatically stream in real-time to this central monitor and the public visitor map.
    </div>
</div>

<div class="row g-3 mb-4" id="city-overview-counters">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Total System Capacity</div>
                    <div class="h3 fw-bold text-dark mb-0" id="stat-total-cap">--</div>
                    <div class="text-muted small mt-1">Across 15 facilities</div>
                </div>
                <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                    <i class="bi bi-p-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Available Spaces Now</div>
                    <div class="h3 fw-bold text-success mb-0" id="stat-avail-spaces">--</div>
                    <div class="text-muted small mt-1"><span class="live-pulse-dot me-1"></span>Ready for parking</div>
                </div>
                <div class="stat-icon-wrapper bg-success-subtle text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Occupied Spaces</div>
                    <div class="h3 fw-bold text-danger mb-0" id="stat-occupied-spaces">--</div>
                    <div class="text-muted small mt-1">Currently parked inside</div>
                </div>
                <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                    <i class="bi bi-car-front-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">City-Wide Occupancy</div>
                    <div class="h3 fw-bold text-dark mb-0" id="stat-occupancy-rate">--%</div>
                    <div class="text-muted small mt-1">Average load</div>
                </div>
                <div class="stat-icon-wrapper bg-warning-subtle text-warning">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4" id="realtime-facilities-grid">
    <?php foreach ($facilities as $facility): ?>
        <?php $live = formatRealtimeSpacesData($facility); ?>
        <div class="col-lg-6 col-xl-4" id="attendant-col-<?php echo $facility['id']; ?>">
            <div class="card h-100 border rounded-3 p-3 bg-white attendant-card shadow-xs" id="attendant-card-<?php echo $facility['id']; ?>">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge bg-light text-muted border mb-1"><?php echo htmlspecialchars($facility['area']); ?></span>
                        <h6 class="fw-bold text-dark mb-0 text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($facility['name']); ?>">
                            <?php echo htmlspecialchars($facility['name']); ?>
                        </h6>
                    </div>
                    <span class="badge <?php echo $live['badge_class']; ?>" id="admin-badge-<?php echo $facility['id']; ?>">
                        <?php echo $live['status_text']; ?>
                    </span>
                </div>

                <div class="my-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Free Spaces</span>
                        <span class="fw-bold text-dark">
                            <span class="<?php echo $live['text_color']; ?>" id="admin-avail-<?php echo $facility['id']; ?>"><?php echo $live['available_spaces']; ?></span> / <?php echo $live['total_capacity']; ?>
                        </span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar <?php echo ($live['status_level'] === 'full' ? 'bg-danger' : ($live['status_level'] === 'limited' ? 'bg-warning' : 'bg-success')); ?>"
                             id="admin-progress-<?php echo $facility['id']; ?>"
                             role="progressbar"
                             style="width: <?php echo $live['occupancy_percent']; ?>%;"
                             aria-valuenow="<?php echo $live['occupancy_percent']; ?>" aria-valuemin="0" aria-valuemax="100">
                        </div>
                    </div>
                </div>

                <div class="row g-1 text-center small text-muted my-2 p-1 bg-light rounded border">
                    <div class="col-6 border-end">
                        <i class="bi bi-bicycle me-1"></i>Bike: <strong class="text-dark" id="admin-bike-<?php echo $facility['id']; ?>"><?php echo $live['available_bike']; ?></strong>/<?php echo $live['capacity_bike']; ?>
                    </div>
                    <div class="col-6">
                        <i class="bi bi-car-front me-1"></i>Car: <strong class="text-dark" id="admin-car-<?php echo $facility['id']; ?>"><?php echo $live['available_car']; ?></strong>/<?php echo $live['capacity_car']; ?>
                    </div>
                </div>

                <div class="pt-2 border-top mt-auto d-flex justify-content-between align-items-center">
                    <div class="small text-muted" style="font-size: 0.72rem;">
                        <i class="bi bi-clock me-1"></i>Updated: <span id="admin-updated-<?php echo $facility['id']; ?>"><?php echo date('H:i:s', strtotime($live['last_updated'])); ?></span>
                    </div>
                    <a href="<?php echo $baseUrl; ?>/operator/login.php" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2.5" style="font-size: 0.75rem;">
                        <i class="bi bi-door-open me-1"></i> Gate Terminal
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border rounded-3 bg-white p-3 shadow-xs">
    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
        <div class="fw-bold text-dark d-flex align-items-center gap-2">
            <i class="bi bi-terminal text-primary"></i> Live Gate Terminal Audit Stream (Production Logs)
        </div>
        <button type="button" class="btn btn-sm btn-light border py-0 px-2" id="btn-clear-logs">
            Clear Logs
        </button>
    </div>
    <div id="simulation-logs-container" class="font-monospace small bg-dark text-light p-3 rounded" style="height: 200px; overflow-y: auto; font-size: 0.8rem;">
        <div class="text-success">[System Ready] Gate operator streaming active. Listening for vehicle check-ins and exits across Kathmandu.</div>
    </div>
</div>

<script>
window.appBaseUrl = <?php echo json_encode($baseUrl); ?>;

document.addEventListener('DOMContentLoaded', function() {
    var logsContainer = document.getElementById('simulation-logs-container');
    var previousLoggedIds = new Set();

    function addLogEntry(message, type) {
        if (!logsContainer) return;
        var entry = document.createElement('div');
        entry.className = (type === 'entry' ? 'text-info' : (type === 'exit' ? 'text-success' : 'text-warning'));
        entry.textContent = message;
        logsContainer.prepend(entry);
    }

    function updateAdminGrid(facilities) {
        var totalCap = 0;
        var totalAvail = 0;

        facilities.forEach(function(item) {
            totalCap += parseInt(item.total_capacity || 0);
            totalAvail += parseInt(item.available_spaces || 0);

            var id = item.id;
            var badgeEl = document.getElementById('admin-badge-' + id);
            var availEl = document.getElementById('admin-avail-' + id);
            var progEl = document.getElementById('admin-progress-' + id);
            var bikeEl = document.getElementById('admin-bike-' + id);
            var carEl = document.getElementById('admin-car-' + id);
            var updatedEl = document.getElementById('admin-updated-' + id);

            if (badgeEl) {
                badgeEl.className = 'badge ' + item.badge_class;
                badgeEl.textContent = item.status_text;
            }
            if (availEl) {
                availEl.className = item.text_color;
                availEl.textContent = item.available_spaces;
            }
            if (progEl) {
                progEl.className = 'progress-bar ' + (item.status_level === 'full' ? 'bg-danger' : (item.status_level === 'limited' ? 'bg-warning' : 'bg-success'));
                progEl.style.width = item.occupancy_percent + '%';
            }
            if (bikeEl) bikeEl.textContent = item.available_bike;
            if (carEl) carEl.textContent = item.available_car;
            if (updatedEl && item.last_updated) {
                updatedEl.textContent = item.last_updated.substring(11, 19);
            }
        });

        var totalOcc = totalCap - totalAvail;
        var occPct = totalCap > 0 ? Math.round((totalOcc / totalCap) * 100) : 0;

        var statCap = document.getElementById('stat-total-cap');
        var statAvail = document.getElementById('stat-avail-spaces');
        var statOcc = document.getElementById('stat-occupied-spaces');
        var statRate = document.getElementById('stat-occupancy-rate');

        if (statCap) statCap.textContent = totalCap;
        if (statAvail) statAvail.textContent = totalAvail;
        if (statOcc) statOcc.textContent = totalOcc;
        if (statRate) statRate.textContent = occPct + '%';
    }

    function refreshAdminSpaces() {
        fetch(window.appBaseUrl + '/live-spaces.php', { cache: 'no-store' })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.success && Array.isArray(data.facilities)) {
                    updateAdminGrid(data.facilities);
                }
            })
            .catch(function(err) {});

        fetch(window.appBaseUrl + '/live-spaces.php?logs=1&limit=10', { cache: 'no-store' })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.success && Array.isArray(data.logs)) {
                    data.logs.reverse().forEach(function(log) {
                        if (!previousLoggedIds.has(log.id)) {
                            previousLoggedIds.add(log.id);
                            var timePart = log.created_at ? log.created_at.split(' ')[1] : '';
                            var logMsg = '[' + timePart + '] [' + (log.facility_name || 'Gate') + '] ' + (log.note || 'Movement recorded') + ' (Available remaining: ' + log.available_after + ')';
                            addLogEntry(logMsg, log.action_type);

                            var card = document.getElementById('attendant-card-' + log.facility_id);
                            if (card) {
                                card.classList.add('pulse-update');
                                setTimeout(function() { card.classList.remove('pulse-update'); }, 1400);
                            }
                        }
                    });
                }
            })
            .catch(function(err) {});
    }

    refreshAdminSpaces();
    setInterval(refreshAdminSpaces, 3500);

    var clearBtn = document.getElementById('btn-clear-logs');
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (logsContainer) logsContainer.innerHTML = '';
        });
    }
});
</script>

<?php
require_once __DIR__ . '/admin_footer.php';
?>

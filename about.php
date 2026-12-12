<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About | Parking Information & Locator System';

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero-section py-5">
    <div class="container py-3">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center text-xs font-semibold text-primary text-uppercase tracking-wider mb-2">
                    <i class="bi bi-info-circle-fill me-1.5"></i> Kathmandu Valley Mobility
                </div>
                <h1 class="display-6 fw-bold text-dark mb-3">About Parking Locator</h1>
                <p class="lead text-muted mb-0 mx-auto" style="max-width: 620px;">
                    A clean, practical web system designed to help drivers easily discover, compare, and navigate to designated parking spaces across Kathmandu.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="container py-5 flex-grow-1">

    <!-- 3 Key Highlights (Matching Homepage Style) -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 border p-3 rounded-3 bg-white shadow-xs">
                <div class="card-body">
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary mb-3">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Destination-Based Search</h5>
                    <p class="text-muted small mb-0">
                        Type any Kathmandu landmark or market to view nearby parking facilities sorted by proximity, complete with precise walking distances and navigation.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border p-3 rounded-3 bg-white shadow-xs">
                <div class="card-body">
                    <div class="stat-icon-wrapper bg-success-subtle text-success mb-3">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Transparent Tariffs &amp; Hours</h5>
                    <p class="text-muted small mb-0">
                        Know what you will pay before you arrive. Filter between free lots and paid facilities, with clearly posted hourly rates and operational gate timings.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border p-3 rounded-3 bg-white shadow-xs">
                <div class="card-body">
                    <div class="stat-icon-wrapper bg-info-subtle text-info mb-3">
                        <i class="bi bi-broadcast"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Live Space Availability</h5>
                    <p class="text-muted small mb-0">
                        Track vacant two-wheeler and four-wheeler bays in real time. Space counts update live as gate attendants record incoming and outgoing vehicles.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content & Quick Facts Grid -->
    <div class="row g-4 mb-5">
        <div class="col-lg-8">
            <div class="card border rounded-3 bg-white p-4 mb-4">
                <h4 class="fw-bold text-dark mb-3">The Problem We Address</h4>
                <p class="text-secondary leading-relaxed mb-3">
                    As vehicle density increases across Kathmandu Valley, finding legal and secure parking in bustling hubs like New Road, Thamel, Durbarmarg, Putalisadak, and New Baneshwor has become a daily challenge for commuters.
                </p>
                <p class="text-secondary leading-relaxed mb-0">
                    Drivers spend significant time circling crowded roads searching for a spot, causing unnecessary bottlenecks and fuel consumption. In many situations, designated municipal or private parking lots exist nearby, but drivers simply lack clear information about their exact entrance, capacity, or rates.
                </p>
            </div>

            <div class="card border rounded-3 bg-white p-4 mb-4">
                <h4 class="fw-bold text-dark mb-3">How The Locator Works</h4>
                <p class="text-secondary leading-relaxed mb-3">
                    Our platform indexes verified commercial parking lots, municipal facilities, and shopping complex basements across the valley. When you enter your destination, the locator calculates the shortest geographic distance to every facility and presents them on an interactive map.
                </p>
                <p class="text-secondary leading-relaxed mb-0">
                    Each facility listing details the number of two-wheeler and four-wheeler spots, official tariffs, operating hours, and one-click turn-by-turn navigation via GPS.
                </p>
            </div>

            <div class="card border rounded-3 bg-white p-4">
                <h4 class="fw-bold text-dark mb-3">Built With Modern Web Standards</h4>
                <div class="row g-3 text-secondary small">
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-2 border h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-layout-text-window me-1 text-primary"></i> Responsive Interface</div>
                            <p class="text-muted mb-0">Clean Bootstrap 5 styling with interactive Leaflet mapping for mobile, tablet, and desktop screens.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-2 border h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-hdd-network me-1 text-primary"></i> Live Synchronization</div>
                            <p class="text-muted mb-0">Lightweight asynchronous polling engine connecting public users with attendant gate terminals.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Coverage Summary Card -->
            <div class="card border rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3">Coverage &amp; Specifications</h5>
                <div class="small">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Coverage Area</span>
                        <span class="fw-semibold text-dark">Kathmandu &amp; Lalitpur</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Vehicles Supported</span>
                        <span class="fw-semibold text-dark">Cars &amp; Motorcycles</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Map Engine</span>
                        <span class="fw-semibold text-dark">Leaflet / OpenStreetMap</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Distance Formula</span>
                        <span class="fw-semibold text-dark">Haversine Spatial Formula</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2">
                        <span class="text-muted">Live Gate Sync</span>
                        <span class="fw-semibold text-success"><i class="bi bi-check-circle-fill me-1"></i>Active</span>
                    </div>
                </div>
            </div>

            <!-- Have Corrections / Feedback Card -->
            <div class="card border rounded-3 bg-white p-4">
                <h5 class="fw-bold text-dark mb-2">Help Us Stay Accurate</h5>
                <p class="text-muted small mb-3">
                    Notice a changed tariff, altered operating hours, or new parking facility? Let us know and we will update the records.
                </p>
                <a href="<?php echo $baseUrl; ?>/report.php" class="btn btn-outline-primary btn-sm w-100 py-2">
                    <i class="bi bi-flag me-1"></i> Report an Update
                </a>
            </div>
        </div>
    </div>

    <!-- Call to action card (Matching Homepage) -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
        <div class="card-body p-4 p-md-5 text-center">
            <h3 class="fw-bold mb-2 text-white">Ready to Find Parking?</h3>
            <p class="text-white-50 small mb-4 mx-auto" style="max-width: 500px;">
                Search popular commercial destinations across Kathmandu and view available spaces instantly.
            </p>
            <a href="<?php echo $baseUrl; ?>/find-parking.php" class="btn btn-primary px-4 py-2 fw-semibold">
                <i class="bi bi-search me-1"></i> Explore Parking Facilities
            </a>
        </div>
    </div>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

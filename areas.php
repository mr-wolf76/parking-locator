<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Parking Areas in Kathmandu | Parking Locator';
$areas = getParkingAreas();

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero-section py-5">
    <div class="container py-3">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center text-xs font-semibold text-primary text-uppercase tracking-wider mb-2">
                    <i class="bi bi-geo-alt-fill me-1.5"></i> Kathmandu Valley Locations
                </div>
                <h1 class="display-6 fw-bold text-dark mb-3">Explore Parking Areas</h1>
                <p class="lead text-muted mb-4 mx-auto" style="max-width: 600px;">
                    Select a major commercial hub or neighborhood to view all registered parking facilities, tariffs, and real-time vacancies.
                </p>

                <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
                    <?php foreach ($areas as $a): ?>
                        <a href="<?php echo $baseUrl; ?>/find-parking.php?destination=<?php echo urlencode($a['area']); ?>" class="destination-chip">
                            <?php echo htmlspecialchars($a['area']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container py-5 flex-grow-1">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h5 fw-bold text-dark mb-1">All Parking Hubs</h2>
            <p class="text-muted small mb-0">Showing <?php echo count($areas); ?> indexed areas across Kathmandu and Lalitpur</p>
        </div>
        <a href="<?php echo $baseUrl; ?>/find-parking.php" class="btn btn-outline-primary btn-sm px-3">
            <i class="bi bi-map me-1"></i> View All on Map
        </a>
    </div>

    <div class="row g-4">
        <?php foreach ($areas as $area): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border rounded-3 bg-white h-100 p-4 shadow-xs transition hover-shadow">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="h5 fw-bold text-dark mb-1"><?php echo htmlspecialchars($area['area']); ?></h3>
                            <div class="text-muted small">
                                <i class="bi bi-geo-alt text-primary me-1"></i> Kathmandu Valley
                            </div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 fw-semibold">
                            <?php echo (int)$area['total_facilities']; ?> Facilities
                        </span>
                    </div>

                    <div class="p-3 bg-light rounded-2 border mb-3 small">
                        <div class="d-flex justify-content-between mb-1.5">
                            <span class="text-muted">Paid Parking:</span>
                            <span class="fw-semibold text-dark"><?php echo (int)$area['paid_count']; ?> lots</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Free Customer Bays:</span>
                            <span class="fw-semibold text-success"><?php echo (int)$area['free_count']; ?> lots</span>
                        </div>
                    </div>

                    <div class="mt-auto d-flex gap-2">
                        <a href="<?php echo $baseUrl; ?>/find-parking.php?destination=<?php echo urlencode($area['area']); ?>" class="btn btn-primary btn-sm flex-grow-1 fw-medium">
                            <i class="bi bi-search me-1"></i> Find Parking
                        </a>
                        <a href="<?php echo $baseUrl; ?>/find-parking.php?area=<?php echo urlencode($area['area']); ?>" class="btn btn-outline-secondary btn-sm fw-medium">
                            List View
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Report Parking Information | Parking Locator';

$selectedParkingId = isset($_GET['parking_id']) ? (int)$_GET['parking_id'] : 0;
$facilities = getActiveParking();
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parkingId = isset($_POST['parking_id']) ? (int)$_POST['parking_id'] : 0;
    $issueType = isset($_POST['issue_type']) ? sanitizeInput($_POST['issue_type']) : '';
    $message = isset($_POST['message']) ? sanitizeInput($_POST['message']) : '';
    $contact = isset($_POST['reporter_contact']) ? sanitizeInput($_POST['reporter_contact']) : '';

    if ($parkingId <= 0) {
        $errorMessage = 'Please select a parking facility from the list.';
    } elseif (empty($issueType)) {
        $errorMessage = 'Please choose the category of the issue.';
    } elseif (empty($message) || strlen($message) < 5) {
        $errorMessage = 'Please describe the discrepancy clearly (minimum 5 characters).';
    } else {
        $created = createReport($parkingId, $issueType, $message, $contact);
        if ($created) {
            $successMessage = 'Thank you! Your update report has been received and will be verified by the admin team.';
            $selectedParkingId = 0;
        } else {
            $errorMessage = 'An error occurred while submitting your report. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero-section py-5">
    <div class="container py-3">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center text-xs font-semibold text-primary text-uppercase tracking-wider mb-2">
                    <i class="bi bi-flag-fill me-1.5"></i> Community Contributions
                </div>
                <h1 class="display-6 fw-bold text-dark mb-3">Report Incorrect Information</h1>
                <p class="lead text-muted mb-0 mx-auto" style="max-width: 600px;">
                    Help maintain accurate parking rates, gate timings, and entrance locations across Kathmandu Valley.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-xs" role="alert">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><?php echo htmlspecialchars($successMessage); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-xs" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                    <div><?php echo htmlspecialchars($errorMessage); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card border rounded-3 bg-white p-4 p-md-5 shadow-xs">
                <form action="<?php echo $baseUrl; ?>/report.php" method="POST" id="report-issue-form">
                    <div class="mb-3">
                        <label for="report-parking-id" class="form-label small fw-semibold text-dark mb-1">
                            Parking Facility <span class="text-danger">*</span>
                        </label>
                        <select name="parking_id" id="report-parking-id" class="form-select" required>
                            <option value="">-- Select parking facility --</option>
                            <?php foreach ($facilities as $fac): ?>
                                <option value="<?php echo $fac['id']; ?>" <?php echo ($selectedParkingId === (int)$fac['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($fac['name']); ?> (<?php echo htmlspecialchars($fac['area']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="report-issue-type" class="form-label small fw-semibold text-dark mb-1">
                            Type of Update <span class="text-danger">*</span>
                        </label>
                        <select name="issue_type" id="report-issue-type" class="form-select" required>
                            <option value="">-- Choose what needs updating --</option>
                            <option value="Incorrect fee">Changed parking fee or rates</option>
                            <option value="Incorrect opening hours">Changed operating hours / gate closure</option>
                            <option value="Incorrect location">Incorrect entrance pin or coordinates</option>
                            <option value="Parking no longer available">Facility permanently closed</option>
                            <option value="Other">Other update or note</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="report-message" class="form-label small fw-semibold text-dark mb-1">
                            Details <span class="text-danger">*</span>
                        </label>
                        <textarea name="message" id="report-message" rows="4" class="form-control" placeholder="Describe the current correct details (e.g. Rate is Rs. 25/hr for bikes, gate opens at 7 AM, etc.)" required></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="report-contact" class="form-label small fw-semibold text-dark mb-1">
                            Your Contact <span class="text-muted fw-normal">(Optional)</span>
                        </label>
                        <input type="text" name="reporter_contact" id="report-contact" class="form-control" placeholder="Email or mobile number">
                        <div class="form-text small text-muted">Used only if our verification team needs to confirm details.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="submit-report-btn">
                            <i class="bi bi-send me-1"></i> Submit Information
                        </button>
                        <a href="<?php echo $baseUrl; ?>/find-parking.php" class="btn btn-light border px-3">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

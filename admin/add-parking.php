<?php
$adminTitle = 'Add Parking Facility | Parking Locator Admin';
require_once __DIR__ . '/admin_header.php';

$errorMessage = '';
$successMessage = '';
$createdOperatorInfo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $area = sanitizeInput($_POST['area'] ?? '');
    $latitude = filter_var($_POST['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'] ?? '', FILTER_VALIDATE_FLOAT);
    $paymentType = sanitizeInput($_POST['payment_type'] ?? 'paid');
    $parkingFee = sanitizeInput($_POST['parking_fee'] ?? '');
    $vehicleType = sanitizeInput($_POST['vehicle_type'] ?? 'both');
    $openingTime = sanitizeInput($_POST['opening_time'] ?? '07:00');
    $closingTime = sanitizeInput($_POST['closing_time'] ?? '21:00');
    $contact = sanitizeInput($_POST['contact'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? 'active');
    $lastVerified = sanitizeInput($_POST['last_verified'] ?? date('Y-m-d'));

    $capBike = max(0, (int)($_POST['capacity_bike'] ?? 30));
    $availBike = max(0, min($capBike, (int)($_POST['available_bike'] ?? 12)));
    $capCar = max(0, (int)($_POST['capacity_car'] ?? 20));
    $availCar = max(0, min($capCar, (int)($_POST['available_car'] ?? 8)));
    $totalCapacity = $capBike + $capCar;
    $availableSpaces = $availBike + $availCar;

    $createOperator = !empty($_POST['create_operator']);
    $opName = sanitizeInput($_POST['operator_name'] ?? '');
    $opGate = sanitizeInput($_POST['operator_gate'] ?? 'Main Gate');
    $opUsername = sanitizeInput($_POST['operator_username'] ?? '');
    $opPassword = $_POST['operator_password'] ?? '';
    $opPhone = sanitizeInput($_POST['operator_phone'] ?? '');
    $opStatus = sanitizeInput($_POST['operator_status'] ?? 'active');

    if (empty($name) || empty($address) || empty($area)) {
        $errorMessage = 'Name, address, and area are required fields.';
    } elseif ($latitude === false || $longitude === false) {
        $errorMessage = 'Please provide valid decimal coordinates for latitude and longitude.';
    } elseif ($latitude < 27.0 || $latitude > 28.0 || $longitude < 85.0 || $longitude > 86.0) {
        $errorMessage = 'Coordinates must fall within the Kathmandu Valley geographic boundary.';
    } elseif ($createOperator && empty($opUsername)) {
        $errorMessage = 'Please specify a username for the gate operator account.';
    } elseif ($createOperator && !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $opUsername)) {
        $errorMessage = 'Operator username must be 3-30 characters long and contain only letters, numbers, and underscores.';
    } elseif ($createOperator && empty($opPassword)) {
        $errorMessage = 'Please specify a password for the gate operator account.';
    } elseif ($createOperator && strlen($opPassword) < 4) {
        $errorMessage = 'Gate operator password must be at least 4 characters long.';
    } elseif ($createOperator && getFacilityOperatorByUsername($opUsername)) {
        $errorMessage = 'The gate operator username "' . htmlspecialchars($opUsername) . '" is already registered. Please choose another username.';
    } else {
        $imageName = null;
        if (isset($_FILES['parking_image']) && $_FILES['parking_image']['error'] === UPLOAD_ERR_OK) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $fileTmp = $_FILES['parking_image']['tmp_name'];
            $fileOrigName = $_FILES['parking_image']['name'];
            $ext = strtolower(pathinfo($fileOrigName, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExtensions)) {
                $errorMessage = 'Invalid image file type. Allowed formats: JPG, JPEG, PNG, WEBP.';
            } elseif ($_FILES['parking_image']['size'] > 5 * 1024 * 1024) {
                $errorMessage = 'Image file size must be less than 5MB.';
            } else {
                $uploadDir = dirname(__DIR__) . '/uploads/parking/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $imageName = 'parking_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($fileTmp, $uploadDir . $imageName)) {
                    $errorMessage = 'Failed to save uploaded image.';
                    $imageName = null;
                }
            }
        }

        if (empty($errorMessage)) {
            $newFacilityId = createParking([
                'name' => $name,
                'address' => $address,
                'area' => $area,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'payment_type' => $paymentType,
                'parking_fee' => $parkingFee,
                'vehicle_type' => $vehicleType,
                'total_capacity' => $totalCapacity,
                'available_spaces' => $availableSpaces,
                'capacity_bike' => $capBike,
                'available_bike' => $availBike,
                'capacity_car' => $capCar,
                'available_car' => $availCar,
                'opening_time' => strlen($openingTime) === 5 ? $openingTime . ':00' : $openingTime,
                'closing_time' => strlen($closingTime) === 5 ? $closingTime . ':00' : $closingTime,
                'contact' => $contact,
                'description' => $description,
                'image' => $imageName,
                'status' => $status,
                'last_verified' => $lastVerified
            ]);

            if ($newFacilityId) {
                $successMessage = 'Parking facility "' . htmlspecialchars($name) . '" has been created successfully.';

                if ($createOperator) {
                    $finalOpName = !empty($opName) ? $opName : ($name . ' Attendant');
                    $finalGate = !empty($opGate) ? $opGate : 'Main Barrier Gate';
                    $opCreated = createFacilityOperator(
                        $newFacilityId,
                        $opUsername,
                        $opPassword,
                        $finalOpName,
                        $finalGate,
                        $opPhone,
                        $opStatus
                    );

                    if ($opCreated) {
                        $createdOperatorInfo = [
                            'facility_name' => $name,
                            'operator_name' => $finalOpName,
                            'gate_name' => $finalGate,
                            'username' => $opUsername,
                            'password' => $opPassword
                        ];
                    }
                }
            } else {
                $errorMessage = 'Database insertion failed. Please check your data and try again.';
            }
        }
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Add Parking Facility</h1>
        <p class="text-muted small mb-0">Register a new parking lot and provision its gate terminal operator login.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo adminUrl('/admin/operators.php'); ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-shield-lock me-1"></i> All Gate Operators
        </a>
        <a href="<?php echo adminUrl('/admin/parking.php'); ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Facilities List
        </a>
    </div>
</div>

<?php if (!empty($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <span class="fw-bold"><?php echo htmlspecialchars($successMessage); ?></span>
        </div>

        <?php if ($createdOperatorInfo): ?>
            <div class="p-3 bg-white rounded border border-success-subtle mt-3 text-dark">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                    <span class="fw-bold text-success">
                        <i class="bi bi-shield-check me-1"></i> Gate Operator Login Provisioned
                    </span>
                    <a href="<?php echo $baseUrl; ?>/operator/login.php" target="_blank" class="btn btn-sm btn-outline-success">
                        Open Operator Terminal <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </a>
                </div>
                <div class="row g-2 small">
                    <div class="col-sm-6">
                        <span class="text-muted">Assigned Facility:</span>
                        <span class="fw-semibold ms-1"><?php echo htmlspecialchars($createdOperatorInfo['facility_name']); ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Gate / Terminal:</span>
                        <span class="fw-semibold ms-1"><?php echo htmlspecialchars($createdOperatorInfo['gate_name']); ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Login Username:</span>
                        <code class="px-2 py-0.5 bg-light rounded text-primary fw-bold ms-1 font-monospace"><?php echo htmlspecialchars($createdOperatorInfo['username']); ?></code>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Login Password:</span>
                        <code class="px-2 py-0.5 bg-light rounded text-danger fw-bold ms-1 font-monospace"><?php echo htmlspecialchars($createdOperatorInfo['password']); ?></code>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errorMessage)): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div><?php echo htmlspecialchars($errorMessage); ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form action="<?php echo adminUrl('/admin/add-parking.php'); ?>" method="POST" enctype="multipart/form-data" id="add-parking-form">
    <?php if (!empty(getActiveAdminToken())): ?>
        <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
    <?php endif; ?>
    <?php if (session_id()): ?>
        <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
    <?php endif; ?>

    <div class="card border rounded-3 bg-white p-4 mb-4">
        <h5 class="fw-bold text-dark mb-3">1. Facility Information</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="fac-name" class="form-label fw-semibold small text-dark">Facility Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="fac-name" class="form-control" placeholder="e.g. Chhaya Center Underground Parking" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-area" class="form-label fw-semibold small text-dark">Area / Locality <span class="text-danger">*</span></label>
                <input type="text" name="area" id="fac-area" class="form-control" placeholder="e.g. Thamel, New Road, Baneshwor" required value="<?php echo htmlspecialchars($_POST['area'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-status" class="form-label fw-semibold small text-dark">Status</label>
                <select name="status" id="fac-status" class="form-select">
                    <option value="active" <?php echo (($_POST['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active (Visible to users)</option>
                    <option value="inactive" <?php echo (($_POST['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                </select>
            </div>

            <div class="col-12">
                <label for="fac-address" class="form-label fw-semibold small text-dark">Street Address <span class="text-danger">*</span></label>
                <input type="text" name="address" id="fac-address" class="form-control" placeholder="e.g. Amrit Marg, Thamel, Kathmandu" required value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
            </div>

            <div class="col-md-6">
                <label for="fac-lat" class="form-label fw-semibold small text-dark">Latitude (Decimal) <span class="text-danger">*</span></label>
                <input type="number" step="0.00000001" name="latitude" id="fac-lat" class="form-control" placeholder="27.71490000" required value="<?php echo htmlspecialchars($_POST['latitude'] ?? ''); ?>">
            </div>

            <div class="col-md-6">
                <label for="fac-lng" class="form-label fw-semibold small text-dark">Longitude (Decimal) <span class="text-danger">*</span></label>
                <input type="number" step="0.00000001" name="longitude" id="fac-lng" class="form-control" placeholder="85.31220000" required value="<?php echo htmlspecialchars($_POST['longitude'] ?? ''); ?>">
            </div>

            <div class="col-md-4">
                <label for="fac-payment" class="form-label fw-semibold small text-dark">Payment Type</label>
                <select name="payment_type" id="fac-payment" class="form-select">
                    <option value="paid" <?php echo (($_POST['payment_type'] ?? 'paid') === 'paid') ? 'selected' : ''; ?>>Paid Facility</option>
                    <option value="free" <?php echo (($_POST['payment_type'] ?? '') === 'free') ? 'selected' : ''; ?>>Free Public/Customer Parking</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="fac-vehicle" class="form-label fw-semibold small text-dark">Allowed Vehicle Category</label>
                <select name="vehicle_type" id="fac-vehicle" class="form-select">
                    <option value="both" <?php echo (($_POST['vehicle_type'] ?? 'both') === 'both') ? 'selected' : ''; ?>>Both Cars &amp; Motorcycles</option>
                    <option value="car" <?php echo (($_POST['vehicle_type'] ?? '') === 'car') ? 'selected' : ''; ?>>Cars Only</option>
                    <option value="motorcycle" <?php echo (($_POST['vehicle_type'] ?? '') === 'motorcycle') ? 'selected' : ''; ?>>Motorcycles / Scooters Only</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="fac-fee" class="form-label fw-semibold small text-dark">Parking Fee Specification</label>
                <input type="text" name="parking_fee" id="fac-fee" class="form-control" placeholder="e.g. Rs. 50/hr (Car), Rs. 25/hr (Bike)" value="<?php echo htmlspecialchars($_POST['parking_fee'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-open" class="form-label fw-semibold small text-dark">Opening Time</label>
                <input type="time" name="opening_time" id="fac-open" class="form-control" value="<?php echo htmlspecialchars($_POST['opening_time'] ?? '07:00'); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-close" class="form-label fw-semibold small text-dark">Closing Time</label>
                <input type="time" name="closing_time" id="fac-close" class="form-control" value="<?php echo htmlspecialchars($_POST['closing_time'] ?? '21:00'); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-contact" class="form-label fw-semibold small text-dark">Contact Phone</label>
                <input type="text" name="contact" id="fac-contact" class="form-control" placeholder="e.g. 01-4256789" value="<?php echo htmlspecialchars($_POST['contact'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-verified" class="form-label fw-semibold small text-dark">Last Verified Date <span class="text-danger">*</span></label>
                <input type="date" name="last_verified" id="fac-verified" class="form-control" value="<?php echo htmlspecialchars($_POST['last_verified'] ?? date('Y-m-d')); ?>" required>
            </div>

            <div class="col-12">
                <label for="fac-desc" class="form-label fw-semibold small text-dark">Description &amp; Operational Notes</label>
                <textarea name="description" id="fac-desc" rows="2" class="form-control" placeholder="Security arrangements, basement entrance details, multi-level layout..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div class="col-md-6">
                <label for="parking-image-input" class="form-label fw-semibold small text-dark">Facility Photo (Optional)</label>
                <input type="file" name="parking_image" id="parking-image-input" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-text small text-muted">Supports JPG, PNG, WEBP up to 5MB.</div>
            </div>

            <div class="col-md-6">
                <div class="image-preview-box">
                    <span id="image-preview-placeholder" class="text-muted small">Photo preview will appear here</span>
                    <img id="image-preview" src="" alt="Preview" class="d-none">
                </div>
            </div>
        </div>
    </div>

    <div class="card border rounded-3 bg-white p-4 mb-4">
        <h5 class="fw-bold text-dark mb-1">2. Capacity &amp; Space Baseline</h5>
        <p class="text-muted small mb-3">Define the vehicle slot quotas and initial vacant space counts for live monitoring.</p>
        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <label for="cap-bike" class="form-label fw-semibold small text-dark">Two-Wheeler Capacity</label>
                <input type="number" min="0" name="capacity_bike" id="cap-bike" class="form-control" value="<?php echo htmlspecialchars($_POST['capacity_bike'] ?? '30'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="avail-bike" class="form-label fw-semibold small text-dark">Two-Wheeler Available</label>
                <input type="number" min="0" name="available_bike" id="avail-bike" class="form-control" value="<?php echo htmlspecialchars($_POST['available_bike'] ?? '12'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="cap-car" class="form-label fw-semibold small text-dark">Four-Wheeler Capacity</label>
                <input type="number" min="0" name="capacity_car" id="cap-car" class="form-control" value="<?php echo htmlspecialchars($_POST['capacity_car'] ?? '20'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="avail-car" class="form-label fw-semibold small text-dark">Four-Wheeler Available</label>
                <input type="number" min="0" name="available_car" id="avail-car" class="form-control" value="<?php echo htmlspecialchars($_POST['available_car'] ?? '8'); ?>">
            </div>
        </div>
    </div>

    <div class="card border rounded-3 bg-white p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-1">3. Gate Operator Terminal Login</h5>
                <p class="text-muted small mb-0">Provision credentials so gate personnel can operate the terminal and log real-time vehicle entry/exit.</p>
            </div>
            <div class="form-check form-switch fs-5">
                <input class="form-check-input" type="checkbox" name="create_operator" id="create-operator-toggle" value="1" <?php echo (!isset($_POST['name']) || !empty($_POST['create_operator'])) ? 'checked' : ''; ?>>
            </div>
        </div>

        <div id="operator-fields-container">
            <div class="p-3 bg-light rounded-3 border">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="op-name" class="form-label fw-semibold small text-dark">Attendant / Operator Name</label>
                        <input type="text" name="operator_name" id="op-name" class="form-control" placeholder="e.g. Ramesh Thapa" value="<?php echo htmlspecialchars($_POST['operator_name'] ?? ''); ?>">
                        <div class="form-text small text-muted">Leave blank to use "[Facility Name] Attendant".</div>
                    </div>

                    <div class="col-md-6">
                        <label for="op-gate" class="form-label fw-semibold small text-dark">Gate / Barrier Designation</label>
                        <input type="text" name="operator_gate" id="op-gate" class="form-control" placeholder="e.g. Main Gate Barrier #1" value="<?php echo htmlspecialchars($_POST['operator_gate'] ?? 'Main Gate'); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="op-username" class="form-label fw-semibold small text-dark">Operator Username <span class="text-danger">*</span></label>
                        <input type="text" name="operator_username" id="op-username" class="form-control font-monospace" placeholder="e.g. op_chhaya" autocomplete="off" value="<?php echo htmlspecialchars($_POST['operator_username'] ?? ''); ?>">
                        <div class="form-text small text-muted">Used to sign in at /operator/login.php.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="op-password" class="form-label fw-semibold small text-dark">Operator Password <span class="text-danger">*</span></label>
                        <input type="password" name="operator_password" id="op-password" class="form-control font-monospace" placeholder="Minimum 4 characters" autocomplete="new-password" value="<?php echo htmlspecialchars($_POST['operator_password'] ?? ''); ?>">
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <label for="op-phone" class="form-label fw-semibold small text-dark">Contact Phone</label>
                        <input type="text" name="operator_phone" id="op-phone" class="form-control" placeholder="9841..." value="<?php echo htmlspecialchars($_POST['operator_phone'] ?? ''); ?>">
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <label for="op-status" class="form-label fw-semibold small text-dark">Account Status</label>
                        <select name="operator_status" id="op-status" class="form-select">
                            <option value="active" <?php echo (($_POST['operator_status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (($_POST['operator_status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border rounded-3 bg-white p-3 d-flex flex-row justify-content-between align-items-center">
        <a href="<?php echo adminUrl('/admin/parking.php'); ?>" class="btn btn-light border px-3">
            Cancel
        </a>
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="bi bi-check-lg me-1"></i> Create Parking Facility &amp; Gate Login
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('create-operator-toggle');
    var container = document.getElementById('operator-fields-container');

    function updateOperatorState() {
        if (!toggle || !container) return;
        if (toggle.checked) {
            container.style.opacity = '1';
            container.style.pointerEvents = 'auto';
        } else {
            container.style.opacity = '0.4';
            container.style.pointerEvents = 'none';
        }
    }

    if (toggle) {
        toggle.addEventListener('change', updateOperatorState);
    }

    var imgInput = document.getElementById('parking-image-input');
    var imgPreview = document.getElementById('image-preview');
    var imgPlaceholder = document.getElementById('image-preview-placeholder');

    if (imgInput && imgPreview && imgPlaceholder) {
        imgInput.addEventListener('change', function(e) {
            var file = e.target.files && e.target.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(evt) {
                    imgPreview.src = evt.target.result;
                    imgPreview.classList.remove('d-none');
                    imgPlaceholder.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    updateOperatorState();
});
</script>

<?php
require_once __DIR__ . '/admin_footer.php';
?>

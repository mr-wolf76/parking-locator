<?php
$adminTitle = 'Edit Parking Facility | Parking Locator Admin';
require_once __DIR__ . '/admin_header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$facility = getParkingById($id);

if (!$facility) {
    echo '<div class="alert alert-danger">Facility not found.</div>';
    require_once __DIR__ . '/admin_footer.php';
    exit;
}

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitizeInput($_POST['form_action'] ?? 'update_facility');

    if ($action === 'add_operator') {
        $opUsername = sanitizeInput($_POST['new_op_username'] ?? '');
        $opPassword = $_POST['new_op_password'] ?? '';
        $opName = sanitizeInput($_POST['new_op_name'] ?? '');
        $opGate = sanitizeInput($_POST['new_op_gate'] ?? 'Main Gate');
        $opPhone = sanitizeInput($_POST['new_op_phone'] ?? '');
        $opStatus = sanitizeInput($_POST['new_op_status'] ?? 'active');

        if (empty($opUsername)) {
            $errorMessage = 'Please provide a username for the new gate operator.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $opUsername)) {
            $errorMessage = 'Operator username must be 3-30 characters long and contain only letters, numbers, and underscores.';
        } elseif (empty($opPassword) || strlen($opPassword) < 4) {
            $errorMessage = 'Operator password must be at least 4 characters long.';
        } elseif (getFacilityOperatorByUsername($opUsername)) {
            $errorMessage = 'The username "' . htmlspecialchars($opUsername) . '" is already taken.';
        } else {
            $finalOpName = !empty($opName) ? $opName : ($facility['name'] . ' Attendant');
            $createdOp = createFacilityOperator($id, $opUsername, $opPassword, $finalOpName, $opGate, $opPhone, $opStatus);
            if ($createdOp) {
                $successMessage = 'Gate operator account "' . htmlspecialchars($opUsername) . '" created successfully for this facility.';
            } else {
                $errorMessage = 'Failed to create gate operator account in database.';
            }
        }
    } elseif ($action === 'update_operator') {
        $opId = (int)($_POST['operator_id'] ?? 0);
        $opName = sanitizeInput($_POST['edit_op_name'] ?? '');
        $opGate = sanitizeInput($_POST['edit_op_gate'] ?? 'Main Gate');
        $opPhone = sanitizeInput($_POST['edit_op_phone'] ?? '');
        $opStatus = sanitizeInput($_POST['edit_op_status'] ?? 'active');
        $opNewPass = $_POST['edit_op_password'] ?? '';

        $updateData = [
            'operator_name' => $opName,
            'gate_name' => $opGate,
            'contact_number' => $opPhone,
            'status' => $opStatus
        ];
        if (!empty($opNewPass)) {
            if (strlen($opNewPass) < 4) {
                $errorMessage = 'Password must be at least 4 characters long.';
            } else {
                $updateData['password'] = $opNewPass;
            }
        }

        if (empty($errorMessage)) {
            if (updateFacilityOperator($opId, $updateData)) {
                $successMessage = 'Gate operator details updated successfully.';
            } else {
                $errorMessage = 'Failed to update operator details.';
            }
        }
    } elseif ($action === 'delete_operator') {
        $opId = (int)($_POST['operator_id'] ?? 0);
        if (deleteFacilityOperator($opId)) {
            $successMessage = 'Gate operator account removed.';
        } else {
            $errorMessage = 'Failed to remove operator account.';
        }
    } else {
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

        $capacityBike = max(0, (int)($_POST['capacity_bike'] ?? 30));
        $availableBike = max(0, min($capacityBike, (int)($_POST['available_bike'] ?? 10)));
        $capacityCar = max(0, (int)($_POST['capacity_car'] ?? 20));
        $availableCar = max(0, min($capacityCar, (int)($_POST['available_car'] ?? 5)));
        $totalCapacity = $capacityBike + $capacityCar;
        $availableSpaces = $availableBike + $availableCar;

        if (empty($name) || empty($address) || empty($area)) {
            $errorMessage = 'Name, address, and area are required.';
        } elseif ($latitude === false || $longitude === false) {
            $errorMessage = 'Please provide valid decimal coordinates.';
        } else {
            $imageName = $facility['image'];

            if (isset($_FILES['parking_image']) && $_FILES['parking_image']['error'] === UPLOAD_ERR_OK) {
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $fileTmp = $_FILES['parking_image']['tmp_name'];
                $fileOrigName = $_FILES['parking_image']['name'];
                $ext = strtolower(pathinfo($fileOrigName, PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedExtensions)) {
                    $errorMessage = 'Invalid image file format. Allowed: JPG, JPEG, PNG, WEBP.';
                } elseif ($_FILES['parking_image']['size'] > 5 * 1024 * 1024) {
                    $errorMessage = 'Image size must be under 5MB.';
                } else {
                    $uploadDir = dirname(__DIR__) . '/uploads/parking/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newImageName = 'parking_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (move_uploaded_file($fileTmp, $uploadDir . $newImageName)) {
                        if (!empty($facility['image']) && file_exists($uploadDir . $facility['image'])) {
                            @unlink($uploadDir . $facility['image']);
                        }
                        $imageName = $newImageName;
                    } else {
                        $errorMessage = 'Failed to upload new image.';
                    }
                }
            }

            if (empty($errorMessage)) {
                $updated = updateParking($id, [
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
                    'capacity_bike' => $capacityBike,
                    'available_bike' => $availableBike,
                    'capacity_car' => $capacityCar,
                    'available_car' => $availableCar,
                    'opening_time' => strlen($openingTime) === 5 ? $openingTime . ':00' : $openingTime,
                    'closing_time' => strlen($closingTime) === 5 ? $closingTime . ':00' : $closingTime,
                    'contact' => $contact,
                    'description' => $description,
                    'image' => $imageName,
                    'status' => $status,
                    'last_verified' => $lastVerified
                ]);

                if ($updated) {
                    $successMessage = 'Parking information updated successfully.';
                    $facility = getParkingById($id);
                } else {
                    $errorMessage = 'Update operation failed. Please check database connectivity.';
                }
            }
        }
    }
}

$facilityOperators = getOperatorsByFacilityId($id);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Edit Parking Facility</h1>
        <p class="text-muted small mb-0">Manage details and gate operator terminal logins for #<?php echo $facility['id']; ?> - <?php echo htmlspecialchars($facility['name']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo $baseUrl; ?>/parking-details.php?id=<?php echo $facility['id']; ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-eye me-1"></i> Public View
        </a>
        <a href="<?php echo adminUrl('/admin/parking.php'); ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Facilities List
        </a>
    </div>
</div>

<?php if (!empty($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div><?php echo htmlspecialchars($successMessage); ?></div>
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

<div class="card border rounded-3 bg-white p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-1">Gate Operator Logins for this Space</h5>
            <p class="text-muted small mb-0">Personnel assigned to this facility who can log in to the gate barrier terminal.</p>
        </div>
        <a href="<?php echo $baseUrl; ?>/operator/login.php" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-shield-check me-1"></i> Test Gate Login
        </a>
    </div>

    <?php if (empty($facilityOperators)): ?>
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-info-circle-fill"></i>
            <div>No gate operator login is currently assigned to this parking facility. You can provision one below.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive mb-4">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Username</th>
                        <th>Attendant Name</th>
                        <th>Gate Barrier</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($facilityOperators as $op): ?>
                        <tr>
                            <td>
                                <code class="px-2 py-1 bg-light rounded text-primary fw-bold font-monospace"><?php echo htmlspecialchars($op['username']); ?></code>
                            </td>
                            <td class="fw-semibold text-dark"><?php echo htmlspecialchars($op['operator_name']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($op['gate_name']); ?></span></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($op['contact_number'] ?: '—'); ?></td>
                            <td>
                                <?php if ($op['status'] === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-op-<?php echo $op['id']; ?>">
                                    <i class="bi bi-pencil me-1"></i> Edit / Reset Password
                                </button>
                                <form action="<?php echo adminUrl('/admin/edit-parking.php?id=' . $facility['id']); ?>" method="POST" class="d-inline" onsubmit="return confirm('Remove this gate operator account?');">
                                    <input type="hidden" name="form_action" value="delete_operator">
                                    <input type="hidden" name="operator_id" value="<?php echo $op['id']; ?>">
                                    <?php if (!empty(getActiveAdminToken())): ?>
                                        <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
                                    <?php endif; ?>
                                    <?php if (session_id()): ?>
                                        <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete operator">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-op-<?php echo $op['id']; ?>">
                            <td colspan="6" class="p-3 bg-light">
                                <form action="<?php echo adminUrl('/admin/edit-parking.php?id=' . $facility['id']); ?>" method="POST" class="row g-2 align-items-end">
                                    <input type="hidden" name="form_action" value="update_operator">
                                    <input type="hidden" name="operator_id" value="<?php echo $op['id']; ?>">
                                    <?php if (!empty(getActiveAdminToken())): ?>
                                        <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
                                    <?php endif; ?>
                                    <?php if (session_id()): ?>
                                        <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
                                    <?php endif; ?>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Attendant Name</label>
                                        <input type="text" name="edit_op_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['operator_name']); ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">Gate Barrier</label>
                                        <input type="text" name="edit_op_gate" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['gate_name']); ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">Contact Phone</label>
                                        <input type="text" name="edit_op_phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['contact_number'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">Status</label>
                                        <select name="edit_op_status" class="form-select form-select-sm">
                                            <option value="active" <?php echo ($op['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo ($op['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">New Password (optional)</label>
                                        <input type="password" name="edit_op_password" class="form-control form-control-sm font-monospace" placeholder="Leave empty to keep">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="submit" class="btn btn-sm btn-primary w-100">Save</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="border-top pt-3">
        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#create-op-panel">
            <i class="bi bi-plus-circle me-1"></i> Provision Additional Gate Operator for this Facility
        </button>

        <div class="collapse mt-3" id="create-op-panel">
            <div class="p-3 bg-light rounded-3 border">
                <h6 class="fw-bold text-dark mb-2">Create New Gate Operator Account</h6>
                <form action="<?php echo adminUrl('/admin/edit-parking.php?id=' . $facility['id']); ?>" method="POST" class="row g-3">
                    <input type="hidden" name="form_action" value="add_operator">
                    <?php if (!empty(getActiveAdminToken())): ?>
                        <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
                    <?php endif; ?>
                    <?php if (session_id()): ?>
                        <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
                    <?php endif; ?>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Attendant Name</label>
                        <input type="text" name="new_op_name" class="form-control form-control-sm" placeholder="e.g. Ram Bahadur" value="<?php echo htmlspecialchars($facility['name'] . ' Attendant'); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Gate / Barrier</label>
                        <input type="text" name="new_op_gate" class="form-control form-control-sm" placeholder="e.g. West Barrier Gate" value="Main Gate" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="new_op_username" class="form-control form-control-sm font-monospace" placeholder="e.g. op_gate2" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="new_op_password" class="form-control form-control-sm font-monospace" placeholder="Min 4 chars" required autocomplete="new-password">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="new_op_phone" class="form-control form-control-sm" placeholder="9841...">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="bi bi-shield-plus me-1"></i> Provision Gate Login
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border rounded-3 bg-white p-4">
    <h5 class="fw-bold text-dark mb-3">Facility Specifications</h5>
    <form action="<?php echo adminUrl('/admin/edit-parking.php?id=' . $facility['id']); ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="update_facility">
        <?php if (!empty(getActiveAdminToken())): ?>
            <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
        <?php endif; ?>
        <?php if (session_id()): ?>
            <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="fac-name" class="form-label fw-semibold small text-dark">Facility Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="fac-name" class="form-control" value="<?php echo htmlspecialchars($facility['name']); ?>" required>
            </div>

            <div class="col-md-3">
                <label for="fac-area" class="form-label fw-semibold small text-dark">Area / Locality <span class="text-danger">*</span></label>
                <input type="text" name="area" id="fac-area" class="form-control" value="<?php echo htmlspecialchars($facility['area']); ?>" required>
            </div>

            <div class="col-md-3">
                <label for="fac-status" class="form-label fw-semibold small text-dark">Status</label>
                <select name="status" id="fac-status" class="form-select">
                    <option value="active" <?php echo ($facility['status'] === 'active') ? 'selected' : ''; ?>>Active (Visible to users)</option>
                    <option value="inactive" <?php echo ($facility['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                </select>
            </div>

            <div class="col-12">
                <label for="fac-address" class="form-label fw-semibold small text-dark">Street Address <span class="text-danger">*</span></label>
                <input type="text" name="address" id="fac-address" class="form-control" value="<?php echo htmlspecialchars($facility['address']); ?>" required>
            </div>

            <div class="col-md-6">
                <label for="fac-lat" class="form-label fw-semibold small text-dark">Latitude (Decimal) <span class="text-danger">*</span></label>
                <input type="number" step="0.00000001" name="latitude" id="fac-lat" class="form-control" value="<?php echo htmlspecialchars($facility['latitude']); ?>" required>
            </div>

            <div class="col-md-6">
                <label for="fac-lng" class="form-label fw-semibold small text-dark">Longitude (Decimal) <span class="text-danger">*</span></label>
                <input type="number" step="0.00000001" name="longitude" id="fac-lng" class="form-control" value="<?php echo htmlspecialchars($facility['longitude']); ?>" required>
            </div>

            <div class="col-md-3 col-sm-6">
                <label for="cap-bike" class="form-label fw-semibold small text-dark">Two-Wheeler Capacity</label>
                <input type="number" min="0" name="capacity_bike" id="cap-bike" class="form-control" value="<?php echo htmlspecialchars($facility['capacity_bike'] ?? '30'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="avail-bike" class="form-label fw-semibold small text-dark">Two-Wheeler Available</label>
                <input type="number" min="0" name="available_bike" id="avail-bike" class="form-control" value="<?php echo htmlspecialchars($facility['available_bike'] ?? '12'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="cap-car" class="form-label fw-semibold small text-dark">Four-Wheeler Capacity</label>
                <input type="number" min="0" name="capacity_car" id="cap-car" class="form-control" value="<?php echo htmlspecialchars($facility['capacity_car'] ?? '20'); ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label for="avail-car" class="form-label fw-semibold small text-dark">Four-Wheeler Available</label>
                <input type="number" min="0" name="available_car" id="avail-car" class="form-control" value="<?php echo htmlspecialchars($facility['available_car'] ?? '8'); ?>">
            </div>

            <div class="col-md-4">
                <label for="fac-payment" class="form-label fw-semibold small text-dark">Payment Type</label>
                <select name="payment_type" id="fac-payment" class="form-select">
                    <option value="paid" <?php echo ($facility['payment_type'] === 'paid') ? 'selected' : ''; ?>>Paid Facility</option>
                    <option value="free" <?php echo ($facility['payment_type'] === 'free') ? 'selected' : ''; ?>>Free Public/Customer Parking</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="fac-vehicle" class="form-label fw-semibold small text-dark">Allowed Vehicle Category</label>
                <select name="vehicle_type" id="fac-vehicle" class="form-select">
                    <option value="both" <?php echo ($facility['vehicle_type'] === 'both') ? 'selected' : ''; ?>>Both Cars &amp; Motorcycles</option>
                    <option value="car" <?php echo ($facility['vehicle_type'] === 'car') ? 'selected' : ''; ?>>Cars Only</option>
                    <option value="motorcycle" <?php echo ($facility['vehicle_type'] === 'motorcycle') ? 'selected' : ''; ?>>Motorcycles / Scooters Only</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="fac-fee" class="form-label fw-semibold small text-dark">Parking Fee Specification</label>
                <input type="text" name="parking_fee" id="fac-fee" class="form-control" value="<?php echo htmlspecialchars($facility['parking_fee'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-open" class="form-label fw-semibold small text-dark">Opening Time</label>
                <input type="time" name="opening_time" id="fac-open" class="form-control" value="<?php echo substr($facility['opening_time'] ?? '07:00', 0, 5); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-close" class="form-label fw-semibold small text-dark">Closing Time</label>
                <input type="time" name="closing_time" id="fac-close" class="form-control" value="<?php echo substr($facility['closing_time'] ?? '21:00', 0, 5); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-contact" class="form-label fw-semibold small text-dark">Contact Phone</label>
                <input type="text" name="contact" id="fac-contact" class="form-control" value="<?php echo htmlspecialchars($facility['contact'] ?? ''); ?>">
            </div>

            <div class="col-md-3">
                <label for="fac-verified" class="form-label fw-semibold small text-dark">Last Verified Date <span class="text-danger">*</span></label>
                <input type="date" name="last_verified" id="fac-verified" class="form-control" value="<?php echo htmlspecialchars($facility['last_verified']); ?>" required>
            </div>

            <div class="col-12">
                <label for="fac-desc" class="form-label fw-semibold small text-dark">Description &amp; Operational Notes</label>
                <textarea name="description" id="fac-desc" rows="3" class="form-control"><?php echo htmlspecialchars($facility['description'] ?? ''); ?></textarea>
            </div>

            <div class="col-md-6">
                <label for="parking-image-input" class="form-label fw-semibold small text-dark">Replace Facility Photo</label>
                <input type="file" name="parking_image" id="parking-image-input" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-text small text-muted">Leave empty to keep existing photo.</div>
            </div>

            <div class="col-md-6">
                <div class="image-preview-box">
                    <?php if (!empty($facility['image'])): ?>
                        <img id="image-preview" src="<?php echo $baseUrl; ?>/uploads/parking/<?php echo htmlspecialchars($facility['image']); ?>" alt="Current Image">
                    <?php else: ?>
                        <span id="image-preview-placeholder" class="text-muted small">No photo currently uploaded</span>
                        <img id="image-preview" src="" alt="Preview" class="d-none">
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Update Facility Information
                </button>
                <a href="<?php echo adminUrl('/admin/parking.php'); ?>" class="btn btn-light border px-3">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/admin_footer.php';
?>

<?php
$adminTitle = 'Manage Gate Operators | Parking Locator Admin';
require_once __DIR__ . '/admin_header.php';

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitizeInput($_POST['form_action'] ?? '');

    if ($action === 'create_operator') {
        $facilityId = (int)($_POST['facility_id'] ?? 0);
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $opName = sanitizeInput($_POST['operator_name'] ?? '');
        $gateName = sanitizeInput($_POST['gate_name'] ?? 'Main Gate');
        $phone = sanitizeInput($_POST['contact_number'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'active');

        if ($facilityId <= 0) {
            $errorMessage = 'Please select a parking facility to assign the operator.';
        } elseif (empty($username)) {
            $errorMessage = 'Operator username is required.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $errorMessage = 'Username must be 3-30 characters long and contain only letters, numbers, and underscores.';
        } elseif (empty($password) || strlen($password) < 4) {
            $errorMessage = 'Password must be at least 4 characters long.';
        } elseif (getFacilityOperatorByUsername($username)) {
            $errorMessage = 'The username "' . htmlspecialchars($username) . '" is already registered.';
        } else {
            $targetFac = getParkingById($facilityId);
            $finalOpName = !empty($opName) ? $opName : (($targetFac ? $targetFac['name'] : 'Facility') . ' Attendant');
            $created = createFacilityOperator($facilityId, $username, $password, $finalOpName, $gateName, $phone, $status);
            if ($created) {
                $successMessage = 'Gate operator account "' . htmlspecialchars($username) . '" created successfully.';
            } else {
                $errorMessage = 'Database insertion failed. Please try again.';
            }
        }
    } elseif ($action === 'update_operator') {
        $opId = (int)($_POST['operator_id'] ?? 0);
        $opName = sanitizeInput($_POST['operator_name'] ?? '');
        $gateName = sanitizeInput($_POST['gate_name'] ?? 'Main Gate');
        $phone = sanitizeInput($_POST['contact_number'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'active');
        $newPass = $_POST['new_password'] ?? '';

        $updateData = [
            'operator_name' => $opName,
            'gate_name' => $gateName,
            'contact_number' => $phone,
            'status' => $status
        ];

        if (!empty($newPass)) {
            if (strlen($newPass) < 4) {
                $errorMessage = 'New password must be at least 4 characters long.';
            } else {
                $updateData['password'] = $newPass;
            }
        }

        if (empty($errorMessage)) {
            if (updateFacilityOperator($opId, $updateData)) {
                $successMessage = 'Operator account updated successfully.';
            } else {
                $errorMessage = 'Failed to update operator in database.';
            }
        }
    } elseif ($action === 'delete_operator') {
        $opId = (int)($_POST['operator_id'] ?? 0);
        if (deleteFacilityOperator($opId)) {
            $successMessage = 'Operator account deleted successfully.';
        } else {
            $errorMessage = 'Failed to delete operator.';
        }
    }
}

$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$allOperators = getAllOperatorsWithFacility();
$allFacilities = getAllActiveParking();

if (!empty($search)) {
    $allOperators = array_filter($allOperators, function($op) use ($search) {
        $q = mb_strtolower($search);
        return (strpos(mb_strtolower($op['username']), $q) !== false) ||
               (strpos(mb_strtolower($op['operator_name']), $q) !== false) ||
               (strpos(mb_strtolower($op['facility_name']), $q) !== false) ||
               (strpos(mb_strtolower($op['gate_name']), $q) !== false);
    });
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Gate Operator Accounts</h1>
        <p class="text-muted small mb-0">Manage attendant logins, gate barrier terminals, and security credentials.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="collapse" data-bs-target="#new-operator-card">
            <i class="bi bi-shield-plus me-1"></i> Provision Gate Operator
        </button>
        <a href="<?php echo $baseUrl; ?>/operator/login.php" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> Open Terminal Login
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

<div class="collapse mb-4" id="new-operator-card">
    <div class="card border rounded-3 bg-white p-4">
        <h5 class="fw-bold text-dark mb-2">Provision Gate Login for Parking Facility</h5>
        <p class="text-muted small mb-3">Create credentials for gate barrier operators to sign in and record entries/exits.</p>
        <form action="<?php echo adminUrl('/admin/operators.php'); ?>" method="POST" class="row g-3">
            <input type="hidden" name="form_action" value="create_operator">
            <?php if (!empty(getActiveAdminToken())): ?>
                <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
            <?php endif; ?>
            <?php if (session_id()): ?>
                <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
            <?php endif; ?>

            <div class="col-md-4">
                <label for="new-fac-id" class="form-label small fw-semibold">Assigned Parking Facility <span class="text-danger">*</span></label>
                <select name="facility_id" id="new-fac-id" class="form-select" required>
                    <option value="">Select Facility...</option>
                    <?php foreach ($allFacilities as $fac): ?>
                        <option value="<?php echo $fac['id']; ?>">
                            <?php echo htmlspecialchars($fac['name']); ?> (<?php echo htmlspecialchars($fac['area']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="new-op-name" class="form-label small fw-semibold">Attendant Full Name</label>
                <input type="text" name="operator_name" id="new-op-name" class="form-control" placeholder="e.g. Ramesh Thapa">
            </div>

            <div class="col-md-4">
                <label for="new-op-gate" class="form-label small fw-semibold">Gate / Barrier Designation</label>
                <input type="text" name="gate_name" id="new-op-gate" class="form-control" value="Main Gate Barrier #1">
            </div>

            <div class="col-md-4">
                <label for="new-username" class="form-label small fw-semibold">Login Username <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted small"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" id="new-username" class="form-control font-monospace" placeholder="op_facility" required>
                </div>
            </div>

            <div class="col-md-4">
                <label for="new-password" class="form-label small fw-semibold">Login Password <span class="text-danger">*</span></label>
                <input type="password" name="password" id="new-password" class="form-control font-monospace" placeholder="Enter password (min 4 chars)" required autocomplete="new-password">
            </div>

            <div class="col-md-2 col-sm-6">
                <label for="new-phone" class="form-label small fw-semibold">Contact Phone</label>
                <input type="text" name="contact_number" id="new-phone" class="form-control" placeholder="9841...">
            </div>

            <div class="col-md-2 col-sm-6">
                <label for="new-status" class="form-label small fw-semibold">Status</label>
                <select name="status" id="new-status" class="form-select">
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-2 border-top">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-toggle="collapse" data-bs-target="#new-operator-card">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-check-lg me-1"></i> Provision Account
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border rounded-3 bg-white mb-4 p-3">
    <form action="<?php echo adminUrl('/admin/operators.php'); ?>" method="GET" class="row g-2 align-items-center">
        <?php if (!empty(getActiveAdminToken())): ?>
            <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
        <?php endif; ?>
        <?php if (session_id()): ?>
            <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
        <?php endif; ?>
        <div class="col-md-8">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by username, attendant name, or facility name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-grow-1">Filter</button>
            <a href="<?php echo adminUrl('/admin/operators.php'); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border rounded-3 bg-white mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <div class="fw-semibold text-dark">
            Gate Operator Accounts: <span class="badge bg-light text-dark border"><?php echo count($allOperators); ?></span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Username</th>
                    <th>Attendant</th>
                    <th>Assigned Parking Facility</th>
                    <th>Gate Barrier</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allOperators)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            No gate operator accounts found. Use the "Provision Gate Operator" button above or assign one when creating a parking facility.
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($allOperators as $op): ?>
                    <tr>
                        <td class="ps-3">
                            <code class="px-2 py-1 bg-light rounded text-primary fw-bold font-monospace"><?php echo htmlspecialchars($op['username']); ?></code>
                        </td>
                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($op['operator_name']); ?></td>
                        <td>
                            <div class="fw-medium text-dark"><?php echo htmlspecialchars($op['facility_name']); ?></div>
                            <div class="text-muted small"><?php echo htmlspecialchars($op['facility_area']); ?></div>
                        </td>
                        <td>
                            <span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($op['gate_name']); ?></span>
                        </td>
                        <td class="small text-muted"><?php echo htmlspecialchars($op['contact_number'] ?: '—'); ?></td>
                        <td>
                            <?php if ($op['status'] === 'active'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary text-white">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-panel-<?php echo $op['id']; ?>" title="Edit details / reset password">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="<?php echo adminUrl('/admin/edit-parking.php?id=' . $op['facility_id']); ?>" class="btn btn-outline-primary" title="Edit parking facility">
                                    <i class="bi bi-p-square"></i>
                                </a>
                                <form action="<?php echo adminUrl('/admin/operators.php'); ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete operator account <?php echo htmlspecialchars($op['username']); ?>?');">
                                    <input type="hidden" name="form_action" value="delete_operator">
                                    <input type="hidden" name="operator_id" value="<?php echo $op['id']; ?>">
                                    <?php if (!empty(getActiveAdminToken())): ?>
                                        <input type="hidden" name="admin_token" value="<?php echo htmlspecialchars(getActiveAdminToken()); ?>">
                                    <?php endif; ?>
                                    <?php if (session_id()): ?>
                                        <input type="hidden" name="sid" value="<?php echo htmlspecialchars(session_id()); ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-outline-danger" title="Delete account">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr class="collapse" id="edit-panel-<?php echo $op['id']; ?>">
                        <td colspan="7" class="p-3 bg-light">
                            <form action="<?php echo adminUrl('/admin/operators.php'); ?>" method="POST" class="row g-2 align-items-end">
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
                                    <input type="text" name="operator_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['operator_name']); ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Gate Barrier</label>
                                    <input type="text" name="gate_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['gate_name']); ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Contact Phone</label>
                                    <input type="text" name="contact_number" class="form-control form-control-sm" value="<?php echo htmlspecialchars($op['contact_number'] ?? ''); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="active" <?php echo ($op['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($op['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">New Password</label>
                                    <input type="password" name="new_password" class="form-control form-control-sm font-monospace" placeholder="Keep current if empty">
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
</div>

<?php
require_once __DIR__ . '/admin_footer.php';
?>

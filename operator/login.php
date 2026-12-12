<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$baseUrl = getBaseUrl();

if (isOperatorLoggedIn()) {
    header("Location: {$baseUrl}/operator/index.php");
    exit();
}

$error = '';
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both your operator username and password.';
    } else {
        $authResult = loginOperator($username, $password);
        if ($authResult['success']) {
            header("Location: {$baseUrl}/operator/index.php");
            exit();
        } else {
            $error = $authResult['error'] ?? 'Invalid username or password.';
        }
    }
}

$pageTitle = 'Gate Terminal Login | Parking Locator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $baseUrl; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100 py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 col-xl-4">

            <div class="text-center mb-4">
                <a href="<?php echo $baseUrl; ?>/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark fw-bold mb-2">
                    <span class="brand-icon-box text-white bg-primary rounded d-inline-flex align-items-center justify-content-center">
                        <i class="bi bi-door-open-fill"></i>
                    </span>
                    <span class="fs-5">PARKING LOCATOR</span>
                </a>
                <div class="text-muted small">Facility Gate Attendant Portal</div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3 shadow-xs" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-6 text-danger"></i>
                    <div class="small"><?php echo htmlspecialchars($error); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card border rounded-3 bg-white p-4 shadow-sm mb-3">
                <form action="<?php echo $baseUrl; ?>/operator/login.php" method="POST" id="operator-login-form">
                    <div class="mb-3">
                        <label for="operator-username" class="form-label fw-semibold text-dark small">Operator Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" id="operator-username" class="form-control"
                                placeholder="Enter operator username"
                                value="<?php echo htmlspecialchars($username); ?>"
                                required autocomplete="username" autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="operator-password" class="form-label fw-semibold text-dark small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" id="operator-password" class="form-control"
                                placeholder="Enter password"
                                required autocomplete="current-password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold mb-2 py-2" id="operator-login-submit">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Gate Terminal
                    </button>

                    <div class="text-center mt-3">
                        <a href="<?php echo $baseUrl; ?>/index.php" class="text-decoration-none text-muted small">
                            <i class="bi bi-arrow-left me-1"></i> Return to Public Website
                        </a>
                    </div>
                </form>
            </div>

            <div class="text-center text-muted small">
                <span>Need assistance? Contact the central administrator.</span>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

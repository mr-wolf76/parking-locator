<?php
/**
 * Simple Authentication Helper for Admin
 * Uses PHP Sessions (standard beginner-friendly approach for XAMPP)
 */
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is currently logged in via session
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Restrict access to admin pages; redirect to login if not authenticated
function requireAdminAuth() {
    if (!isAdminLoggedIn()) {
        $baseUrl = getBaseUrl();
        header("Location: {$baseUrl}/admin/login.php");
        exit();
    }
}

// Get the current logged in admin username
function getLoggedInAdminUsername() {
    return $_SESSION['admin_username'] ?? 'admin';
}

// Return active admin security session token (creates one if needed)
if (!function_exists('getActiveAdminToken')) {
    function getActiveAdminToken() {
        if (!empty($_SESSION['admin_token'])) {
            return $_SESSION['admin_token'];
        }
        if (isAdminLoggedIn()) {
            $_SESSION['admin_token'] = bin2hex(random_bytes(16));
            return $_SESSION['admin_token'];
        }
        return '';
    }
}

// Helper to generate admin URLs
function adminUrl($path) {
    $baseUrl = getBaseUrl();
    return $baseUrl . $path;
}

// ==========================================
// PARKING FACILITY OPERATOR AUTHENTICATION
// ==========================================

// Check if a parking facility operator is currently logged in
function isOperatorLoggedIn() {
    return isset($_SESSION['operator_logged_in']) && $_SESSION['operator_logged_in'] === true && !empty($_SESSION['operator_facility_id']);
}

// Enforce operator login requirement on operator portal pages
function requireOperatorAuth() {
    if (!isOperatorLoggedIn()) {
        $baseUrl = getBaseUrl();
        header("Location: {$baseUrl}/operator/login.php");
        exit();
    }
}

// Retrieve the currently logged in operator's session data
function getLoggedInOperator() {
    if (!isOperatorLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['operator_id'] ?? 0,
        'facility_id' => $_SESSION['operator_facility_id'] ?? 0,
        'username' => $_SESSION['operator_username'] ?? '',
        'name' => $_SESSION['operator_name'] ?? 'Gate Operator',
        'gate_name' => $_SESSION['operator_gate_name'] ?? 'Main Gate',
        'facility_name' => $_SESSION['operator_facility_name'] ?? '',
        'facility_area' => $_SESSION['operator_facility_area'] ?? ''
    ];
}

// Authenticate operator credentials against facility_operators table
function loginOperator($username, $password) {
    $operator = getFacilityOperatorByUsername($username);
    if (!$operator) {
        return ['success' => false, 'error' => 'Operator account not found.'];
    }

    if ($operator['status'] !== 'active') {
        return ['success' => false, 'error' => 'This operator account has been deactivated.'];
    }

    if (!password_verify($password, $operator['password'])) {
        return ['success' => false, 'error' => 'Incorrect password.'];
    }

    $facility = getParkingById($operator['facility_id']);
    if (!$facility) {
        return ['success' => false, 'error' => 'Assigned parking facility record not found.'];
    }

    $_SESSION['operator_logged_in'] = true;
    $_SESSION['operator_id'] = (int)$operator['id'];
    $_SESSION['operator_facility_id'] = (int)$operator['facility_id'];
    $_SESSION['operator_username'] = $operator['username'];
    $_SESSION['operator_name'] = $operator['operator_name'];
    $_SESSION['operator_gate_name'] = $operator['gate_name'];
    $_SESSION['operator_facility_name'] = $facility['name'];
    $_SESSION['operator_facility_area'] = $facility['area'];

    return ['success' => true, 'operator' => $operator, 'facility' => $facility];
}

// Terminate operator session
function logoutOperator() {
    unset($_SESSION['operator_logged_in']);
    unset($_SESSION['operator_id']);
    unset($_SESSION['operator_facility_id']);
    unset($_SESSION['operator_username']);
    unset($_SESSION['operator_name']);
    unset($_SESSION['operator_gate_name']);
    unset($_SESSION['operator_facility_name']);
    unset($_SESSION['operator_facility_area']);
}


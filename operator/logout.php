<?php
/**
 * Gate Operator Logout Handler
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

logoutOperator();

$baseUrl = getBaseUrl();
header("Location: {$baseUrl}/operator/login.php?logged_out=1");
exit();

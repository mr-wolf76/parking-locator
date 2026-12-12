<?php
/**
 * Built-in PHP Development Server Router
 * Ensures clean routing for native PHP pages and static assets
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$filePath = __DIR__ . $uri;

// Redirect legacy /realtime-spaces.php route to /find-parking.php
if ($uri === '/realtime-spaces.php' || $uri === '/realtime-spaces') {
    header('Location: /find-parking.php', true, 301);
    exit;
}

// Allow direct serving of existing static files (CSS, JS, images, fonts)
if ($uri !== '/' && file_exists($filePath) && !is_dir($filePath)) {
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    if ($extension !== 'php') {
        return false; // Served natively by PHP built-in web server
    }
}

// If directory is requested, look for index.php inside
if (is_dir($filePath)) {
    $indexFile = rtrim($filePath, '/') . '/index.php';
    if (file_exists($indexFile)) {
        require $indexFile;
        exit;
    }
}

// If exact PHP file exists
if (file_exists($filePath) && is_file($filePath)) {
    require $filePath;
    exit;
}

// If route without .php extension was requested (e.g., /find-parking)
if (file_exists($filePath . '.php')) {
    require $filePath . '.php';
    exit;
}

// Default fallback
require __DIR__ . '/index.php';

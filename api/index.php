<?php
/**
 * Vercel Serverless Entry Point
 * Routes incoming HTTP requests to the appropriate PHP file in the project root.
 */

$rootDir = dirname(__DIR__);
chdir($rootDir);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriPath = '/' . ltrim($uriPath, '/');

// Route root or /index.php
if ($uriPath === '/' || $uriPath === '/index.php') {
    require $rootDir . '/index.php';
    return;
}

// Allow direct routing to /pages/* and /handlers/*
if (preg_match('#^/(pages|handlers)/([a-zA-Z0-9_/\-]+\.php)$#', $uriPath, $matches)) {
    $target = realpath($rootDir . '/' . $matches[1] . '/' . $matches[2]);
    $allowedBase = realpath($rootDir . '/' . $matches[1]);
    if ($target !== false && $allowedBase !== false && str_starts_with($target, $allowedBase) && is_file($target)) {
        require $target;
        return;
    }
}

// Fallback 404
http_response_code(404);
$notFoundPage = $rootDir . '/pages/404.php';
if (is_file($notFoundPage)) {
    require $notFoundPage;
} else {
    echo '404 Not Found';
}

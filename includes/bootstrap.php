<?php
/**
 * Application bootstrap: security headers, error reporting, DB session handler, and helpers.
 */

$rootDir = dirname(__DIR__);

// Security headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once $rootDir . '/config/app.php';
require_once $rootDir . '/config/db.php';

// Error handling: never expose stack traces in production
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

set_exception_handler(function (Throwable $e): void {
    error_log('STAYSAFE Uncaught Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (APP_ENV !== 'production') {
        echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
    } else {
        echo 'Internal Server Error';
    }
});

// Composer autoloader (PHPMailer)
$autoloadPath = $rootDir . '/vendor/autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
}

require_once __DIR__ . '/session_handler.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

// Start MySQL-backed session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || str_starts_with(APP_URL, 'https://');

    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    try {
        $handler = new MySQLSessionHandler(getPDO());
        session_set_save_handler($handler, true);
    } catch (Throwable $e) {
        error_log('Session handler init failed: ' . $e->getMessage());
    }

    session_start();
}

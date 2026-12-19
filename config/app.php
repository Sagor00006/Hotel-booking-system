<?php
/**
 * Application configuration loaded from environment variables.
 */

function envVal(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val === false) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    return (string) $val;
}

define('APP_NAME', envVal('APP_NAME', 'STAYSAFE'));
define('APP_ENV', envVal('APP_ENV', 'development'));
define('APP_URL', rtrim(envVal('APP_URL', 'http://localhost:8080'), '/'));
define('APP_SECRET', envVal('APP_SECRET', 'staysafe-dev-secret-change-in-prod'));

define('CLOUDINARY_CLOUD_NAME', envVal('CLOUDINARY_CLOUD_NAME', ''));
define('CLOUDINARY_API_KEY', envVal('CLOUDINARY_API_KEY', ''));
define('CLOUDINARY_API_SECRET', envVal('CLOUDINARY_API_SECRET', ''));

define('TAX_RATE', 0.10); // 10% taxes and service charge
define('MAX_BOOKING_NIGHTS', 30);
define('PENDING_EXPIRY_MINUTES', 15);

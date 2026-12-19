<?php
/**
 * Database connection helper (short-lived per-request PDO with SSL support).
 */

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'db');
    $port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
    $name = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'staysafe');
    $user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'staysafe_user');
    $pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? 'staysafe_pass');
    $ssl  = strtolower((string)(getenv('DB_SSL') ?: ($_ENV['DB_SSL'] ?? 'false'))) === 'true';
    $sslCa = getenv('DB_SSL_CA') ?: ($_ENV['DB_SSL_CA'] ?? '');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($ssl) {
        if ($sslCa !== '' && is_file($sslCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        } else {
            foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt'] as $caPath) {
                if (is_file($caPath)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                    break;
                }
            }
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

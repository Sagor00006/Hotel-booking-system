<?php
/**
 * SMTP Mail configuration loaded from environment variables.
 */

return [
    'host'      => getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? 'smtp.gmail.com'),
    'port'      => (int)(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 587)),
    'user'      => getenv('SMTP_USER') ?: ($_ENV['SMTP_USER'] ?? ''),
    'pass'      => getenv('SMTP_PASS') ?: ($_ENV['SMTP_PASS'] ?? ''),
    'from'      => getenv('SMTP_FROM') ?: ($_ENV['SMTP_FROM'] ?? 'no-reply@staysafe.test'),
    'from_name' => getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'STAYSAFE'),
];

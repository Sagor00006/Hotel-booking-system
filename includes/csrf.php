<?php
/**
 * CSRF token generation and verification helpers.
 */

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sessionToken === '' || $requestToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $requestToken);
}

function requireCsrf(bool $isJson = false): void
{
    if (!verifyCsrf()) {
        if ($isJson) {
            jsonResponse(false, 'Invalid or expired CSRF token. Please refresh the page.', null, 403);
        }
        http_response_code(403);
        setFlash('danger', 'Security token expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/index.php');
    }
}

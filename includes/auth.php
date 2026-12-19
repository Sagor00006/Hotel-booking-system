<?php
/**
 * Session-based authentication and role-based access control helpers.
 */

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']['id']);
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'] ?? '',
        'role'  => $user['role'],
    ];
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function requireLogin(bool $isJson = false): array
{
    if (!isLoggedIn()) {
        if ($isJson) {
            jsonResponse(false, 'Authentication required. Please log in.', null, 401);
        }
        $returnTo = urlencode(currentUrl());
        setFlash('warning', 'Please log in to continue.');
        redirect('/pages/login.php?return=' . $returnTo);
    }
    return currentUser();
}

function requireRole(string $role, bool $isJson = false): array
{
    $user = requireLogin($isJson);
    if ($user['role'] !== $role) {
        if ($isJson) {
            jsonResponse(false, 'Access denied for your account role.', null, 403);
        }
        http_response_code(403);
        setFlash('danger', 'Access denied. You do not have permission to view that page.');
        redirect($user['role'] === 'owner' ? '/pages/owner/dashboard.php' : '/index.php');
    }
    return $user;
}

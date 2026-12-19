<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

requireCsrf();
$action = $_POST['action'] ?? '';
$pdo = getPDO();

if ($action === 'logout') {
    logoutUser();
    session_start();
    setFlash('info', 'You have been logged out.');
    redirect('/index.php');
}

if ($action === 'register') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'customer') === 'owner' ? 'owner' : 'customer';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        setFlash('danger', 'Please provide a valid name, email, and a password of at least 6 characters.');
        redirect('/pages/register.php');
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        setFlash('danger', 'An account with this email already exists.');
        redirect('/pages/register.php');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $phone, $hash, $role]);

    $userId = (int)$pdo->lastInsertId();
    loginUser([
        'id'    => $userId,
        'name'  => $name,
        'email' => $email,
        'phone' => $phone,
        'role'  => $role,
    ]);

    setFlash('success', 'Welcome to STAYSAFE! Your account has been created.');
    redirect($role === 'owner' ? '/pages/owner/dashboard.php' : '/index.php');
}

if ($action === 'login') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $returnUrl = $_POST['return'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && !empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        setFlash('danger', 'Too many failed login attempts. Please try again in a few minutes.');
        redirect('/pages/login.php');
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        if ($user) {
            $attempts = (int)$user['failed_login_attempts'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 600) : null;
            $pdo->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?')
                ->execute([$attempts, $lockedUntil, $user['id']]);
        }
        setFlash('danger', 'Invalid email or password.');
        redirect('/pages/login.php' . ($returnUrl ? '?return=' . urlencode($returnUrl) : ''));
    }

    // Reset failed attempts on success
    $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?')
        ->execute([$user['id']]);

    loginUser($user);
    setFlash('success', 'Welcome back, ' . $user['name'] . '!');

    if ($returnUrl !== '' && str_starts_with($returnUrl, '/') && !str_starts_with($returnUrl, '//')) {
        redirect($returnUrl);
    }
    redirect($user['role'] === 'owner' ? '/pages/owner/dashboard.php' : '/index.php');
}

if ($action === 'update_profile') {
    $user = requireLogin();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($name === '') {
        setFlash('danger', 'Name cannot be empty.');
        redirect('/pages/profile.php');
    }

    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) {
            setFlash('danger', 'New password must be at least 6 characters.');
            redirect('/pages/profile.php');
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET name = ?, phone = ?, password_hash = ? WHERE id = ?')
            ->execute([$name, $phone, $hash, $user['id']]);
    } else {
        $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
            ->execute([$name, $phone, $user['id']]);
    }

    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['phone'] = $phone;
    setFlash('success', 'Profile updated successfully.');
    redirect('/pages/profile.php');
}

redirect('/index.php');

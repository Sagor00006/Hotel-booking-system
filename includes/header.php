<?php
$pageTitle = $pageTitle ?? 'STAYSAFE — Travel Bangladesh. Stay safe.';
$user = currentUser();
$flash = getFlash();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-staysafe sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="/index.php">
            <img src="/assets/img/logo.svg" alt="STAYSAFE" height="36">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPath === '/' || $currentPath === '/index.php') ? 'active' : '' ?>" href="/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($currentPath, 'destinations') ? 'active' : '' ?>" href="/pages/destinations.php">Destinations</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($currentPath, 'hotels.php') ? 'active' : '' ?>" href="/pages/hotels.php">Hotels</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($currentPath, 'about.php') ? 'active' : '' ?>" href="/pages/about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($currentPath, 'contact.php') ? 'active' : '' ?>" href="/pages/contact.php">Contact</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <button type="button" id="themeToggleBtn" class="btn btn-outline-secondary btn-sm" title="Toggle Dark Mode" aria-label="Toggle Dark Mode">
                    <i class="bi bi-moon-stars" id="themeToggleIcon"></i>
                </button>
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'owner'): ?>
                        <a href="/pages/owner/dashboard.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-speedometer2 me-1"></i>Owner Dashboard
                        </a>
                    <?php else: ?>
                        <a href="/pages/wishlist.php" class="btn btn-outline-secondary btn-sm" title="Wishlist">
                            <i class="bi bi-heart"></i>
                        </a>
                        <a href="/pages/my-bookings.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-calendar-check me-1"></i>My Bookings
                        </a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn btn-teal btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i><?= e($user['name']) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/pages/profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="/handlers/auth.php" method="POST" class="m-0">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="logout">
                                    <button type="submit" class="dropdown-item text-danger">Logout</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="/pages/login.php" class="btn btn-outline-secondary btn-sm">Login</a>
                    <a href="/pages/register.php" class="btn btn-coral btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
<div class="container mt-3 no-print">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<?php endif; ?>

<main>

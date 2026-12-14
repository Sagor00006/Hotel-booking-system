<?php
$pageTitle = $pageTitle ?? "StayFinder";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | StayFinder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $assetPrefix ?? 'assets/' ?>css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $homePrefix ?? '' ?>index.php">StayFinder</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="<?= $homePrefix ?? '' ?>index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $pagePrefix ?? 'pages/' ?>hotels.php">Hotels</a></li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item"><span class="nav-link">Hi, <?= e($_SESSION["user"]["name"]) ?></span></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2" href="<?= $pagePrefix ?? 'pages/' ?>logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= $pagePrefix ?? 'pages/' ?>login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2" href="<?= $pagePrefix ?? 'pages/' ?>register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main>

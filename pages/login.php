<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$returnUrl = $_GET['return'] ?? '';
$pageTitle = 'Login — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="fw-bold text-navy mb-1">Welcome Back</h2>
                <p class="text-muted small mb-4">Sign in to manage your bookings or properties.</p>

                <form action="/handlers/auth.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="you@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required placeholder="••••••••">
                    </div>
                    <button type="submit" class="btn btn-coral w-100 py-2">Sign In</button>
                </form>

                <hr class="my-4">
                <p class="text-center small mb-0">
                    New to STAYSAFE? <a href="/pages/register.php" class="text-teal fw-semibold">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

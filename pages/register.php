<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$pageTitle = 'Register — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="fw-bold text-navy mb-1">Create Account</h2>
                <p class="text-muted small mb-4">Join STAYSAFE as a traveler or hotel owner.</p>

                <form action="/handlers/auth.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="register">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Arif Rahman">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="you@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="017XXXXXXXX">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Account Type</label>
                        <select name="role" class="form-select">
                            <option value="customer">Customer</option>
                            <option value="owner">Hotel Owner/Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required placeholder="At least 6 characters">
                    </div>
                    <button type="submit" class="btn btn-coral w-100 py-2">Create Account</button>
                </form>

                <p class="text-center small mt-3 mb-0">
                    Already have an account? <a href="/pages/login.php" class="text-teal fw-semibold">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

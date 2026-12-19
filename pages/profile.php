<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireLogin();

$pageTitle = 'My Profile — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="fw-bold text-navy mb-1">Profile Settings</h2>
                <p class="text-muted small mb-4">Role: <span class="badge bg-teal text-uppercase"><?= e($user['role']) ?></span></p>

                <form action="/handlers/auth.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($user['name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Password (leave blank to keep current)</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Optional">
                    </div>
                    <button type="submit" class="btn btn-teal w-100 py-2">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

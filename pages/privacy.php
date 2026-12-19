<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$pageTitle = 'Privacy Policy — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<div class="container py-5">
    <h1 class="fw-bold text-navy mb-3">Privacy Policy</h1>
    <p class="text-muted">Last updated: <?= date('d M Y') ?></p>
    <p>We store only the information required to process your reservations (name, email, phone, and booking history). We never store full card numbers, CVV, expiry dates, or bKash PIN/OTP values.</p>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

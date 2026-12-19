<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$pageTitle = 'Terms of Service — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<div class="container py-5">
    <h1 class="fw-bold text-navy mb-3">Terms of Service</h1>
    <p class="text-muted">Last updated: <?= date('d M Y') ?></p>
    <p>STAYSAFE is a demonstration hotel booking platform. All payments (bKash and Visa/Mastercard) are simulated in demo mode and no real money is charged.</p>
    <p>Bookings can be cancelled from the My Bookings page prior to check-in. Pending unpaid bookings expire automatically after 15 minutes.</p>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

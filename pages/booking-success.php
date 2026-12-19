<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireRole('customer');

$bookingId = (int)($_GET['booking_id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare(
    "SELECT b.*, r.name AS room_name, h.name AS hotel_name, h.address, d.name AS destination_name,
            p.method, p.transaction_id, p.account_brand, p.account_last4
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     LEFT JOIN payments p ON p.booking_id = b.id AND p.status = 'paid'
     WHERE b.id = ? AND b.user_id = ?"
);
$stmt->execute([$bookingId, $user['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    redirect('/pages/my-bookings.php');
}

$pageTitle = 'Booking Confirmed — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 voucher-box">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <span class="badge bg-success mb-2"><i class="bi bi-check-circle me-1"></i> Confirmed</span>
                        <h2 class="fw-bold text-navy mb-0">Booking Voucher</h2>
                        <p class="text-muted small mb-0">Reference: <strong><?= e($booking['booking_ref']) ?></strong></p>
                    </div>
                    <img src="/assets/img/logo.svg" alt="STAYSAFE" height="32">
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="small text-muted">Hotel &amp; Destination</div>
                        <div class="fw-bold text-navy"><?= e($booking['hotel_name']) ?></div>
                        <div class="small"><?= e($booking['destination_name']) ?> &bull; <?= e($booking['address']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="small text-muted">Room &amp; Guests</div>
                        <div class="fw-bold text-navy"><?= e($booking['room_name']) ?></div>
                        <div class="small"><?= (int)$booking['guests'] ?> Guest(s) &bull; <?= (int)$booking['nights'] ?> Night(s)</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="small text-muted">Check-in</div>
                        <div class="fw-semibold"><?= formatDate($booking['check_in']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="small text-muted">Check-out</div>
                        <div class="fw-semibold"><?= formatDate($booking['check_out']) ?></div>
                    </div>
                </div>

                <table class="table table-sm mb-4">
                    <tr><td>Subtotal</td><td class="text-end"><?= formatBDT($booking['subtotal']) ?></td></tr>
                    <tr><td>Taxes &amp; Service Charge (10%)</td><td class="text-end"><?= formatBDT($booking['tax_amount']) ?></td></tr>
                    <tr class="fw-bold text-teal fs-5"><td>Total Paid</td><td class="text-end"><?= formatBDT($booking['total_amount']) ?></td></tr>
                </table>

                <?php if (!empty($booking['transaction_id'])): ?>
                    <p class="small text-muted mb-4">
                        Paid via <strong><?= e($booking['account_brand']) ?></strong> (****<?= e($booking['account_last4']) ?>) &bull;
                        TxID: <code><?= e($booking['transaction_id']) ?></code>
                    </p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2 no-print">
                    <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> Print Voucher
                    </button>
                    <a href="/pages/my-bookings.php" class="btn btn-coral">Go to My Bookings</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

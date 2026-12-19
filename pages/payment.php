<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireRole('customer');

$bookingId = (int)($_GET['booking_id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare(
    "SELECT b.*, r.name AS room_name, h.name AS hotel_name
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     WHERE b.id = ? AND b.user_id = ?"
);
$stmt->execute([$bookingId, $user['id']]);
$booking = $stmt->fetch();

if (!$booking || $booking['status'] !== 'pending') {
    setFlash('warning', 'This booking is not pending payment.');
    redirect('/pages/my-bookings.php');
}

$pageTitle = 'Demo Payment — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-info-circle-fill fs-5 me-2"></i>
        <div><strong>DEMO MODE</strong> — No real money is charged. Use test credentials below.</div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <ul class="nav nav-pills mb-3" id="payTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="bkash-tab" data-bs-toggle="pill" data-bs-target="#bkashPane" type="button">bKash Demo</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="card-tab" data-bs-toggle="pill" data-bs-target="#cardPane" type="button">Visa / Mastercard Demo</button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- bKash Demo -->
                <div class="tab-pane fade show active" id="bkashPane">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bkash-card">
                        <h4 class="fw-bold mb-1" style="color:#E2136E;">bKash Payment (Demo)</h4>
                        <p class="small text-muted mb-3">Enter any valid Bangladeshi number (e.g. <code>01711000000</code>), OTP <code>123456</code>, and any 5-digit PIN.</p>

                        <form action="/handlers/payment.php" method="POST" id="bkashForm">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                            <input type="hidden" name="method" value="bkash">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">bKash Account Number</label>
                                <input type="text" name="bkash_phone" class="form-control" placeholder="01XXXXXXXXX" pattern="01[3-9][0-9]{8}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Verification OTP (use 123456)</label>
                                <input type="text" name="bkash_otp" class="form-control" placeholder="123456" maxlength="6" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">bKash PIN (any 5 digits, never stored)</label>
                                <input type="password" name="bkash_pin" class="form-control" placeholder="•••••" pattern="\d{5}" maxlength="5" required>
                            </div>
                            <button type="submit" class="btn btn-bkash w-100 py-2">Confirm bKash Payment (<?= formatBDT($booking['total_amount']) ?>)</button>
                        </form>
                    </div>
                </div>

                <!-- Visa / Mastercard Demo -->
                <div class="tab-pane fade" id="cardPane">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h4 class="fw-bold text-navy mb-1">Visa / Mastercard (Demo)</h4>
                        <p class="small text-muted mb-3">Test success: <code>4242 4242 4242 4242</code> &bull; Test decline: <code>4000 0000 0000 0002</code></p>

                        <form action="/handlers/payment.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                            <input type="hidden" name="method" value="card">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Card Number</label>
                                <input type="text" name="card_number" class="form-control" placeholder="4242 4242 4242 4242" maxlength="19" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Cardholder Name</label>
                                <input type="text" name="card_name" class="form-control" value="<?= e($booking['guest_name']) ?>" required>
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-6">
                                    <label class="form-label fw-semibold">Expiry (MM/YY)</label>
                                    <input type="text" name="card_expiry" class="form-control" placeholder="12/28" maxlength="7" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold">CVV</label>
                                    <input type="password" name="card_cvv" class="form-control" placeholder="123" maxlength="4" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-coral w-100 py-2">Pay <?= formatBDT($booking['total_amount']) ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 bg-sand rounded-4 p-4">
                <h5 class="fw-bold text-navy mb-2">Booking Summary</h5>
                <p class="small mb-1"><strong>Ref:</strong> <?= e($booking['booking_ref']) ?></p>
                <p class="small mb-1"><strong>Hotel:</strong> <?= e($booking['hotel_name']) ?></p>
                <p class="small mb-1"><strong>Room:</strong> <?= e($booking['room_name']) ?></p>
                <p class="small mb-3"><strong>Dates:</strong> <?= formatDate($booking['check_in']) ?> – <?= formatDate($booking['check_out']) ?> (<?= (int)$booking['nights'] ?> nights)</p>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold text-teal">
                    <span>Total Due</span>
                    <span><?= formatBDT($booking['total_amount']) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

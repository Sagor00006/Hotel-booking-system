<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireRole('customer');

$roomId = (int)($_GET['room_id'] ?? 0);
$pdo = getPDO();
$stmt = $pdo->prepare(
    "SELECT r.*, h.name AS hotel_name, d.name AS destination_name
     FROM rooms r
     JOIN hotels h ON r.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     WHERE r.id = ? AND r.is_active = 1 AND h.is_active = 1"
);
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    redirect('/pages/404.php');
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$pageTitle = 'Book Room — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="fw-bold text-navy mb-4">Complete Your Booking</h1>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <form action="/handlers/booking_create.php" method="POST" id="bookingForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Check-in Date</label>
                            <input type="date" name="check_in" id="checkIn" class="form-control" min="<?= e($today) ?>" value="<?= e($today) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Check-out Date</label>
                            <input type="date" name="check_out" id="checkOut" class="form-control" min="<?= e($tomorrow) ?>" value="<?= e($tomorrow) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Number of Guests (Max <?= (int)$room['max_guests'] ?>)</label>
                        <input type="number" name="guests" class="form-control" min="1" max="<?= (int)$room['max_guests'] ?>" value="1" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Guest Full Name</label>
                        <input type="text" name="guest_name" class="form-control" value="<?= e($user['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Guest Phone</label>
                        <input type="text" name="guest_phone" class="form-control" value="<?= e($user['phone']) ?>" placeholder="01XXXXXXXXX" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Special Requests (Optional)</label>
                        <textarea name="special_requests" rows="2" class="form-control" placeholder="e.g. Early check-in, high floor"></textarea>
                    </div>

                    <button type="submit" class="btn btn-coral w-100 py-2 fs-5">Continue to Payment</button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 bg-sand rounded-4 p-4">
                <h5 class="fw-bold text-navy mb-1"><?= e($room['hotel_name']) ?></h5>
                <p class="small text-muted mb-3"><?= e($room['name']) ?> &bull; <?= e($room['destination_name']) ?></p>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Rate per night</span>
                    <strong><?= formatBDT($room['price_per_night']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Nights</span>
                    <strong id="summaryNights">1</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal</span>
                    <strong id="summarySubtotal"><?= formatBDT($room['price_per_night']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Taxes &amp; Service Charge (10%)</span>
                    <strong id="summaryTax"><?= formatBDT($room['price_per_night'] * 0.10) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold text-teal">
                    <span>Total</span>
                    <span id="summaryTotal"><?= formatBDT($room['price_per_night'] * 1.10) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const pricePerNight = <?= (float)$room['price_per_night'] ?>;
    const inEl = document.getElementById('checkIn');
    const outEl = document.getElementById('checkOut');

    function updateSummary() {
        const d1 = new Date(inEl.value);
        const d2 = new Date(outEl.value);
        let nights = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
        if (isNaN(nights) || nights < 1) nights = 1;
        const subtotal = pricePerNight * nights;
        const tax = subtotal * 0.10;
        const total = subtotal + tax;
        document.getElementById('summaryNights').textContent = nights;
        document.getElementById('summarySubtotal').textContent = StaySafe.formatBDT(subtotal);
        document.getElementById('summaryTax').textContent = StaySafe.formatBDT(tax);
        document.getElementById('summaryTotal').textContent = StaySafe.formatBDT(total);
    }

    inEl.addEventListener('change', updateSummary);
    outEl.addEventListener('change', updateSummary);
    updateSummary();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

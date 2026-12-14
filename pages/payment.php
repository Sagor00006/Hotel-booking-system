<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

$bookingId = (int)($_GET["booking_id"] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, r.room_type, h.name AS hotel_name
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$bookingId, currentUser()["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash("warning", "Booking not found.");
    header("Location: " . baseUrl("pages/my-bookings.php"));
    exit;
}

if ($booking["status"] === "confirmed") {
    setFlash("info", "This booking is already paid and confirmed.");
    header("Location: " . baseUrl("pages/my-bookings.php"));
    exit;
}

$pageTitle = "Demo Payment - StaySafe";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="alert alert-warning small">
                <strong>Demo Payment:</strong> This is a university project simulation. Do not enter real card numbers or real bKash PINs.
            </div>

            <div class="card-clean p-4 mb-4">
                <h1 class="h4 mb-3">Booking Summary</h1>
                <div class="row small gy-2">
                    <div class="col-6 text-muted">Hotel:</div>
                    <div class="col-6 fw-semibold"><?php echo e($booking["hotel_name"]); ?></div>
                    <div class="col-6 text-muted">Room:</div>
                    <div class="col-6"><?php echo e($booking["room_type"]); ?></div>
                    <div class="col-6 text-muted">Dates:</div>
                    <div class="col-6"><?php echo e($booking["check_in"]); ?> to <?php echo e($booking["check_out"]); ?></div>
                    <div class="col-6 text-muted">Total Amount:</div>
                    <div class="col-6 fw-bold text-success"><?php echo formatBdt($booking["total_price"]); ?></div>
                </div>
            </div>

            <div class="card-clean p-4">
                <h2 class="h5 mb-3">Choose Payment Method (Demo)</h2>
                <form action="<?php echo baseUrl("handlers/payment_handler.php"); ?>" method="POST" id="paymentForm">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="booking_id" value="<?php echo (int)$booking["id"]; ?>">

                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="method" id="methodBkash" value="bkash" checked>
                            <label class="form-check-label" for="methodBkash">bKash (Demo)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="method" id="methodCard" value="card">
                            <label class="form-check-label" for="methodCard">Visa / Mastercard (Demo)</label>
                        </div>
                    </div>

                    <div id="bkashFields">
                        <div class="mb-3">
                            <label class="form-label small">bKash Account Number</label>
                            <input type="text" name="bkash_phone" class="form-control" placeholder="017XXXXXXXX" maxlength="11">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Demo PIN (any 4-5 digits)</label>
                            <input type="password" name="bkash_pin" class="form-control" placeholder="12345" maxlength="5">
                        </div>
                    </div>

                    <div id="cardFields" class="d-none">
                        <div class="mb-3">
                            <label class="form-label small">Card Number (only last 4 digits are saved)</label>
                            <input type="text" name="card_number" class="form-control" placeholder="4242 4242 4242 4242" maxlength="19">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label small">Expiry</label>
                                <input type="text" name="card_expiry" class="form-control" placeholder="12/28" maxlength="5">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small">CVV</label>
                                <input type="password" name="card_cvv" class="form-control" placeholder="123" maxlength="4">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent w-100">Confirm Demo Payment</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

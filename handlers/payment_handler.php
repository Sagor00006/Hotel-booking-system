<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_once __DIR__ . "/../config/mail.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("index.php"));
    exit;
}

verifyCsrf();

$bookingId = (int)($_POST["booking_id"] ?? 0);
$method = ($_POST["method"] ?? "bkash") === "card" ? "card" : "bkash";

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
    setFlash("danger", "Booking not found.");
    header("Location: " . baseUrl("pages/my-bookings.php"));
    exit;
}

$cardLast4 = null;
if ($method === "bkash") {
    $phone = preg_replace("/\D/", "", $_POST["bkash_phone"] ?? "");
    $pin = trim($_POST["bkash_pin"] ?? "");
    if (strlen($phone) !== 11 || strlen($pin) < 4) {
        setFlash("danger", "Please enter an 11-digit bKash number and a demo PIN.");
        header("Location: " . baseUrl("pages/payment.php?booking_id=" . $bookingId));
        exit;
    }
    $ref = "BKASH-" . rand(100000, 999999);
} else {
    $digits = preg_replace("/\D/", "", $_POST["card_number"] ?? "");
    if (strlen($digits) < 12) {
        setFlash("danger", "Please enter a valid demo card number.");
        header("Location: " . baseUrl("pages/payment.php?booking_id=" . $bookingId));
        exit;
    }
    // Store only the last 4 digits
    $cardLast4 = substr($digits, -4);
    $ref = "CARD-" . rand(100000, 999999);
}

$pdo->beginTransaction();
try {
    $payStmt = $pdo->prepare("
        INSERT INTO payments (booking_id, method, amount, status, card_last4, transaction_ref)
        VALUES (?, ?, ?, 'paid', ?, ?)
    ");
    $payStmt->execute([$bookingId, $method, $booking["total_price"], $cardLast4, $ref]);

    $updStmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
    $updStmt->execute([$bookingId]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash("danger", "Payment failed. Please try again.");
    header("Location: " . baseUrl("pages/payment.php?booking_id=" . $bookingId));
    exit;
}

$user = currentUser();
sendBookingConfirmation($user["email"], $user["name"], $booking);

setFlash("success", "Demo payment successful! Booking #" . $bookingId . " is confirmed.");
header("Location: " . baseUrl("pages/my-bookings.php"));
exit;

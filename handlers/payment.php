<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/PaymentService.php';
require_once dirname(__DIR__) . '/includes/MailService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

$user = requireRole('customer');
requireCsrf();

$bookingId = (int)($_POST['booking_id'] ?? 0);
$method = $_POST['method'] ?? '';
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
    setFlash('danger', 'Booking not found or already processed.');
    redirect('/pages/my-bookings.php');
}

if ($method === 'bkash') {
    $phone = trim($_POST['bkash_phone'] ?? '');
    $otp = trim($_POST['bkash_otp'] ?? '');
    $pin = trim($_POST['bkash_pin'] ?? '');

    if (!PaymentService::isValidBkashPhone($phone)) {
        setFlash('danger', 'Invalid Bangladeshi bKash number (must match 01[3-9]XXXXXXXX).');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }
    if ($otp !== '123456') {
        setFlash('danger', 'Invalid bKash OTP. Use 123456 for demo.');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }
    if (!preg_match('/^\d{5}$/', $pin)) {
        setFlash('danger', 'PIN must be 5 digits.');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }

    $last4 = substr($phone, -4);
    PaymentService::recordPayment($pdo, $bookingId, 'bkash', (float)$booking['total_amount'], true, 'bKash', $last4);
    $mailSent = MailService::sendBookingConfirmation($booking, $user['email'], "bKash (****{$last4})");
    if (!$mailSent) {
        setFlash('warning', 'Payment succeeded, but confirmation email could not be sent (SMTP not configured).');
    }
    redirect('/pages/booking-success.php?booking_id=' . $bookingId);
}

if ($method === 'card') {
    $number = preg_replace('/\D+/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['card_expiry'] ?? '');
    $cvv = trim($_POST['card_cvv'] ?? '');

    if (!PaymentService::luhnCheck($number)) {
        setFlash('danger', 'Invalid card number (failed Luhn check).');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }
    $brand = PaymentService::detectCardBrand($number) ?? 'Card';
    if (!PaymentService::isFutureExpiry($expiry)) {
        setFlash('danger', 'Card expiry must be in the future (MM/YY).');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }
    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        setFlash('danger', 'Invalid CVV.');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }

    $last4 = substr($number, -4);
    $isSuccess = ($last4 !== '0002');
    PaymentService::recordPayment($pdo, $bookingId, 'card', (float)$booking['total_amount'], $isSuccess, $brand, $last4);

    if (!$isSuccess) {
        setFlash('danger', 'Card declined (demo card ending in 0002). Please try another card or bKash.');
        redirect('/pages/payment.php?booking_id=' . $bookingId);
    }

    $mailSent = MailService::sendBookingConfirmation($booking, $user['email'], "{$brand} (****{$last4})");
    if (!$mailSent) {
        setFlash('warning', 'Payment succeeded, but confirmation email could not be sent (SMTP not configured).');
    }
    redirect('/pages/booking-success.php?booking_id=' . $bookingId);
}

setFlash('danger', 'Invalid payment method.');
redirect('/pages/payment.php?booking_id=' . $bookingId);

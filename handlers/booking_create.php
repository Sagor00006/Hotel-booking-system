<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/BookingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

$user = requireRole('customer');
requireCsrf();

$roomId = (int)($_POST['room_id'] ?? 0);
$checkIn = trim($_POST['check_in'] ?? '');
$checkOut = trim($_POST['check_out'] ?? '');
$guests = (int)($_POST['guests'] ?? 1);
$guestName = trim($_POST['guest_name'] ?? '');
$guestPhone = trim($_POST['guest_phone'] ?? '');
$specialRequests = trim($_POST['special_requests'] ?? '');

try {
    $booking = BookingService::createBooking(
        getPDO(),
        $user['id'],
        $roomId,
        $checkIn,
        $checkOut,
        $guests,
        $guestName,
        $guestPhone,
        $specialRequests
    );
    redirect('/pages/payment.php?booking_id=' . $booking['id']);
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
    redirect('/pages/book.php?room_id=' . $roomId);
}

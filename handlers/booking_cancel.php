<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/BookingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/my-bookings.php');
}

$user = requireRole('customer');
requireCsrf();

$bookingId = (int)($_POST['booking_id'] ?? 0);

try {
    BookingService::cancelByCustomer(getPDO(), $bookingId, $user['id']);
    setFlash('success', 'Booking cancelled and room released.');
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
}

redirect('/pages/my-bookings.php');

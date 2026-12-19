<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/BookingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$user = requireRole('owner', true);
requireCsrf(true);

$bookingId = (int)($_POST['booking_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');

try {
    BookingService::updateStatusByOwner(getPDO(), $bookingId, $user['id'], $newStatus);
    jsonResponse(true, 'Booking status updated.');
} catch (Throwable $e) {
    jsonResponse(false, $e->getMessage(), null, 400);
}

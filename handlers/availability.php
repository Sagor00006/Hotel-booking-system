<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/BookingService.php';

$roomId = (int)($_GET['room_id'] ?? 0);
$checkIn = trim($_GET['check_in'] ?? '');
$checkOut = trim($_GET['check_out'] ?? '');

if ($roomId <= 0) {
    jsonResponse(false, 'Invalid room ID.', null, 400);
}

try {
    $dateInfo = BookingService::validateDates($checkIn, $checkOut);
    $pdo = getPDO();
    $available = BookingService::isRoomAvailable($pdo, $roomId, $checkIn, $checkOut);

    jsonResponse(true, $available ? 'Room is available for your dates!' : 'Room is already booked for these dates.', [
        'available' => $available,
        'nights'    => $dateInfo['nights'],
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(false, $e->getMessage(), null, 400);
}

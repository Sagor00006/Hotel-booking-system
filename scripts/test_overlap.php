<?php
/**
 * Automated test proving two overlapping booking attempts cannot both succeed.
 * Usage: php scripts/test_overlap.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/BookingService.php';

$pdo = getPDO();
$userId = 3; // customer@staysafe.test
$roomId = 1; // Standard Coastal Room
$checkIn = date('Y-m-d', strtotime('+60 days'));
$checkOut = date('Y-m-d', strtotime('+62 days'));

echo "Testing overlap prevention on Room #{$roomId} for {$checkIn} to {$checkOut}...\n";

$b1 = BookingService::createBooking($pdo, $userId, $roomId, $checkIn, $checkOut, 2, 'Test User 1', '01700000001');
echo "Attempt 1 succeeded: {$b1['booking_ref']}\n";

$secondFailed = false;
try {
    BookingService::createBooking($pdo, $userId, $roomId, $checkIn, $checkOut, 2, 'Test User 2', '01700000002');
} catch (RuntimeException $e) {
    $secondFailed = true;
    echo "Attempt 2 rejected as expected: {$e->getMessage()}\n";
}

// Clean up test booking
$pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$b1['id']]);

if (!$secondFailed) {
    fwrite(STDERR, "FAIL: Overlapping booking was allowed!\n");
    exit(1);
}

echo "PASS: Overlap prevention verified.\n";

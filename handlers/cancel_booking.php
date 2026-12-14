<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("pages/my-bookings.php"));
    exit;
}

verifyCsrf();

$bookingId = (int)($_POST["booking_id"] ?? 0);
$stmt = $pdo->prepare("
    UPDATE bookings
    SET status = 'cancelled'
    WHERE id = ? AND user_id = ? AND status != 'cancelled' AND check_in >= CURDATE()
");
$stmt->execute([$bookingId, currentUser()["id"]]);

setFlash("info", "Booking cancelled.");
header("Location: " . baseUrl("pages/my-bookings.php"));
exit;

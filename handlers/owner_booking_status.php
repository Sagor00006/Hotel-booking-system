<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireOwner();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

verifyCsrf();

$bookingId = (int)($_POST["booking_id"] ?? 0);
$status = $_POST["status"] ?? "";

if (!in_array($status, ["pending", "confirmed", "cancelled"], true)) {
    setFlash("danger", "Invalid status.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

// Only allow updating bookings that belong to this owner's hotels
$stmt = $pdo->prepare("
    UPDATE bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    SET b.status = ?
    WHERE b.id = ? AND h.owner_id = ?
");
$stmt->execute([$status, $bookingId, currentUser()["id"]]);

setFlash("success", "Booking #" . $bookingId . " updated to " . $status . ".");
header("Location: " . baseUrl("pages/owner-dashboard.php"));
exit;

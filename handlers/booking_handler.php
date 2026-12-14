<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("index.php"));
    exit;
}

verifyCsrf();

$hotelId = (int)($_POST["hotel_id"] ?? 0);
$roomId = (int)($_POST["room_id"] ?? 0);
$checkIn = $_POST["check_in"] ?? "";
$checkOut = $_POST["check_out"] ?? "";
$guests = (int)($_POST["guests"] ?? 1);

$inDate = DateTime::createFromFormat("Y-m-d", $checkIn);
$outDate = DateTime::createFromFormat("Y-m-d", $checkOut);
$today = new DateTime("today");

if (!$inDate || !$outDate || $inDate < $today || $outDate <= $inDate) {
    setFlash("danger", "Please select valid check-in and check-out dates (check-out must be after check-in).");
    header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
    exit;
}

$nights = (int)$inDate->diff($outDate)->days;

try {
    $pdo->beginTransaction();

    $roomStmt = $pdo->prepare("SELECT id, price_per_night, capacity, status FROM rooms WHERE id = ? AND hotel_id = ? FOR UPDATE");
    $roomStmt->execute([$roomId, $hotelId]);
    $room = $roomStmt->fetch();

    if (!$room || $room["status"] !== "available") {
        $pdo->rollBack();
        setFlash("danger", "Selected room is not available.");
        header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
        exit;
    }

    if ($guests < 1 || $guests > (int)$room["capacity"]) {
        $pdo->rollBack();
        setFlash("danger", "This room allows up to " . (int)$room["capacity"] . " guests.");
        header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
        exit;
    }

    // Check overlapping bookings for the same room
    $overlapStmt = $pdo->prepare("
        SELECT id FROM bookings
        WHERE room_id = ?
          AND status != 'cancelled'
          AND check_in < ?
          AND check_out > ?
        LIMIT 1
    ");
    $overlapStmt->execute([$roomId, $checkOut, $checkIn]);

    if ($overlapStmt->fetch()) {
        $pdo->rollBack();
        setFlash("danger", "Sorry, that room is already booked for those dates. Please pick different dates or another room.");
        header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
        exit;
    }

    $totalPrice = $nights * (float)$room["price_per_night"];

    $insStmt = $pdo->prepare("
        INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_price, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $insStmt->execute([currentUser()["id"], $roomId, $checkIn, $checkOut, $guests, $totalPrice]);
    $bookingId = (int)$pdo->lastInsertId();

    $pdo->commit();
    header("Location: " . baseUrl("pages/payment.php?booking_id=" . $bookingId));
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash("danger", "Could not complete booking. Please try again.");
    header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
    exit;
}

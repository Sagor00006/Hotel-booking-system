<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("index.php"));
    exit;
}

verifyCsrf();

$hotelId = (int)($_POST["hotel_id"] ?? 0);
$rating = (int)($_POST["rating"] ?? 5);
$comment = trim($_POST["comment"] ?? "");

if ($hotelId <= 0 || $rating < 1 || $rating > 5 || $comment === "") {
    setFlash("danger", "Please provide a valid rating and comment.");
    header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
    exit;
}

$stmt = $pdo->prepare("INSERT INTO reviews (user_id, hotel_id, rating, comment) VALUES (?, ?, ?, ?)");
$stmt->execute([currentUser()["id"], $hotelId, $rating, $comment]);

setFlash("success", "Thanks for sharing your review.");
header("Location: " . baseUrl("pages/hotel-details.php?id=" . $hotelId));
exit;

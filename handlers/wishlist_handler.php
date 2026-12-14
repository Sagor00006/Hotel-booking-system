<?php
require_once __DIR__ . "/../includes/bootstrap.php";

header("Content-Type: application/json");

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(["error" => "Login required"]);
    exit;
}

verifyCsrf();

$data = json_decode(file_get_contents("php://input"), true);
$hotelId = (int)($data["hotel_id"] ?? $_POST["hotel_id"] ?? 0);
$userId = currentUser()["id"];

if ($hotelId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid hotel"]);
    exit;
}

$check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND hotel_id = ?");
$check->execute([$userId, $hotelId]);

if ($check->fetch()) {
    $del = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND hotel_id = ?");
    $del->execute([$userId, $hotelId]);
    echo json_encode(["saved" => false]);
} else {
    $ins = $pdo->prepare("INSERT INTO wishlist (user_id, hotel_id) VALUES (?, ?)");
    $ins->execute([$userId, $hotelId]);
    echo json_encode(["saved" => true]);
}

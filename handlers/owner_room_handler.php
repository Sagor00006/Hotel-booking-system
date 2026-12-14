<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireOwner();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

verifyCsrf();

$hotelId = (int)($_POST["hotel_id"] ?? 0);
$roomType = trim($_POST["room_type"] ?? "");
$price = (float)($_POST["price_per_night"] ?? 0);
$capacity = (int)($_POST["capacity"] ?? 2);
$amenities = trim($_POST["amenities"] ?? "");

// Verify hotel belongs to this owner
$check = $pdo->prepare("SELECT id FROM hotels WHERE id = ? AND owner_id = ?");
$check->execute([$hotelId, currentUser()["id"]]);
if (!$check->fetch()) {
    setFlash("danger", "Unauthorized hotel selection.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

if ($roomType === "" || $price < 500 || $capacity < 1) {
    setFlash("danger", "Please enter valid room details.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

if (empty($_FILES["image"]["name"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
    setFlash("danger", "Please upload a room image.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

$allowed = ["jpg", "jpeg", "png", "webp"];
$ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed, true) || $_FILES["image"]["size"] > 2 * 1024 * 1024) {
    setFlash("danger", "Image must be JPG, PNG, or WEBP and under 2MB.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

$fileName = "room_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
$destPath = __DIR__ . "/../uploads/" . $fileName;

if (!move_uploaded_file($_FILES["image"]["tmp_name"], $destPath)) {
    setFlash("danger", "Could not save uploaded image.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO rooms (hotel_id, room_type, price_per_night, capacity, amenities, image)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([$hotelId, $roomType, $price, $capacity, $amenities, "uploads/" . $fileName]);

setFlash("success", "Room added successfully.");
header("Location: " . baseUrl("pages/owner-dashboard.php"));
exit;

<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireOwner();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

verifyCsrf();

$name = trim($_POST["name"] ?? "");
$destinationId = (int)($_POST["destination_id"] ?? 0);
$address = trim($_POST["address"] ?? "");
$amenities = trim($_POST["amenities"] ?? "");
$description = trim($_POST["description"] ?? "");

if ($name === "" || $destinationId <= 0 || $address === "" || $description === "") {
    setFlash("danger", "Please fill in all required hotel fields.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

if (empty($_FILES["image"]["name"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
    setFlash("danger", "Please upload a hotel image.");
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

$fileName = "hotel_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
$destPath = __DIR__ . "/../uploads/" . $fileName;

if (!move_uploaded_file($_FILES["image"]["tmp_name"], $destPath)) {
    setFlash("danger", "Could not save uploaded image.");
    header("Location: " . baseUrl("pages/owner-dashboard.php"));
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO hotels (destination_id, owner_id, name, address, description, amenities, map_query, image)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $destinationId,
    currentUser()["id"],
    $name,
    $address,
    $description,
    $amenities,
    $address,
    "uploads/" . $fileName
]);

setFlash("success", "Hotel added successfully.");
header("Location: " . baseUrl("pages/owner-dashboard.php"));
exit;

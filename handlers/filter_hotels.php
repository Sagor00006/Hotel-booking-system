<?php
require_once __DIR__ . "/../includes/bootstrap.php";

header("Content-Type: application/json");

$destination = $_GET["destination"] ?? "";
$maxPrice = $_GET["max_price"] ?? "";
$roomType = trim($_GET["room_type"] ?? "");
$amenity = trim($_GET["amenity"] ?? "");

$sql = "
    SELECT h.id, h.name, h.address, h.image, h.amenities, d.name AS destination_name,
           MIN(r.price_per_night) AS min_price
    FROM hotels h
    JOIN destinations d ON h.destination_id = d.id
    JOIN rooms r ON r.hotel_id = h.id AND r.status = 'available'
    WHERE 1=1
";
$params = [];

if ($destination !== "" && is_numeric($destination)) {
    $sql .= " AND h.destination_id = ?";
    $params[] = (int)$destination;
}

if ($maxPrice !== "" && is_numeric($maxPrice)) {
    $sql .= " AND r.price_per_night <= ?";
    $params[] = (float)$maxPrice;
}

if ($roomType !== "") {
    $sql .= " AND r.room_type LIKE ?";
    $params[] = "%" . $roomType . "%";
}

if ($amenity !== "") {
    $sql .= " AND h.amenities LIKE ?";
    $params[] = "%" . $amenity . "%";
}

$sql .= " GROUP BY h.id ORDER BY min_price ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hotels = $stmt->fetchAll();

echo json_encode([
    "count" => count($hotels),
    "hotels" => $hotels
]);

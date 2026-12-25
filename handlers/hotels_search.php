<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/BookingService.php';

$pdo = getPDO();
BookingService::expireStalePendingBookings($pdo);

$destinationId = (int)($_GET['destination'] ?? 0);
$checkIn = trim($_GET['check_in'] ?? '');
$checkOut = trim($_GET['check_out'] ?? '');
$guests = max(1, (int)($_GET['guests'] ?? 1));
$minPrice = (float)($_GET['min_price'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 50000);
$roomType = trim($_GET['room_type'] ?? '');
$stars = array_filter(array_map('intval', (array)($_GET['stars'] ?? [])));
$amenities = array_filter(array_map('trim', (array)($_GET['amenities'] ?? [])));
$sort = $_GET['sort'] ?? 'rating_desc';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = ['h.is_active = 1', 'r.is_active = 1'];
$params = [];

if ($destinationId > 0) {
    $where[] = 'h.destination_id = ?';
    $params[] = $destinationId;
}

if ($guests > 1) {
    $where[] = 'r.max_guests >= ?';
    $params[] = $guests;
}

if ($minPrice > 0) {
    $where[] = 'r.price_per_night >= ?';
    $params[] = $minPrice;
}

if ($maxPrice > 0 && $maxPrice < 50000) {
    $where[] = 'r.price_per_night <= ?';
    $params[] = $maxPrice;
}

if ($roomType !== '') {
    $where[] = 'r.type = ?';
    $params[] = $roomType;
}

if (!empty($stars)) {
    $placeholders = implode(',', array_fill(0, count($stars), '?'));
    $where[] = "h.star_rating IN ({$placeholders})";
    array_push($params, ...$stars);
}

foreach ($amenities as $am) {
    $where[] = 'JSON_CONTAINS(h.amenities, ?)';
    $params[] = json_encode($am);
}

if ($checkIn !== '' && $checkOut !== '' && $checkOut > $checkIn) {
    $where[] = "NOT EXISTS (
        SELECT 1 FROM bookings b
        WHERE b.room_id = r.id
          AND b.status IN ('pending', 'confirmed')
          AND b.check_in < ?
          AND b.check_out > ?
    )";
    $params[] = $checkOut;
    $params[] = $checkIn;
}

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'price_asc'  => 'min_price ASC',
    'price_desc' => 'min_price DESC',
    'stars_desc' => 'h.star_rating DESC, avg_rating DESC',
    default      => 'avg_rating DESC, h.star_rating DESC',
};

$countStmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT h.id)
     FROM hotels h
     JOIN rooms r ON r.hotel_id = h.id
     WHERE {$whereSql}"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sql = "SELECT h.id, h.name, h.address, h.star_rating, h.cover_image, h.amenities,
               d.name AS destination_name,
               MIN(r.price_per_night) AS min_price,
               COALESCE(AVG(rv.rating), 0) AS avg_rating,
               COUNT(DISTINCT rv.id) AS review_count
        FROM hotels h
        JOIN destinations d ON h.destination_id = d.id
        JOIN rooms r ON r.hotel_id = h.id
        LEFT JOIN reviews rv ON rv.hotel_id = h.id
        WHERE {$whereSql}
        GROUP BY h.id, d.name
        ORDER BY {$orderSql}
        LIMIT {$perPage} OFFSET {$offset}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hotels = $stmt->fetchAll();

// Attach wishlist status for logged-in customer
$wishlistIds = [];
if (isLoggedIn()) {
    $wStmt = $pdo->prepare('SELECT hotel_id FROM wishlist WHERE user_id = ?');
    $wStmt->execute([currentUser()['id']]);
    $wishlistIds = array_map('intval', $wStmt->fetchAll(PDO::FETCH_COLUMN));
}

foreach ($hotels as &$h) {
    $h['id'] = (int)$h['id'];
    $h['star_rating'] = (int)$h['star_rating'];
    $h['min_price'] = (float)$h['min_price'];
    $h['avg_rating'] = round((float)$h['avg_rating'], 1);
    $h['review_count'] = (int)$h['review_count'];
    $h['amenities'] = json_decode($h['amenities'] ?: '[]', true) ?: [];
    $h['in_wishlist'] = in_array($h['id'], $wishlistIds, true);
}

jsonResponse(true, 'Hotels loaded', [
    'hotels'      => $hotels,
    'total'       => $total,
    'page'        => $page,
    'has_more'    => ($offset + count($hotels)) < $total,
]);

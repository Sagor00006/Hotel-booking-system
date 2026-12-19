<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

$user = requireRole('customer');
requireCsrf();

$hotelId = (int)($_POST['hotel_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($hotelId <= 0 || $rating < 1 || $rating > 5 || $comment === '') {
    setFlash('danger', 'Please provide a rating (1-5) and a review comment.');
    redirect('/pages/hotel-details.php?id=' . $hotelId);
}

$pdo = getPDO();

// Verify customer has a completed or past booking at this hotel
$eligStmt = $pdo->prepare(
    "SELECT b.id FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     WHERE b.user_id = ? AND r.hotel_id = ?
       AND (b.status = 'completed' OR (b.status = 'confirmed' AND b.check_out < CURDATE()))
     LIMIT 1"
);
$eligStmt->execute([$user['id'], $hotelId]);
if (!$eligStmt->fetch()) {
    setFlash('danger', 'You can only review a hotel after completing a stay there.');
    redirect('/pages/hotel-details.php?id=' . $hotelId);
}

$stmt = $pdo->prepare(
    "INSERT INTO reviews (user_id, hotel_id, rating, comment) VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)"
);
$stmt->execute([$user['id'], $hotelId, $rating, $comment]);

setFlash('success', 'Thank you! Your review has been published.');
redirect('/pages/hotel-details.php?id=' . $hotelId);

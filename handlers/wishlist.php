<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$user = requireLogin(true);
requireCsrf(true);

$hotelId = (int)($_POST['hotel_id'] ?? 0);
if ($hotelId <= 0) {
    jsonResponse(false, 'Invalid hotel ID.', null, 400);
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND hotel_id = ?');
$stmt->execute([$user['id'], $hotelId]);
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare('DELETE FROM wishlist WHERE id = ?')->execute([$existing['id']]);
    jsonResponse(true, 'Removed from wishlist.', ['added' => false]);
} else {
    $pdo->prepare('INSERT INTO wishlist (user_id, hotel_id) VALUES (?, ?)')->execute([$user['id'], $hotelId]);
    jsonResponse(true, 'Added to wishlist!', ['added' => true]);
}

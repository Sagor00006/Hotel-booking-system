<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/CloudinaryService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/owner/hotels.php');
}

$user = requireRole('owner');
requireCsrf();

$action = $_POST['action'] ?? '';
$hotelId = (int)($_POST['hotel_id'] ?? 0);
$pdo = getPDO();

// Verify ownership of hotel
$ownStmt = $pdo->prepare('SELECT id FROM hotels WHERE id = ? AND owner_id = ?');
$ownStmt->execute([$hotelId, $user['id']]);
if (!$ownStmt->fetch()) {
    setFlash('danger', 'Access denied: you do not own this hotel.');
    redirect('/pages/owner/hotels.php');
}

if ($action === 'toggle_active') {
    $roomId = (int)($_POST['room_id'] ?? 0);
    $pdo->prepare('UPDATE rooms SET is_active = 1 - is_active WHERE id = ? AND hotel_id = ?')
        ->execute([$roomId, $hotelId]);
    setFlash('success', 'Room status updated.');
    redirect('/pages/owner/rooms.php?hotel_id=' . $hotelId);
}

if ($action === 'save') {
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? 'Standard');
    $price = (float)($_POST['price_per_night'] ?? 0);
    $maxGuests = max(1, (int)($_POST['max_guests'] ?? 2));
    $bedType = trim($_POST['bed_type'] ?? 'Queen Bed');
    $sizeSqft = max(100, (int)($_POST['size_sqft'] ?? 250));
    $description = trim($_POST['description'] ?? '');
    $amenities = array_values(array_filter(array_map('trim', (array)($_POST['amenities'] ?? []))));
    $imageUrl = trim($_POST['room_image_url'] ?? '');

    if ($name === '' || $price <= 0 || $description === '') {
        setFlash('danger', 'Please fill in all required room fields.');
        redirect('/pages/owner/rooms.php?hotel_id=' . $hotelId);
    }

    if (!empty($_FILES['room_image']['tmp_name'])) {
        try {
            $imageUrl = CloudinaryService::uploadImage($_FILES['room_image']);
        } catch (Throwable $e) {
            setFlash('danger', $e->getMessage());
            redirect('/pages/owner/rooms.php?hotel_id=' . $hotelId);
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO rooms (hotel_id, name, type, description, price_per_night, max_guests, bed_type, size_sqft, amenities)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$hotelId, $name, $type, $description, $price, $maxGuests, $bedType, $sizeSqft, json_encode($amenities)]);
    $roomId = (int)$pdo->lastInsertId();

    if ($imageUrl !== '') {
        $pdo->prepare('INSERT INTO room_images (room_id, image_url, sort_order) VALUES (?, ?, 1)')
            ->execute([$roomId, $imageUrl]);
    }

    setFlash('success', 'Room added successfully.');
    redirect('/pages/owner/rooms.php?hotel_id=' . $hotelId);
}

redirect('/pages/owner/rooms.php?hotel_id=' . $hotelId);

<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/CloudinaryService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/owner/hotels.php');
}

$user = requireRole('owner');
requireCsrf();

$action = $_POST['action'] ?? '';
$pdo = getPDO();

if ($action === 'toggle_active') {
    $hotelId = (int)($_POST['hotel_id'] ?? 0);
    $pdo->prepare('UPDATE hotels SET is_active = 1 - is_active WHERE id = ? AND owner_id = ?')
        ->execute([$hotelId, $user['id']]);
    setFlash('success', 'Hotel visibility updated.');
    redirect('/pages/owner/hotels.php');
}

if ($action === 'save') {
    $hotelId = (int)($_POST['hotel_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $destId = (int)($_POST['destination_id'] ?? 0);
    $address = trim($_POST['address'] ?? '');
    $lat = (float)($_POST['lat'] ?? 23.8103);
    $lng = (float)($_POST['lng'] ?? 90.4125);
    $starRating = max(1, min(5, (int)($_POST['star_rating'] ?? 3)));
    $description = trim($_POST['description'] ?? '');
    $amenities = array_values(array_filter(array_map('trim', (array)($_POST['amenities'] ?? []))));
    $coverUrl = trim($_POST['cover_image_url'] ?? '');

    if ($name === '' || $destId <= 0 || $address === '' || $description === '') {
        setFlash('danger', 'Please fill in all required hotel fields.');
        redirect('/pages/owner/hotels.php');
    }

    // Handle Cloudinary upload if file provided
    if (!empty($_FILES['cover_image']['tmp_name'])) {
        try {
            $coverUrl = CloudinaryService::uploadImage($_FILES['cover_image']);
        } catch (Throwable $e) {
            setFlash('danger', $e->getMessage());
            redirect('/pages/owner/hotels.php');
        }
    }

    if ($coverUrl === '') {
        $coverUrl = '/assets/img/hotel-1.svg';
    }

    if ($hotelId > 0) {
        $stmt = $pdo->prepare(
            'UPDATE hotels SET destination_id = ?, name = ?, description = ?, address = ?, lat = ?, lng = ?, star_rating = ?, amenities = ?, cover_image = ?
             WHERE id = ? AND owner_id = ?'
        );
        $stmt->execute([$destId, $name, $description, $address, $lat, $lng, $starRating, json_encode($amenities), $coverUrl, $hotelId, $user['id']]);
        setFlash('success', 'Hotel updated successfully.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO hotels (owner_id, destination_id, name, description, address, lat, lng, star_rating, amenities, cover_image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$user['id'], $destId, $name, $description, $address, $lat, $lng, $starRating, json_encode($amenities), $coverUrl]);
        setFlash('success', 'Hotel created successfully.');
    }
    redirect('/pages/owner/hotels.php');
}

redirect('/pages/owner/hotels.php');

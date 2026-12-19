<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$user = requireRole('owner');
$hotelId = (int)($_GET['hotel_id'] ?? 0);
$pdo = getPDO();

$hotelStmt = $pdo->prepare('SELECT * FROM hotels WHERE id = ? AND owner_id = ?');
$hotelStmt->execute([$hotelId, $user['id']]);
$hotel = $hotelStmt->fetch();

if (!$hotel) {
    setFlash('danger', 'Hotel not found or access denied.');
    redirect('/pages/owner/hotels.php');
}

$roomsStmt = $pdo->prepare('SELECT * FROM rooms WHERE hotel_id = ? ORDER BY price_per_night ASC');
$roomsStmt->execute([$hotelId]);
$rooms = $roomsStmt->fetchAll();

$pageTitle = 'Manage Rooms — ' . $hotel['name'];
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold text-navy mb-0">Rooms: <?= e($hotel['name']) ?></h1>
        </div>
        <a href="/pages/owner/hotels.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Hotels</a>
    </div>

    <!-- Add Room Form -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5">
        <h5 class="fw-bold text-navy mb-3">Add New Room</h5>
        <form action="/handlers/owner_room.php" method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="hotel_id" value="<?= $hotelId ?>">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Room Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Deluxe Sea View">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Type</label>
                    <select name="type" class="form-select">
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Family Suite">Family Suite</option>
                        <option value="Sea View">Sea View</option>
                        <option value="Hill View">Hill View</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Price/Night (৳)</label>
                    <input type="number" name="price_per_night" class="form-control" min="500" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Max Guests</label>
                    <input type="number" name="max_guests" class="form-control" min="1" max="10" value="2" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Bed Type</label>
                    <input type="text" name="bed_type" class="form-control" value="Queen Bed" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Upload Image (Cloudinary)</label>
                    <input type="file" name="room_image" class="form-control" accept="image/*">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Or Image URL</label>
                    <input type="text" name="room_image_url" class="form-control" placeholder="/assets/img/room-1.jpg">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="2" class="form-control" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-coral">Add Room</button>
                </div>
            </div>
        </form>
    </div>

    <div class="d-grid gap-3">
        <?php foreach ($rooms as $r): ?>
            <div class="card border rounded-4 p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-teal me-2"><?= e($r['type']) ?></span>
                        <strong><?= e($r['name']) ?></strong>
                        <div class="small text-muted"><?= formatBDT($r['price_per_night']) ?> / night &bull; Max <?= (int)$r['max_guests'] ?> guests</div>
                    </div>
                    <form action="/handlers/owner_room.php" method="POST" class="m-0">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="hotel_id" value="<?= $hotelId ?>">
                        <input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

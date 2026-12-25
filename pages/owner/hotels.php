<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/CloudinaryService.php';
$user = requireRole('owner');
$pdo = getPDO();

$destinations = $pdo->query('SELECT id, name FROM destinations ORDER BY id ASC')->fetchAll();
$hotelsStmt = $pdo->prepare(
    "SELECT h.*, d.name AS destination_name, COUNT(r.id) AS room_count
     FROM hotels h
     JOIN destinations d ON h.destination_id = d.id
     LEFT JOIN rooms r ON r.hotel_id = h.id
     WHERE h.owner_id = ?
     GROUP BY h.id, d.name
     ORDER BY h.created_at DESC"
);
$hotelsStmt->execute([$user['id']]);
$hotels = $hotelsStmt->fetchAll();

$cloudinaryReady = CloudinaryService::isConfigured();
$pageTitle = 'Manage Hotels — STAYSAFE';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold text-navy mb-0">My Hotels</h1>
        <a href="/pages/owner/dashboard.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Dashboard</a>
    </div>

    <?php if (!$cloudinaryReady): ?>
        <div class="alert alert-info small">
            <i class="bi bi-cloud-slash me-1"></i> Cloudinary env vars are not set. You can still paste an image URL below as a fallback.
        </div>
    <?php endif; ?>

    <!-- Add Hotel Form -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5">
        <h5 class="fw-bold text-navy mb-3">Add New Hotel</h5>
        <form action="/handlers/owner_hotel.php" method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Hotel Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Destination</label>
                    <select name="destination_id" class="form-select" required>
                        <?php foreach ($destinations as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Stars</label>
                    <select name="star_rating" class="form-select">
                        <option value="5">5 ★</option>
                        <option value="4" selected>4 ★</option>
                        <option value="3">3 ★</option>
                        <option value="2">2 ★</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="address" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Latitude</label>
                    <input type="text" name="lat" class="form-control" value="21.4272" id="latInput">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Longitude</label>
                    <input type="text" name="lng" class="form-control" value="92.0058" id="lngInput">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="2" class="form-control" required></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Upload Cover Image (Cloudinary)</label>
                    <input type="file" name="cover_image" class="form-control" accept="image/*">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Or Paste Image URL (Fallback)</label>
                    <input type="text" name="cover_image_url" class="form-control" placeholder="/assets/img/hotel-1.jpg">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold d-block">Amenities</label>
                    <?php foreach (['WiFi', 'AC', 'Pool', 'Restaurant', 'Parking', 'Sea View', 'Hill View', 'Breakfast'] as $am): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= e($am) ?>" id="ham_<?= e($am) ?>">
                            <label class="form-check-label small" for="ham_<?= e($am) ?>"><?= e($am) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-coral">Add Hotel</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Hotels Table -->
    <div class="row g-4">
        <?php foreach ($hotels as $h): ?>
            <div class="col-md-6">
                <div class="card border rounded-4 p-3 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold text-navy mb-0"><?= e($h['name']) ?></h5>
                            <span class="small text-muted"><?= e($h['destination_name']) ?> &bull; <?= (int)$h['room_count'] ?> rooms</span>
                        </div>
                        <span class="badge bg-<?= $h['is_active'] ? 'success' : 'secondary' ?>"><?= $h['is_active'] ? 'Active' : 'Inactive' ?></span>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <a href="/pages/owner/rooms.php?hotel_id=<?= (int)$h['id'] ?>" class="btn btn-teal btn-sm">Manage Rooms</a>
                        <form action="/handlers/owner_hotel.php" method="POST" class="m-0">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="hotel_id" value="<?= (int)$h['id'] ?>">
                            <button type="submit" class="btn btn-outline-secondary btn-sm"><?= $h['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$roomId = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare(
    "SELECT r.*, h.name AS hotel_name, h.id AS hotel_id, h.address, d.name AS destination_name
     FROM rooms r
     JOIN hotels h ON r.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     WHERE r.id = ? AND r.is_active = 1 AND h.is_active = 1"
);
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    redirect('/pages/404.php');
}

$imgStmt = $pdo->prepare('SELECT image_url FROM room_images WHERE room_id = ? ORDER BY sort_order ASC');
$imgStmt->execute([$roomId]);
$images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($images)) {
    $images = ['/assets/img/room-1.jpg'];
}

$amenities = json_decode($room['amenities'] ?: '[]', true) ?: [];
$pageTitle = $room['name'] . ' — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="/pages/hotels.php">Hotels</a></li>
            <li class="breadcrumb-item"><a href="/pages/hotel-details.php?id=<?= (int)$room['hotel_id'] ?>"><?= e($room['hotel_name']) ?></a></li>
            <li class="breadcrumb-item active"><?= e($room['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="swiper hotel-gallery-swiper rounded-4 overflow-hidden mb-4" style="height:360px;">
                <div class="swiper-wrapper">
                    <?php foreach ($images as $img): ?>
                        <div class="swiper-slide">
                            <img src="<?= e($img) ?>" alt="<?= e($room['name']) ?>" class="w-100 h-100 object-fit-cover">
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>

            <span class="badge bg-teal mb-2"><?= e($room['type']) ?></span>
            <h1 class="fw-bold text-navy"><?= e($room['name']) ?></h1>
            <p class="text-muted"><i class="bi bi-building me-1"></i><?= e($room['hotel_name']) ?> &bull; <?= e($room['destination_name']) ?></p>
            <p><?= e($room['description']) ?></p>

            <div class="row g-3 my-3">
                <div class="col-sm-4"><div class="p-3 bg-sand rounded-3"><strong>Max Guests:</strong> <?= (int)$room['max_guests'] ?></div></div>
                <div class="col-sm-4"><div class="p-3 bg-sand rounded-3"><strong>Bed:</strong> <?= e($room['bed_type']) ?></div></div>
                <div class="col-sm-4"><div class="p-3 bg-sand rounded-3"><strong>Size:</strong> <?= (int)$room['size_sqft'] ?> sq ft</div></div>
            </div>

            <h5 class="fw-bold text-navy mt-4">Room Amenities</h5>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($amenities as $am): ?>
                    <span class="badge bg-light text-dark border px-3 py-2"><?= e($am) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top:90px;">
                <div class="fs-3 fw-bold text-teal"><?= formatBDT($room['price_per_night']) ?> <span class="fs-6 fw-normal text-muted">/ night</span></div>
                <p class="small text-muted mb-4">Plus 10% taxes &amp; service charge</p>
                <a href="/pages/book.php?room_id=<?= (int)$room['id'] ?>" class="btn btn-coral w-100 py-2">Proceed to Book</a>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

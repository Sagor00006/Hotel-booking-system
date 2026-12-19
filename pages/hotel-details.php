<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$hotelId = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare(
    "SELECT h.*, d.name AS destination_name, d.division
     FROM hotels h
     JOIN destinations d ON h.destination_id = d.id
     WHERE h.id = ? AND h.is_active = 1"
);
$stmt->execute([$hotelId]);
$hotel = $stmt->fetch();

if (!$hotel) {
    redirect('/pages/404.php');
}

$imagesStmt = $pdo->prepare('SELECT image_url FROM hotel_images WHERE hotel_id = ? ORDER BY sort_order ASC');
$imagesStmt->execute([$hotelId]);
$images = $imagesStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($images)) {
    $images = [$hotel['cover_image']];
}

$roomsStmt = $pdo->prepare('SELECT * FROM rooms WHERE hotel_id = ? AND is_active = 1 ORDER BY price_per_night ASC');
$roomsStmt->execute([$hotelId]);
$rooms = $roomsStmt->fetchAll();

$reviewsStmt = $pdo->prepare(
    "SELECT rv.*, u.name AS user_name
     FROM reviews rv
     JOIN users u ON rv.user_id = u.id
     WHERE rv.hotel_id = ?
     ORDER BY rv.created_at DESC"
);
$reviewsStmt->execute([$hotelId]);
$reviews = $reviewsStmt->fetchAll();

$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

$inWishlist = false;
$canReview = false;
if (isLoggedIn()) {
    $uid = currentUser()['id'];
    $w = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND hotel_id = ?');
    $w->execute([$uid, $hotelId]);
    $inWishlist = (bool)$w->fetch();

    if (currentUser()['role'] === 'customer') {
        $elig = $pdo->prepare(
            "SELECT b.id FROM bookings b
             JOIN rooms r ON b.room_id = r.id
             WHERE b.user_id = ? AND r.hotel_id = ?
               AND (b.status = 'completed' OR (b.status = 'confirmed' AND b.check_out < CURDATE()))
             LIMIT 1"
        );
        $elig->execute([$uid, $hotelId]);
        $canReview = (bool)$elig->fetch();
    }
}

$amenities = json_decode($hotel['amenities'] ?: '[]', true) ?: [];
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$pageTitle = $hotel['name'] . ' — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <span class="badge bg-teal mb-2"><?= (int)$hotel['star_rating'] ?> Star Hotel &bull; <?= e($hotel['destination_name']) ?></span>
            <h1 class="fw-bold text-navy mb-1"><?= e($hotel['name']) ?></h1>
            <p class="text-muted mb-0"><i class="bi bi-geo-alt me-1"></i><?= e($hotel['address']) ?></p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark fs-6">
                <i class="bi bi-star-fill me-1"></i><?= $avgRating ?> (<?= count($reviews) ?> reviews)
            </span>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="StaySafe.toggleWishlist(<?= $hotelId ?>, this)">
                <i class="bi <?= $inWishlist ? 'bi-heart-fill' : 'bi-heart' ?> me-1"></i> Wishlist
            </button>
        </div>
    </div>

    <!-- Swiper Gallery -->
    <div class="swiper hotel-gallery-swiper rounded-4 overflow-hidden mb-4" style="height:380px;">
        <div class="swiper-wrapper">
            <?php foreach ($images as $img): ?>
                <div class="swiper-slide">
                    <img src="<?= e($img) ?>" alt="<?= e($hotel['name']) ?>" class="w-100 h-100 object-fit-cover">
                </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <h4 class="fw-bold text-navy">About This Property</h4>
            <p class="text-secondary"><?= e($hotel['description']) ?></p>

            <h5 class="fw-bold text-navy mt-4 mb-3">Amenities</h5>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <?php foreach ($amenities as $am): ?>
                    <span class="badge bg-sand text-navy border px-3 py-2"><i class="bi bi-check-circle text-teal me-1"></i><?= e($am) ?></span>
                <?php endforeach; ?>
            </div>

            <!-- Rooms List -->
            <h4 class="fw-bold text-navy mt-4 mb-3">Available Rooms</h4>
            <div class="row g-2 mb-3 bg-sand p-3 rounded-3">
                <div class="col-sm-5">
                    <label class="form-label small fw-semibold mb-1">Check-in</label>
                    <input type="date" id="availCheckIn" class="form-control form-control-sm" min="<?= e($today) ?>" value="<?= e($today) ?>">
                </div>
                <div class="col-sm-5">
                    <label class="form-label small fw-semibold mb-1">Check-out</label>
                    <input type="date" id="availCheckOut" class="form-control form-control-sm" min="<?= e($tomorrow) ?>" value="<?= e($tomorrow) ?>">
                </div>
            </div>

            <div class="d-grid gap-3">
                <?php foreach ($rooms as $room): ?>
                    <?php $rAmenities = json_decode($room['amenities'] ?: '[]', true) ?: []; ?>
                    <div class="card border rounded-4 p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-8">
                                <span class="badge bg-secondary mb-1"><?= e($room['type']) ?></span>
                                <h5 class="fw-bold text-navy mb-1">
                                    <a href="/pages/room-details.php?id=<?= (int)$room['id'] ?>" class="text-decoration-none text-navy"><?= e($room['name']) ?></a>
                                </h5>
                                <p class="small text-muted mb-2"><?= e($room['description']) ?></p>
                                <div class="small text-secondary mb-2">
                                    <i class="bi bi-people me-1"></i>Max <?= (int)$room['max_guests'] ?> guests &bull;
                                    <i class="bi bi-moon me-1"></i><?= e($room['bed_type']) ?> &bull;
                                    <?= (int)$room['size_sqft'] ?> sq ft
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($rAmenities as $ram): ?>
                                        <span class="badge bg-light text-dark border small"><?= e($ram) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="fs-5 fw-bold text-teal"><?= formatBDT($room['price_per_night']) ?></div>
                                <div class="small text-muted mb-2">per night (+10% tax)</div>
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="checkRoomAvail(<?= (int)$room['id'] ?>, this)">
                                        Check Availability
                                    </button>
                                    <a href="/pages/book.php?room_id=<?= (int)$room['id'] ?>" class="btn btn-coral btn-sm">Book Now</a>
                                </div>
                                <div class="small mt-1 avail-msg-<?= (int)$room['id'] ?>"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Reviews -->
            <h4 class="fw-bold text-navy mt-5 mb-3">Guest Reviews (<?= count($reviews) ?>)</h4>
            <?php if ($canReview): ?>
                <form action="/handlers/review.php" method="POST" class="card border rounded-4 p-3 mb-4 bg-sand">
                    <?= csrfField() ?>
                    <input type="hidden" name="hotel_id" value="<?= $hotelId ?>">
                    <h6 class="fw-bold text-navy">Leave a Review</h6>
                    <div class="row g-2">
                        <div class="col-sm-3">
                            <select name="rating" class="form-select form-select-sm" required>
                                <option value="5">5 ★ Excellent</option>
                                <option value="4">4 ★ Very Good</option>
                                <option value="3">3 ★ Good</option>
                                <option value="2">2 ★ Fair</option>
                                <option value="1">1 ★ Poor</option>
                            </select>
                        </div>
                        <div class="col-sm-9">
                            <input type="text" name="comment" class="form-control form-control-sm" placeholder="Share your experience..." required>
                        </div>
                    </div>
                    <div class="mt-2">
                        <button type="submit" class="btn btn-teal btn-sm">Submit Review</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (empty($reviews)): ?>
                <p class="text-muted">No reviews yet.</p>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="border rounded-3 p-3">
                            <div class="d-flex justify-content-between">
                                <strong><?= e($rv['user_name']) ?></strong>
                                <span class="text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi <?= $i <= (int)$rv['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <p class="mb-1 mt-2 small"><?= e($rv['comment']) ?></p>
                            <span class="small text-muted"><?= formatDate($rv['created_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Map Sidebar -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 sticky-top" style="top:90px;">
                <h5 class="fw-bold text-navy mb-2">Location Map</h5>
                <div class="ratio ratio-4x3 rounded-3 overflow-hidden border mb-2">
                    <iframe src="https://www.google.com/maps?q=<?= e($hotel['lat']) ?>,<?= e($hotel['lng']) ?>&z=14&output=embed" loading="lazy" allowfullscreen></iframe>
                </div>
                <p class="small text-muted mb-0"><?= e($hotel['address']) ?></p>
            </div>
        </div>
    </div>
</div>

<script>
async function checkRoomAvail(roomId, btn) {
    const checkIn = document.getElementById('availCheckIn').value;
    const checkOut = document.getElementById('availCheckOut').value;
    const msgEl = document.querySelector(`.avail-msg-${roomId}`);
    btn.disabled = true;
    try {
        const res = await fetch(`/handlers/availability.php?room_id=${roomId}&check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`);
        const json = await res.json();
        if (json.success && json.data.available) {
            msgEl.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle"></i> Available (${json.data.nights} night${json.data.nights > 1 ? 's' : ''})</span>`;
        } else {
            msgEl.innerHTML = `<span class="text-danger fw-semibold"><i class="bi bi-x-circle"></i> ${StaySafe.escapeHtml(json.message)}</span>`;
        }
    } catch (e) {
        msgEl.innerHTML = `<span class="text-danger">Error checking availability</span>`;
    } finally {
        btn.disabled = false;
    }
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getPDO();
$destinations = $pdo->query('SELECT * FROM destinations ORDER BY id ASC')->fetchAll();

$featuredHotels = $pdo->query(
    "SELECT h.*, d.name AS destination_name,
            MIN(r.price_per_night) AS min_price,
            COALESCE(AVG(rv.rating), 0) AS avg_rating,
            COUNT(DISTINCT rv.id) AS review_count
     FROM hotels h
     JOIN destinations d ON h.destination_id = d.id
     LEFT JOIN rooms r ON r.hotel_id = h.id AND r.is_active = 1
     LEFT JOIN reviews rv ON rv.hotel_id = h.id
     WHERE h.is_active = 1
     GROUP BY h.id, d.name
     ORDER BY h.star_rating DESC, avg_rating DESC
     LIMIT 8"
)->fetchAll();

$reviews = $pdo->query(
    "SELECT rv.*, u.name AS user_name, h.name AS hotel_name, d.name AS destination_name
     FROM reviews rv
     JOIN users u ON rv.user_id = u.id
     JOIN hotels h ON rv.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     ORDER BY rv.created_at DESC
     LIMIT 6"
)->fetchAll();

$pageTitle = 'STAYSAFE — Travel Bangladesh. Stay safe.';
$loadSlick = true;
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section with Swiper -->
<section class="hero-section d-flex align-items-center">
    <div class="swiper hero-swiper">
        <div class="swiper-wrapper">
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-1.jpg')"></div>
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-4.jpg')"></div>
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-7.jpg')"></div>
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-2.jpg')"></div>
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-8.jpg')"></div>
            <div class="swiper-slide hero-slide" style="background-image:url('/assets/img/dest-9.jpg')"></div>
        </div>
    </div>
    <div class="container hero-content">
        <div class="row justify-content-center text-center mb-4">
            <div class="col-lg-8">
                <span class="badge bg-light text-teal fw-semibold px-3 py-2 mb-3 rounded-pill">
                    <i class="bi bi-shield-check me-1"></i> Verified Stays Across Bangladesh
                </span>
                <h1 class="display-5 fw-bold mb-2">Travel Bangladesh. Stay safe.</h1>
                <p class="lead opacity-90 mb-0">Book trusted hotels &amp; eco-resorts from Cox's Bazar to Sajek Valley with instant confirmation.</p>
            </div>
        </div>

        <div class="search-box-card">
            <form action="/pages/hotels.php" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Destination</label>
                    <select name="destination" class="form-select">
                        <option value="">All 12 Destinations</option>
                        <?php foreach ($destinations as $dest): ?>
                            <option value="<?= (int)$dest['id'] ?>"><?= e($dest['name']) ?> (<?= e($dest['division']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Check-in</label>
                    <input type="date" name="check_in" class="form-control" min="<?= e($today) ?>" value="<?= e($today) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Check-out</label>
                    <input type="date" name="check_out" class="form-control" min="<?= e($tomorrow) ?>" value="<?= e($tomorrow) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Guests</label>
                    <select name="guests" class="form-select">
                        <?php for ($g = 1; $g <= 6; $g++): ?>
                            <option value="<?= $g ?>" <?= $g === 2 ? 'selected' : '' ?>><?= $g ?> Guest<?= $g > 1 ? 's' : '' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-grid">
                    <button type="submit" class="btn btn-coral py-2">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Popular Destinations Grid -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold text-navy mb-1">Popular Destinations</h2>
                <p class="text-muted mb-0">Explore 12 iconic tourist spots across Bangladesh</p>
            </div>
            <a href="/pages/destinations.php" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="row g-4">
            <?php foreach ($destinations as $dest): ?>
                <div class="col-sm-6 col-lg-3">
                    <a href="/pages/hotels.php?destination=<?= (int)$dest['id'] ?>" class="text-decoration-none">
                        <div class="ss-card h-100">
                            <img src="<?= e($dest['hero_image']) ?>" alt="<?= e($dest['name']) ?>" class="dest-card-img" loading="lazy">
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="fw-bold text-navy mb-1"><?= e($dest['name']) ?></h5>
                                    <span class="badge bg-sand text-navy small"><?= e($dest['best_season']) ?></span>
                                </div>
                                <p class="small text-muted mb-0"><?= e($dest['division']) ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Hotels Slick Slider -->
<section class="py-5 bg-sand">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold text-navy mb-1">Featured Hotels</h2>
                <p class="text-muted mb-0">Handpicked stays with top guest ratings</p>
            </div>
            <a href="/pages/hotels.php" class="btn btn-teal btn-sm">Browse All Hotels</a>
        </div>
        <div class="featured-hotels-slick">
            <?php foreach ($featuredHotels as $hotel): ?>
                <div class="px-2">
                    <div class="ss-card h-100">
                        <img src="<?= e($hotel['cover_image']) ?>" alt="<?= e($hotel['name']) ?>" class="ss-card-img" loading="lazy">
                        <div class="p-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-teal"><?= (int)$hotel['star_rating'] ?> <i class="bi bi-star-fill"></i></span>
                                <span class="small text-muted">
                                    <i class="bi bi-star-fill text-warning"></i>
                                    <?= number_format((float)$hotel['avg_rating'], 1) ?> (<?= (int)$hotel['review_count'] ?>)
                                </span>
                            </div>
                            <h5 class="fw-bold text-navy mb-1 text-truncate"><?= e($hotel['name']) ?></h5>
                            <p class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($hotel['destination_name']) ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <span class="fw-bold text-teal"><?= formatBDT($hotel['min_price'] ?? 0) ?></span>
                                    <span class="small text-muted">/ night</span>
                                </div>
                                <a href="/pages/hotel-details.php?id=<?= (int)$hotel['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Why StaySafe -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold text-navy">Why Choose STAYSAFE?</h2>
            <p class="text-muted">Built for safe, transparent, and effortless travel in Bangladesh</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="p-4 border rounded-4 h-100 text-center">
                    <i class="bi bi-shield-check fs-1 text-teal mb-3 d-block"></i>
                    <h5 class="fw-bold text-navy">Verified Hotels</h5>
                    <p class="small text-muted mb-0">Every property is reviewed for safety, cleanliness, and accurate location details.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 border rounded-4 h-100 text-center">
                    <i class="bi bi-lock fs-1 text-teal mb-3 d-block"></i>
                    <h5 class="fw-bold text-navy">Secure Booking</h5>
                    <p class="small text-muted mb-0">Atomic room locking prevents double-booking, with demo bKash &amp; Card checkout.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 border rounded-4 h-100 text-center">
                    <i class="bi bi-envelope-check fs-1 text-teal mb-3 d-block"></i>
                    <h5 class="fw-bold text-navy">Instant Confirmation</h5>
                    <p class="small text-muted mb-0">Receive your booking reference and printable voucher immediately after payment.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-4 border rounded-4 h-100 text-center">
                    <i class="bi bi-headset fs-1 text-teal mb-3 d-block"></i>
                    <h5 class="fw-bold text-navy">24/7 Local Support</h5>
                    <p class="small text-muted mb-0">Dedicated support for travelers and hotel partners across all 8 divisions.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Slick Slider -->
<?php if (!empty($reviews)): ?>
<section class="py-5 bg-sand">
    <div class="container">
        <h2 class="fw-bold text-navy text-center mb-4">Traveler Stories</h2>
        <div class="testimonials-slick">
            <?php foreach ($reviews as $rv): ?>
                <div class="px-2">
                    <div class="bg-white p-4 rounded-4 border h-100">
                        <div class="text-warning mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi <?= $i <= (int)$rv['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="mb-3 fst-italic">"<?= e($rv['comment']) ?>"</p>
                        <div class="small fw-semibold text-navy"><?= e($rv['user_name']) ?></div>
                        <div class="small text-muted"><?= e($rv['hotel_name']) ?> &bull; <?= e($rv['destination_name']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

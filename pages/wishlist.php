<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireRole('customer');

$pdo = getPDO();
$stmt = $pdo->prepare(
    "SELECT h.*, d.name AS destination_name, MIN(r.price_per_night) AS min_price
     FROM wishlist w
     JOIN hotels h ON w.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     LEFT JOIN rooms r ON r.hotel_id = h.id AND r.is_active = 1
     WHERE w.user_id = ?
     GROUP BY h.id
     ORDER BY w.created_at DESC"
);
$stmt->execute([$user['id']]);
$hotels = $stmt->fetchAll();

$pageTitle = 'My Wishlist — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="fw-bold text-navy mb-4">My Saved Hotels</h1>

    <?php if (empty($hotels)): ?>
        <div class="text-center py-5 bg-sand rounded-4">
            <i class="bi bi-heart fs-1 text-muted"></i>
            <h5 class="mt-3 text-navy">Your wishlist is empty</h5>
            <p class="text-muted small">Save hotels you love while browsing.</p>
            <a href="/pages/hotels.php" class="btn btn-coral">Browse Hotels</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($hotels as $h): ?>
                <div class="col-md-6 col-lg-4" id="wish-card-<?= (int)$h['id'] ?>">
                    <div class="ss-card h-100">
                        <img src="<?= e($h['cover_image']) ?>" alt="<?= e($h['name']) ?>" class="ss-card-img">
                        <div class="p-3">
                            <h5 class="fw-bold text-navy mb-1"><?= e($h['name']) ?></h5>
                            <p class="small text-muted mb-2"><?= e($h['destination_name']) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-teal"><?= formatBDT($h['min_price'] ?? 0) ?> / night</span>
                                <div class="d-flex gap-2">
                                    <a href="/pages/hotel-details.php?id=<?= (int)$h['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeWishlist(<?= (int)$h['id'] ?>)">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
async function removeWishlist(hotelId) {
    await StaySafe.toggleWishlist(hotelId, null);
    const card = document.getElementById('wish-card-' + hotelId);
    if (card) card.remove();
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

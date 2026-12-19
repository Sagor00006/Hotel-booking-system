<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = getPDO();
$destinations = $pdo->query(
    "SELECT d.*, COUNT(h.id) AS hotel_count
     FROM destinations d
     LEFT JOIN hotels h ON h.destination_id = d.id AND h.is_active = 1
     GROUP BY d.id
     ORDER BY d.id ASC"
)->fetchAll();

$pageTitle = 'Destinations — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="fw-bold text-navy">Explore Bangladesh's Top 12 Destinations</h1>
        <p class="text-muted">Click any destination to browse verified hotels, availability, and local maps.</p>
    </div>

    <div class="row g-4">
        <?php foreach ($destinations as $dest): ?>
            <div class="col-md-6 col-lg-4">
                <div class="ss-card h-100 d-flex flex-column">
                    <img src="<?= e($dest['hero_image']) ?>" alt="<?= e($dest['name']) ?>" class="dest-card-img" loading="lazy">
                    <div class="p-4 flex-grow-1 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h4 class="fw-bold text-navy mb-0"><?= e($dest['name']) ?></h4>
                            <span class="badge bg-teal"><?= (int)$dest['hotel_count'] ?> Hotels</span>
                        </div>
                        <p class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($dest['division']) ?> &bull; Best: <?= e($dest['best_season']) ?></p>
                        <p class="small text-secondary flex-grow-1"><?= e($dest['description']) ?></p>
                        <a href="/pages/hotels.php?destination=<?= (int)$dest['id'] ?>" class="btn btn-coral w-100 mt-2">
                            Explore Hotels <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

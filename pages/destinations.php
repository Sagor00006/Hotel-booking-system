<?php
require_once __DIR__ . "/../includes/bootstrap.php";

$destinations = $pdo->query("SELECT id, name, division, best_season, description, image FROM destinations ORDER BY id ASC")->fetchAll();

$pageTitle = "Destinations in Bangladesh - StaySafe";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5">
    <div class="mb-4">
        <h1 class="h2 mb-1">Explore Bangladesh</h1>
        <p class="text-muted mb-0">12 destinations across the country, from sea beaches to hill valleys and heritage towns.</p>
    </div>

    <div class="row g-4">
        <?php foreach ($destinations as $dest): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card-clean h-100 d-flex flex-column">
                    <img src="<?php echo baseUrl($dest["image"]); ?>" alt="<?php echo e($dest["name"]); ?>" class="card-img-cover">
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h2 class="h5 mb-0"><?php echo e($dest["name"]); ?></h2>
                            <span class="badge badge-season"><?php echo e($dest["division"]); ?></span>
                        </div>
                        <p class="small text-muted mb-2">Best time: <?php echo e($dest["best_season"]); ?></p>
                        <p class="small mb-3 flex-grow-1"><?php echo e($dest["description"]); ?></p>
                        <a href="<?php echo baseUrl("pages/hotels.php?destination=" . (int)$dest["id"]); ?>" class="btn btn-sm btn-primary-green align-self-start">
                            Find hotels here
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

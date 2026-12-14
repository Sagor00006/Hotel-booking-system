<?php
require_once "includes/bootstrap.php";
$pageTitle = "Find your next stay";
$assetPrefix = "assets/";
$homePrefix = "";
$pagePrefix = "pages/";

$stmt = $pdo->query("SELECT id, name, city, description, image_url FROM hotels ORDER BY id DESC LIMIT 3");
$hotels = $stmt->fetchAll();

require "includes/header.php";
?>
<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <p class="eyebrow">FIND A PLACE TO STAY</p>
            <h1>Make your next trip feel like home.</h1>
            <p class="lead">Search hotels, explore rooms and find a stay that suits your trip.</p>
            <form class="search-panel row g-2" action="pages/hotels.php" method="get">
                <div class="col-md-9">
                    <label class="form-label" for="search">Destination or hotel name</label>
                    <input class="form-control form-control-lg" type="search" id="search" name="search" placeholder="Where do you want to go?">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary btn-lg w-100" type="submit">Search hotels</button>
                </div>
            </form>
        </div>
    </div>
</section>

<section class="container section-space">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div><p class="eyebrow">EXPLORE</p><h2>Featured hotels</h2></div>
        <a href="pages/hotels.php" class="text-link">View all hotels</a>
    </div>
    <div class="row g-4">
        <?php if ($hotels): ?>
            <?php foreach ($hotels as $hotel): ?>
                <div class="col-md-4">
                    <article class="hotel-card h-100">
                        <img src="<?= e($hotel["image_url"] ?: "https://placehold.co/800x500?text=Hotel") ?>" alt="<?= e($hotel["name"]) ?>">
                        <div class="p-3">
                            <p class="eyebrow mb-1"><?= e($hotel["city"]) ?></p>
                            <h3 class="h5"><?= e($hotel["name"]) ?></h3>
                            <p class="text-muted"><?= e(substr($hotel["description"] ?? "", 0, 105)) ?></p>
                            <a class="btn btn-outline-primary" href="pages/hotel-details.php?id=<?= (int)$hotel["id"] ?>">View details</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12"><div class="empty-state">No hotels have been added yet. Add sample hotels using database.sql.</div></div>
        <?php endif; ?>
    </div>
</section>
<?php require "includes/footer.php"; ?>

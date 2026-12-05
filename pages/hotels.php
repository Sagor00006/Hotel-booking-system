<?php
require_once "../includes/bootstrap.php";
$pageTitle = "Browse hotels";
$assetPrefix = "../assets/";
$homePrefix = "../";
$pagePrefix = "";
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare("SELECT * FROM hotels WHERE name LIKE ? OR city LIKE ? ORDER BY name");
    $term = "%" . $search . "%";
    $stmt->execute([$term, $term]);
} else {
    $stmt = $pdo->query("SELECT * FROM hotels ORDER BY name");
}
$hotels = $stmt->fetchAll();
require "../includes/header.php";
?>
<section class="container section-space">
    <p class="eyebrow">FIND YOUR STAY</p>
    <h1 class="mb-4">Explore hotels</h1>
    <form class="row g-2 mb-4" method="get">
        <div class="col-md-9"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search by hotel or city"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Search</button></div>
    </form>
    <div class="row g-4">
        <?php foreach ($hotels as $hotel): ?>
            <div class="col-md-4">
                <article class="hotel-card h-100">
                    <img src="<?= e($hotel["image_url"] ?: "https://placehold.co/800x500?text=Hotel") ?>" alt="<?= e($hotel["name"]) ?>">
                    <div class="p-3">
                        <p class="eyebrow mb-1"><?= e($hotel["city"]) ?></p>
                        <h2 class="h5"><?= e($hotel["name"]) ?></h2>
                        <p class="text-muted"><?= e(substr($hotel["description"] ?? "", 0, 120)) ?></p>
                        <a class="btn btn-outline-primary" href="hotel-details.php?id=<?= (int)$hotel["id"] ?>">View details</a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
        <?php if (!$hotels): ?><div class="col-12"><div class="empty-state">No matching hotels found.</div></div><?php endif; ?>
    </div>
</section>
<?php require "../includes/footer.php"; ?>

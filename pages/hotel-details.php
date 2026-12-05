<?php
require_once "../includes/bootstrap.php";
$pageTitle = "Hotel details";
$assetPrefix = "../assets/";
$homePrefix = "../";
$pagePrefix = "";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt->execute([$id ?: 0]);
$hotel = $stmt->fetch();

if (!$hotel) {
    http_response_code(404);
}
$rooms = [];
if ($hotel) {
    $roomStmt = $pdo->prepare("SELECT * FROM rooms WHERE hotel_id = ? AND status = 'available' ORDER BY price_per_night");
    $roomStmt->execute([$hotel["id"]]);
    $rooms = $roomStmt->fetchAll();
}
require "../includes/header.php";
?>
<section class="container section-space">
    <?php if (!$hotel): ?>
        <div class="empty-state"><h1 class="h3">Hotel not found</h1><a href="hotels.php">Back to hotels</a></div>
    <?php else: ?>
        <img class="detail-image mb-4" src="<?= e($hotel["image_url"] ?: "https://placehold.co/1200x500?text=Hotel") ?>" alt="<?= e($hotel["name"]) ?>">
        <p class="eyebrow"><?= e($hotel["city"]) ?></p>
        <h1><?= e($hotel["name"]) ?></h1>
        <p class="detail-description"><?= nl2br(e($hotel["description"])) ?></p>
        <h2 class="h4 mt-5 mb-3">Available rooms</h2>
        <div class="row g-3">
            <?php foreach ($rooms as $room): ?>
                <div class="col-md-4"><div class="room-card">
                    <h3 class="h5"><?= e($room["room_type"]) ?></h3>
                    <p><?= (int)$room["capacity"] ?> guests</p>
                    <strong>৳<?= number_format((float)$room["price_per_night"], 2) ?> / night</strong>
                </div></div>
            <?php endforeach; ?>
            <?php if (!$rooms): ?><div class="col-12"><p class="text-muted">No available rooms are listed for this hotel yet.</p></div><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php require "../includes/footer.php"; ?>

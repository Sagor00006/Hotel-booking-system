<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

$userId = currentUser()["id"];

$bookingsStmt = $pdo->prepare("
    SELECT b.*, r.room_type, h.id AS hotel_id, h.name AS hotel_name, d.name AS destination_name
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    JOIN destinations d ON h.destination_id = d.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$bookingsStmt->execute([$userId]);
$bookings = $bookingsStmt->fetchAll();

$wishStmt = $pdo->prepare("
    SELECT h.id, h.name, h.address, h.image, d.name AS destination_name
    FROM wishlist w
    JOIN hotels h ON w.hotel_id = h.id
    JOIN destinations d ON h.destination_id = d.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$wishStmt->execute([$userId]);
$wishlist = $wishStmt->fetchAll();

$pageTitle = "My Bookings - StaySafe";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5">
    <h1 class="h2 mb-4">My Bookings</h1>

    <?php if (!$bookings): ?>
        <div class="card-clean p-4 mb-5">
            <p class="mb-2">You have not booked any rooms yet.</p>
            <a href="<?php echo baseUrl("pages/hotels.php"); ?>" class="btn btn-sm btn-primary-green">Browse Hotels</a>
        </div>
    <?php else: ?>
        <div class="table-responsive card-clean p-3 mb-5">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hotel &amp; Room</th>
                        <th>Dates</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?php echo (int)$b["id"]; ?></td>
                            <td>
                                <a href="<?php echo baseUrl("pages/hotel-details.php?id=" . (int)$b["hotel_id"]); ?>" class="fw-semibold text-decoration-none">
                                    <?php echo e($b["hotel_name"]); ?>
                                </a>
                                <div class="small text-muted"><?php echo e($b["room_type"]); ?> &middot; <?php echo e($b["destination_name"]); ?></div>
                            </td>
                            <td class="small"><?php echo e($b["check_in"]); ?> to <?php echo e($b["check_out"]); ?></td>
                            <td class="fw-semibold"><?php echo formatBdt($b["total_price"]); ?></td>
                            <td>
                                <?php
                                $badge = "secondary";
                                if ($b["status"] === "confirmed") $badge = "success";
                                elseif ($b["status"] === "pending") $badge = "warning text-dark";
                                elseif ($b["status"] === "cancelled") $badge = "danger";
                                ?>
                                <span class="badge bg-<?php echo $badge; ?>"><?php echo e(ucfirst($b["status"])); ?></span>
                            </td>
                            <td>
                                <?php if ($b["status"] === "pending"): ?>
                                    <a href="<?php echo baseUrl("pages/payment.php?booking_id=" . (int)$b["id"]); ?>" class="btn btn-sm btn-accent">Pay</a>
                                <?php endif; ?>
                                <?php if ($b["status"] !== "cancelled" && $b["check_in"] >= date("Y-m-d")): ?>
                                    <form action="<?php echo baseUrl("handlers/cancel_booking.php"); ?>" method="POST" class="d-inline" onsubmit="return confirm('Cancel this booking?');">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo (int)$b["id"]; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="h4 mb-3">Saved Wishlist</h2>
    <?php if (!$wishlist): ?>
        <p class="text-muted small">No saved hotels yet. Click "Save to Wishlist" on any hotel page.</p>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($wishlist as $item): ?>
                <div class="col-md-4">
                    <div class="card-clean h-100">
                        <img src="<?php echo baseUrl($item["image"]); ?>" alt="<?php echo e($item["name"]); ?>" class="card-img-cover">
                        <div class="p-3">
                            <span class="small text-muted"><?php echo e($item["destination_name"]); ?></span>
                            <h3 class="h6 mt-1 mb-2"><?php echo e($item["name"]); ?></h3>
                            <a href="<?php echo baseUrl("pages/hotel-details.php?id=" . (int)$item["id"]); ?>" class="btn btn-sm btn-primary-green">View Hotel</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

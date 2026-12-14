<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireOwner();

$ownerId = currentUser()["id"];

// Owner's hotels
$hotelsStmt = $pdo->prepare("
    SELECT h.*, d.name AS destination_name
    FROM hotels h
    JOIN destinations d ON h.destination_id = d.id
    WHERE h.owner_id = ?
    ORDER BY h.id DESC
");
$hotelsStmt->execute([$ownerId]);
$myHotels = $hotelsStmt->fetchAll();

// Stats
$statsStmt = $pdo->prepare("
    SELECT COUNT(b.id) AS total_bookings,
           COALESCE(SUM(CASE WHEN b.status = 'confirmed' THEN b.total_price ELSE 0 END), 0) AS total_revenue
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE h.owner_id = ?
");
$statsStmt->execute([$ownerId]);
$stats = $statsStmt->fetch();

// Bookings per month for Chart.js
$chartStmt = $pdo->prepare("
    SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS month_label, COUNT(b.id) AS total
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE h.owner_id = ?
    GROUP BY DATE_FORMAT(b.created_at, '%Y-%m')
    ORDER BY month_label ASC
    LIMIT 12
");
$chartStmt->execute([$ownerId]);
$chartRows = $chartStmt->fetchAll();

$chartLabels = array_column($chartRows, "month_label");
$chartCounts = array_map("intval", array_column($chartRows, "total"));

// Recent bookings for owner's hotels
$bookingsStmt = $pdo->prepare("
    SELECT b.*, u.name AS guest_name, r.room_type, h.name AS hotel_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE h.owner_id = ?
    ORDER BY b.created_at DESC
    LIMIT 30
");
$bookingsStmt->execute([$ownerId]);
$bookings = $bookingsStmt->fetchAll();

$destinations = $pdo->query("SELECT id, name FROM destinations ORDER BY name ASC")->fetchAll();

$useChart = true;
$pageTitle = "Owner Dashboard - StaySafe";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5">
    <h1 class="h2 mb-4">Owner Dashboard</h1>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-box">
                <div class="small text-muted">My Hotels</div>
                <div class="h3 mb-0"><?php echo count($myHotels); ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div class="small text-muted">Total Bookings</div>
                <div class="h3 mb-0"><?php echo (int)$stats["total_bookings"]; ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div class="small text-muted">Confirmed Revenue</div>
                <div class="h3 mb-0"><?php echo formatBdt($stats["total_revenue"]); ?></div>
            </div>
        </div>
    </div>

    <div class="card-clean p-4 mb-4">
        <h2 class="h5 mb-3">Bookings Per Month</h2>
        <canvas id="bookingsChart" height="90"></canvas>
    </div>

    <div class="card-clean p-4 mb-4">
        <h2 class="h5 mb-3">Recent Bookings</h2>
        <?php if (!$bookings): ?>
            <p class="text-muted small mb-0">No bookings for your hotels yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Guest</th>
                            <th>Hotel &amp; Room</th>
                            <th>Dates</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><?php echo (int)$b["id"]; ?></td>
                                <td><?php echo e($b["guest_name"]); ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($b["hotel_name"]); ?></div>
                                    <div class="small text-muted"><?php echo e($b["room_type"]); ?></div>
                                </td>
                                <td class="small"><?php echo e($b["check_in"]); ?> to <?php echo e($b["check_out"]); ?></td>
                                <td><?php echo formatBdt($b["total_price"]); ?></td>
                                <td>
                                    <form action="<?php echo baseUrl("handlers/owner_booking_status.php"); ?>" method="POST" class="d-flex gap-1">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo (int)$b["id"]; ?>">
                                        <select name="status" class="form-select form-select-sm w-auto">
                                            <option value="pending" <?php echo $b["status"] === "pending" ? "selected" : ""; ?>>Pending</option>
                                            <option value="confirmed" <?php echo $b["status"] === "confirmed" ? "selected" : ""; ?>>Confirmed</option>
                                            <option value="cancelled" <?php echo $b["status"] === "cancelled" ? "selected" : ""; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary-green">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-clean p-4">
                <h2 class="h5 mb-3">Add New Hotel</h2>
                <form action="<?php echo baseUrl("handlers/owner_hotel_handler.php"); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrfField(); ?>
                    <div class="mb-2">
                        <label class="form-label small">Hotel Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Destination</label>
                        <select name="destination_id" class="form-select form-select-sm" required>
                            <?php foreach ($destinations as $dest): ?>
                                <option value="<?php echo (int)$dest["id"]; ?>"><?php echo e($dest["name"]); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Address</label>
                        <input type="text" name="address" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Amenities (comma-separated)</label>
                        <input type="text" name="amenities" class="form-control form-control-sm" placeholder="WiFi,AC,Breakfast,Parking">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Description</label>
                        <textarea name="description" rows="2" class="form-control form-control-sm" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Hotel Image (JPG, PNG, WEBP, max 2MB)</label>
                        <input type="file" name="image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary-green">Add Hotel</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-clean p-4">
                <h2 class="h5 mb-3">Add Room to Your Hotel</h2>
                <?php if (!$myHotels): ?>
                    <p class="text-muted small mb-0">Add a hotel first before adding rooms.</p>
                <?php else: ?>
                    <form action="<?php echo baseUrl("handlers/owner_room_handler.php"); ?>" method="POST" enctype="multipart/form-data">
                        <?php echo csrfField(); ?>
                        <div class="mb-2">
                            <label class="form-label small">Hotel</label>
                            <select name="hotel_id" class="form-select form-select-sm" required>
                                <?php foreach ($myHotels as $h): ?>
                                    <option value="<?php echo (int)$h["id"]; ?>"><?php echo e($h["name"]); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Room Type</label>
                            <input type="text" name="room_type" class="form-control form-control-sm" placeholder="Deluxe Double" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">Price / Night (BDT)</label>
                                <input type="number" name="price_per_night" class="form-control form-control-sm" min="500" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">Capacity (Guests)</label>
                                <input type="number" name="capacity" class="form-control form-control-sm" min="1" max="10" value="2" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Amenities</label>
                            <input type="text" name="amenities" class="form-control form-control-sm" placeholder="AC,WiFi,TV">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Room Image (JPG, PNG, WEBP, max 2MB)</label>
                            <input type="file" name="image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" required>
                        </div>
                        <button type="submit" class="btn btn-sm btn-accent">Add Room</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
window.OWNER_CHART_DATA = {
    labels: <?php echo json_encode($chartLabels); ?>,
    counts: <?php echo json_encode($chartCounts); ?>
};
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

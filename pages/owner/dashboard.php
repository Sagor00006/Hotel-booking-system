<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$user = requireRole('owner');
$ownerId = $user['id'];
$pdo = getPDO();

// Summary metrics
$totBookingsStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings b JOIN rooms r ON b.room_id = r.id JOIN hotels h ON r.hotel_id = h.id WHERE h.owner_id = ?"
);
$totBookingsStmt->execute([$ownerId]);
$totalBookings = (int)$totBookingsStmt->fetchColumn();

$revStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.amount), 0)
     FROM payments p
     JOIN bookings b ON p.booking_id = b.id
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     WHERE h.owner_id = ? AND p.status = 'paid'"
);
$revStmt->execute([$ownerId]);
$totalRevenue = (float)$revStmt->fetchColumn();

$avgRatStmt = $pdo->prepare(
    "SELECT COALESCE(AVG(rv.rating), 0)
     FROM reviews rv
     JOIN hotels h ON rv.hotel_id = h.id
     WHERE h.owner_id = ?"
);
$avgRatStmt->execute([$ownerId]);
$avgRating = round((float)$avgRatStmt->fetchColumn(), 1);

// Status counts for Doughnut chart
$statusStmt = $pdo->prepare(
    "SELECT b.status, COUNT(*) AS cnt
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     WHERE h.owner_id = ?
     GROUP BY b.status"
);
$statusStmt->execute([$ownerId]);
$statusRows = $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Revenue per hotel for Bar chart
$hotelRevStmt = $pdo->prepare(
    "SELECT h.name, COALESCE(SUM(CASE WHEN p.status = 'paid' THEN p.amount ELSE 0 END), 0) AS rev
     FROM hotels h
     LEFT JOIN rooms r ON r.hotel_id = h.id
     LEFT JOIN bookings b ON b.room_id = r.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE h.owner_id = ?
     GROUP BY h.id
     ORDER BY rev DESC
     LIMIT 6"
);
$hotelRevStmt->execute([$ownerId]);
$hotelRevRows = $hotelRevStmt->fetchAll();

// Bookings per month for Line chart
$monthlyStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     WHERE h.owner_id = ?
     GROUP BY ym
     ORDER BY ym ASC
     LIMIT 12"
);
$monthlyStmt->execute([$ownerId]);
$monthlyRows = $monthlyStmt->fetchAll();

// Recent bookings
$recentStmt = $pdo->prepare(
    "SELECT b.*, r.name AS room_name, h.name AS hotel_name
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     WHERE h.owner_id = ?
     ORDER BY b.created_at DESC
     LIMIT 15"
);
$recentStmt->execute([$ownerId]);
$recentBookings = $recentStmt->fetchAll();

$pageTitle = 'Owner Dashboard — STAYSAFE';
$loadCharts = true;
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="fw-bold text-navy mb-0">Owner Dashboard</h1>
            <p class="text-muted small mb-0">Manage your properties, rooms, and reservations</p>
        </div>
        <a href="/pages/owner/hotels.php" class="btn btn-coral"><i class="bi bi-building me-1"></i> Manage Hotels &amp; Rooms</a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Total Bookings</div>
                <div class="fs-3 fw-bold text-navy"><?= $totalBookings ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Paid Revenue</div>
                <div class="fs-3 fw-bold text-teal"><?= formatBDT($totalRevenue) ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Confirmed Stays</div>
                <div class="fs-3 fw-bold text-navy"><?= (int)($statusRows['confirmed'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Average Rating</div>
                <div class="fs-3 fw-bold text-warning"><?= $avgRating ?> ★</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-4 mb-5">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold text-navy">Bookings per Month</h6>
                <canvas id="monthlyChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold text-navy">Revenue per Hotel (BDT)</h6>
                <canvas id="hotelRevChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold text-navy">Booking Status</h6>
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Bookings Table -->
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <h5 class="fw-bold text-navy mb-3">Recent Bookings</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Ref</th>
                        <th>Guest</th>
                        <th>Hotel / Room</th>
                        <th>Dates</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentBookings)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No bookings yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentBookings as $b): ?>
                            <tr id="booking-row-<?= (int)$b['id'] ?>">
                                <td><code><?= e($b['booking_ref']) ?></code></td>
                                <td><?= e($b['guest_name']) ?><br><span class="text-muted"><?= e($b['guest_phone']) ?></span></td>
                                <td><?= e($b['hotel_name']) ?><br><span class="text-muted"><?= e($b['room_name']) ?></span></td>
                                <td><?= formatDate($b['check_in']) ?> – <?= formatDate($b['check_out']) ?></td>
                                <td class="fw-semibold text-teal"><?= formatBDT($b['total_amount']) ?></td>
                                <td><span class="badge bg-secondary text-uppercase status-badge"><?= e($b['status']) ?></span></td>
                                <td>
                                    <?php if ($b['status'] === 'pending'): ?>
                                        <button class="btn btn-success btn-sm" onclick="updateBookingStatus(<?= (int)$b['id'] ?>, 'confirmed', this)">Confirm</button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="updateBookingStatus(<?= (int)$b['id'] ?>, 'cancelled', this)">Cancel</button>
                                    <?php elseif ($b['status'] === 'confirmed'): ?>
                                        <button class="btn btn-primary btn-sm" onclick="updateBookingStatus(<?= (int)$b['id'] ?>, 'completed', this)">Complete</button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="updateBookingStatus(<?= (int)$b['id'] ?>, 'cancelled', this)">Cancel</button>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function updateBookingStatus(bookingId, newStatus, btn) {
    btn.disabled = true;
    try {
        const res = await fetch('/handlers/owner_booking_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': StaySafe.getCsrfToken()
            },
            body: `booking_id=${bookingId}&status=${encodeURIComponent(newStatus)}`
        });
        const json = await res.json();
        if (!json.success) {
            StaySafe.showToast(json.message || 'Update failed', 'danger');
            btn.disabled = false;
            return;
        }
        StaySafe.showToast('Booking status updated to ' + newStatus, 'success');
        setTimeout(() => window.location.reload(), 600);
    } catch (e) {
        StaySafe.showToast('Network error', 'danger');
        btn.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($monthlyRows, 'ym')) ?>,
            datasets: [{
                label: 'Bookings',
                data: <?= json_encode(array_map('intval', array_column($monthlyRows, 'cnt'))) ?>,
                borderColor: '#0B6E6E',
                tension: 0.3,
                fill: false
            }]
        }
    });

    new Chart(document.getElementById('hotelRevChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($hotelRevRows, 'name')) ?>,
            datasets: [{
                label: 'Revenue (৳)',
                data: <?= json_encode(array_map('floatval', array_column($hotelRevRows, 'rev'))) ?>,
                backgroundColor: '#FF6B4A'
            }]
        }
    });

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
            datasets: [{
                data: [
                    <?= (int)($statusRows['pending'] ?? 0) ?>,
                    <?= (int)($statusRows['confirmed'] ?? 0) ?>,
                    <?= (int)($statusRows['completed'] ?? 0) ?>,
                    <?= (int)($statusRows['cancelled'] ?? 0) ?>
                ],
                backgroundColor: ['#F59E0B', '#10B981', '#0B6E6E', '#6B7280']
            }]
        }
    });
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

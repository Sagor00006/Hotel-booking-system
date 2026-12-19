<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = requireRole('customer');

$pdo = getPDO();
$stmt = $pdo->prepare(
    "SELECT b.*, r.name AS room_name, h.name AS hotel_name, h.id AS hotel_id, d.name AS destination_name
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN hotels h ON r.hotel_id = h.id
     JOIN destinations d ON h.destination_id = d.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC"
);
$stmt->execute([$user['id']]);
$all = $stmt->fetchAll();

$upcoming = array_filter($all, fn($b) => in_array($b['status'], ['pending', 'confirmed'], true));
$completed = array_filter($all, fn($b) => $b['status'] === 'completed');
$cancelled = array_filter($all, fn($b) => $b['status'] === 'cancelled');

$pageTitle = 'My Bookings — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="fw-bold text-navy mb-4">My Bookings</h1>

    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabUpcoming">Upcoming (<?= count($upcoming) ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCompleted">Completed (<?= count($completed) ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCancelled">Cancelled (<?= count($cancelled) ?>)</button></li>
    </ul>

    <div class="tab-content">
        <?php foreach (['tabUpcoming' => $upcoming, 'tabCompleted' => $completed, 'tabCancelled' => $cancelled] as $tabId => $list): ?>
            <div class="tab-pane fade <?= $tabId === 'tabUpcoming' ? 'show active' : '' ?>" id="<?= $tabId ?>">
                <?php if (empty($list)): ?>
                    <div class="p-4 bg-sand rounded-4 text-center text-muted">No bookings in this category.</div>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($list as $b): ?>
                            <div class="card border rounded-4 p-3">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-8">
                                        <span class="badge bg-<?= $b['status'] === 'confirmed' ? 'success' : ($b['status'] === 'pending' ? 'warning text-dark' : ($b['status'] === 'completed' ? 'primary' : 'secondary')) ?> mb-1 text-uppercase">
                                            <?= e($b['status']) ?>
                                        </span>
                                        <span class="small text-muted ms-2"><?= e($b['booking_ref']) ?></span>
                                        <h5 class="fw-bold text-navy mb-1"><?= e($b['hotel_name']) ?></h5>
                                        <p class="small text-muted mb-0">
                                            <?= e($b['room_name']) ?> &bull; <?= formatDate($b['check_in']) ?> – <?= formatDate($b['check_out']) ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-md-end">
                                        <div class="fw-bold text-teal fs-5 mb-2"><?= formatBDT($b['total_amount']) ?></div>
                                        <div class="d-flex flex-wrap justify-content-md-end gap-2">
                                            <?php if ($b['status'] === 'pending'): ?>
                                                <a href="/pages/payment.php?booking_id=<?= (int)$b['id'] ?>" class="btn btn-coral btn-sm">Pay Now</a>
                                            <?php elseif ($b['status'] === 'confirmed'): ?>
                                                <a href="/pages/booking-success.php?booking_id=<?= (int)$b['id'] ?>" class="btn btn-outline-primary btn-sm">Voucher</a>
                                            <?php endif; ?>
                                            <?php if (in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="openCancelModal(<?= (int)$b['id'] ?>, '<?= e($b['booking_ref']) ?>')">Cancel</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Cancel Confirmation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="/handlers/booking_cancel.php" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="booking_id" id="cancelBookingId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Cancel Booking</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to cancel booking <strong id="cancelBookingRef"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep Booking</button>
                    <button type="submit" class="btn btn-danger btn-sm">Yes, Cancel Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCancelModal(id, ref) {
    document.getElementById('cancelBookingId').value = id;
    document.getElementById('cancelBookingRef').textContent = ref;
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

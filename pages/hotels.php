<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = getPDO();
$destinations = $pdo->query('SELECT * FROM destinations ORDER BY id ASC')->fetchAll();

$selectedDestId = (int)($_GET['destination'] ?? 0);
$selectedDest = null;
foreach ($destinations as $d) {
    if ((int)$d['id'] === $selectedDestId) {
        $selectedDest = $d;
        break;
    }
}

$checkIn = $_GET['check_in'] ?? date('Y-m-d');
$checkOut = $_GET['check_out'] ?? date('Y-m-d', strtotime('+1 day'));
$guests = max(1, (int)($_GET['guests'] ?? 1));

$pageTitle = ($selectedDest ? $selectedDest['name'] . ' Hotels' : 'Browse Hotels') . ' — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <?php if ($selectedDest): ?>
        <div class="card border-0 bg-sand rounded-4 p-4 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="badge bg-teal mb-2"><?= e($selectedDest['division']) ?> &bull; Best: <?= e($selectedDest['best_season']) ?></span>
                    <h2 class="fw-bold text-navy mb-2"><?= e($selectedDest['name']) ?></h2>
                    <p class="text-secondary mb-0"><?= e($selectedDest['description']) ?></p>
                </div>
                <div class="col-lg-4">
                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden border">
                        <iframe src="https://www.google.com/maps?q=<?= e($selectedDest['lat']) ?>,<?= e($selectedDest['lng']) ?>&z=12&output=embed" loading="lazy" allowfullscreen></iframe>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-navy mb-0">Available Hotels</h3>
            <p class="small text-muted mb-0" id="resultsCount">Loading hotels...</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button class="btn btn-outline-primary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterOffcanvas">
                <i class="bi bi-funnel me-1"></i> Filters
            </button>
            <select id="sortSelect" class="form-select form-select-sm" style="width:auto;">
                <option value="rating_desc">Top Rated</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="stars_desc">Star Rating</option>
            </select>
        </div>
    </div>

    <div class="row g-4">
        <!-- Filter Sidebar (Desktop) & Offcanvas (Mobile) -->
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filterOffcanvas">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title fw-bold text-navy">Filter Hotels</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterOffcanvas"></button>
                </div>
                <div class="offcanvas-body">
                    <form id="filterForm" class="w-100 bg-white border rounded-4 p-3">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Destination</label>
                            <select name="destination" class="form-select form-select-sm">
                                <option value="">All Destinations</option>
                                <?php foreach ($destinations as $d): ?>
                                    <option value="<?= (int)$d['id'] ?>" <?= (int)$d['id'] === $selectedDestId ? 'selected' : '' ?>>
                                        <?= e($d['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Check-in</label>
                                <input type="date" name="check_in" class="form-control form-control-sm" value="<?= e($checkIn) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Check-out</label>
                                <input type="date" name="check_out" class="form-control form-control-sm" value="<?= e($checkOut) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Guests</label>
                            <input type="number" name="guests" min="1" max="10" class="form-control form-control-sm" value="<?= $guests ?>">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Min ৳</label>
                                <input type="number" name="min_price" min="0" step="500" class="form-control form-control-sm" placeholder="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Max ৳</label>
                                <input type="number" name="max_price" min="0" step="500" class="form-control form-control-sm" placeholder="20000">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Room Type</label>
                            <select name="room_type" class="form-select form-select-sm">
                                <option value="">Any Type</option>
                                <option value="Standard">Standard</option>
                                <option value="Deluxe">Deluxe</option>
                                <option value="Family Suite">Family Suite</option>
                                <option value="Sea View">Sea View</option>
                                <option value="Hill View">Hill View</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Star Rating</label>
                            <?php foreach ([5, 4, 3, 2] as $st): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="stars[]" value="<?= $st ?>" id="star<?= $st ?>">
                                    <label class="form-check-label small" for="star<?= $st ?>"><?= $st ?>★</label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Amenities</label>
                            <?php foreach (['WiFi', 'AC', 'Pool', 'Restaurant', 'Parking', 'Sea View', 'Hill View', 'Breakfast'] as $am): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= e($am) ?>" id="am_<?= e($am) ?>">
                                    <label class="form-check-label small" for="am_<?= e($am) ?>"><?= e($am) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-coral btn-sm w-100">Apply Filters</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Results Grid -->
        <div class="col-lg-9">
            <div id="hotelsGrid" class="row g-4"></div>
            <div id="emptyState" class="text-center py-5 d-none">
                <i class="bi bi-building-slash fs-1 text-muted"></i>
                <h5 class="mt-3 text-navy">No hotels match your filters</h5>
                <p class="text-muted small">Try adjusting your dates, price range, or amenities.</p>
            </div>
            <div class="text-center mt-4">
                <button id="loadMoreBtn" class="btn btn-outline-primary d-none">Load More Hotels</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('filterForm');
    const sortSelect = document.getElementById('sortSelect');
    const grid = document.getElementById('hotelsGrid');
    const emptyState = document.getElementById('emptyState');
    const countEl = document.getElementById('resultsCount');
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    let currentPage = 1;

    function showSkeletons() {
        grid.innerHTML = Array(6).fill(0).map(() => `
            <div class="col-md-6 col-xl-4">
                <div class="ss-card p-3">
                    <div class="skeleton mb-3" style="height:180px;"></div>
                    <div class="skeleton mb-2" style="height:20px;width:70%;"></div>
                    <div class="skeleton" style="height:16px;width:45%;"></div>
                </div>
            </div>
        `).join('');
    }

    function renderHotels(hotels, append = false) {
        if (!append) grid.innerHTML = '';
        if (hotels.length === 0 && !append) {
            emptyState.classList.remove('d-none');
            return;
        }
        emptyState.classList.add('d-none');

        const html = hotels.map(h => `
            <div class="col-md-6 col-xl-4">
                <div class="ss-card h-100 position-relative d-flex flex-column">
                    <button type="button" class="wishlist-btn ${h.in_wishlist ? 'active' : ''}" onclick="StaySafe.toggleWishlist(${h.id}, this)" title="Save to Wishlist">
                        <i class="bi ${h.in_wishlist ? 'bi-heart-fill' : 'bi-heart'}"></i>
                    </button>
                    <img src="${StaySafe.escapeHtml(h.cover_image)}" alt="${StaySafe.escapeHtml(h.name)}" class="ss-card-img" loading="lazy">
                    <div class="p-3 flex-grow-1 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-teal">${h.star_rating} ★</span>
                            <span class="small text-muted"><i class="bi bi-star-fill text-warning"></i> ${h.avg_rating} (${h.review_count})</span>
                        </div>
                        <h5 class="fw-bold text-navy mb-1">${StaySafe.escapeHtml(h.name)}</h5>
                        <p class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i>${StaySafe.escapeHtml(h.destination_name)}</p>
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                            <div>
                                <span class="fw-bold text-teal">${StaySafe.formatBDT(h.min_price)}</span>
                                <span class="small text-muted">/ night</span>
                            </div>
                            <a href="/pages/hotel-details.php?id=${h.id}" class="btn btn-coral btn-sm">View Rooms</a>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
        grid.insertAdjacentHTML('beforeend', html);
    }

    async function fetchHotels(page = 1, append = false) {
        currentPage = page;
        if (!append) showSkeletons();

        const fd = new FormData(form);
        fd.append('sort', sortSelect.value);
        fd.append('page', page);
        const params = new URLSearchParams(fd);

        // Update shareable URL
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        window.history.replaceState({}, '', newUrl);

        try {
            const res = await fetch(`/handlers/hotels_search.php?${params.toString()}`);
            const json = await res.json();
            if (!json.success) {
                StaySafe.showToast(json.message || 'Search failed', 'danger');
                return;
            }
            const data = json.data;
            countEl.textContent = `${data.total} hotel${data.total === 1 ? '' : 's'} found`;
            renderHotels(data.hotels, append);
            loadMoreBtn.classList.toggle('d-none', !data.has_more);
        } catch (err) {
            StaySafe.showToast('Error loading hotels.', 'danger');
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchHotels(1, false);
    });
    sortSelect.addEventListener('change', () => fetchHotels(1, false));
    loadMoreBtn.addEventListener('click', () => fetchHotels(currentPage + 1, true));

    fetchHotels(1, false);
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

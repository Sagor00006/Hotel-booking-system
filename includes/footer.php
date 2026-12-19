</main>

<footer class="footer-staysafe mt-5 no-print">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="text-white fw-bold mb-2">STAYSAFE</h5>
                <p class="small text-light opacity-75 mb-2">Travel Bangladesh. Stay safe.</p>
                <p class="small text-light opacity-75">Discover verified hotels and resorts across Bangladesh's 12 iconic tourist destinations with instant booking and transparent pricing in BDT.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-semibold mb-3">Explore</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="/pages/destinations.php">Destinations</a></li>
                    <li><a href="/pages/hotels.php">All Hotels</a></li>
                    <li><a href="/pages/about.php">About Us</a></li>
                    <li><a href="/pages/contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="text-white fw-semibold mb-3">Top Spots</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="/pages/hotels.php?destination=1">Cox's Bazar</a></li>
                    <li><a href="/pages/hotels.php?destination=4">Sajek Valley</a></li>
                    <li><a href="/pages/hotels.php?destination=7">Srimangal</a></li>
                    <li><a href="/pages/hotels.php?destination=3">Sundarbans</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-white fw-semibold mb-3">Legal &amp; Support</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="/pages/terms.php">Terms of Service</a></li>
                    <li><a href="/pages/privacy.php">Privacy Policy</a></li>
                    <li class="text-light opacity-75"><i class="bi bi-envelope me-1"></i> support@staysafe.test</li>
                    <li class="text-light opacity-75"><i class="bi bi-telephone me-1"></i> +880 1700-000000</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small opacity-75">
            <span>&copy; <?= date('Y') ?> STAYSAFE. All rights reserved.</span>
            <span>University Software Engineering Project &bull; Demo Payments Only</span>
        </div>
    </div>
</footer>

<!-- Toast container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 no-print" id="ssToastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<?php if (!empty($loadSlick)): ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
<?php endif; ?>
<?php if (!empty($loadCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="/assets/js/app.js"></script>
</body>
</html>

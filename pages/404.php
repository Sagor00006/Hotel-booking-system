<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
http_response_code(404);
$pageTitle = 'Page Not Found — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<div class="container py-5 text-center">
    <h1 class="display-3 fw-bold text-teal">404</h1>
    <h3 class="fw-bold text-navy mb-3">Page Not Found</h3>
    <p class="text-muted mb-4">The page you are looking for does not exist or has been moved.</p>
    <a href="/index.php" class="btn btn-coral px-4">Back to Home</a>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$pageTitle = 'Contact Us — STAYSAFE';
require_once dirname(__DIR__) . '/includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <h1 class="fw-bold text-navy mb-2">Contact Us</h1>
            <p class="text-muted mb-4">Have questions about a booking or want to partner with STAYSAFE? Send us a message.</p>
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <form action="/handlers/contact.php" method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Your Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Subject</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Message</label>
                        <textarea name="message" rows="4" class="form-control" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-coral px-4">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

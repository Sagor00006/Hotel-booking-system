<?php
require_once __DIR__ . "/../includes/bootstrap.php";
requireLogin();

$user = currentUser();
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if (strlen($name) < 2) {
        $errors[] = "Name must be at least 2 characters.";
    }

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $user["id"]]);

        $_SESSION["user"]["name"] = $name;
        $_SESSION["user"]["phone"] = $phone;
        setFlash("success", "Profile updated.");
        header("Location: " . baseUrl("pages/profile.php"));
        exit;
    }
}

$pageTitle = "Profile - StaySafe";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card-clean p-4">
                <h1 class="h3 mb-1">Your Profile</h1>
                <p class="text-muted small mb-4">Role: <strong><?php echo e(ucfirst($user["role"])); ?></strong></p>

                <?php if ($errors): ?>
                    <div class="alert alert-danger py-2">
                        <?php foreach ($errors as $err): ?>
                            <div class="small"><?php echo e($err); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?php echo csrfField(); ?>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo e($user["name"]); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?php echo e($user["email"]); ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo e($user["phone"] ?? ""); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary-green">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

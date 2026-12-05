<?php
require_once "../includes/bootstrap.php";
$pageTitle = "Login";
$assetPrefix = "../assets/";
$homePrefix = "../";
$pagePrefix = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        unset($user["password"]);
        $_SESSION["user"] = $user;
        header("Location: ../index.php");
        exit;
    }
    $error = "Email or password is incorrect.";
}
require "../includes/header.php";
?>
<section class="container narrow-section">
    <div class="form-card">
        <p class="eyebrow">WELCOME BACK</p>
        <h1 class="h2 mb-4">Login to your account</h1>
        <?php if (isset($_GET["registered"])): ?><div class="alert alert-success">Account created. You can now log in.</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" data-validate>
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" type="email" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Login</button>
        </form>
        <p class="mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
    </div>
</section>
<?php require "../includes/footer.php"; ?>

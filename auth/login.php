<?php
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/schema_check.php';
require_once __DIR__ . '/../includes/map_box.php';
requireUpToDateDatabase();
session_start();

require_once __DIR__ . "/../config/db.php";

// People who came from the cart go back to it.
$next = ($_POST["next"] ?? $_GET["next"] ?? "") === "cart" ? "cart" : "";
$afterLogin = $next === "cart" ? "../cart.php" : "../dashboard.php";

if (isset($_SESSION["user_id"])) {
    header("Location: " . $afterLogin);
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {

        $stmt = $pdo->prepare("
            SELECT id, full_name, email, phone, password, role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            if (isset($_POST["remember"])) {
                setcookie(
                    "agrihub_email",
                    $user["email"],
                    time() + (86400 * 30),
                    "/"
                );
            } else {
                setcookie("agrihub_email", "", time() - 3600, "/");
            }

            header("Location: " . $afterLogin);
            exit;

        } else {
            $error = "Invalid email or password.";
        }
    }
}

$savedEmail = $_COOKIE["agrihub_email"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | AgriHub</title>
    <link rel="icon" type="image/png" href="../assets/images/agrihub-logo.png">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=1">
    <link rel="stylesheet" href="../assets/map/agri-map.css?v=3">
    <link rel="stylesheet" href="../assets/css/login.css?v=3">
    <script src="../assets/map/agri-map.js?v=3" defer></script>
</head>

<body class="login-page">

<div class="auth-shell">

    <section class="auth-visual">
        <?= mapBox(['class' => 'auth-map', 'plain' => true, 'base' => '../']) ?>
        <div class="auth-visual-copy">
            <h2>Every farm, cold store and truck on one map</h2>
            <p>Farmers, harvests, cold storage, orders and deliveries across Bangladesh.</p>
        </div>
    </section>

    <section class="auth-panel">
        <a class="login-back" href="../index.php">Back to home</a>

        <div class="auth-card">
            <img class="auth-logo" src="../assets/images/agrihub-logo.png" alt="AgriHub">
            <h1>Welcome back</h1>
            <p class="auth-sub">Sign in to manage your supply chain.</p>

            <?php if ($error !== ""): ?>
                <div class="auth-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($error === "" && isset($_GET["registered"])): ?>
                <div class="auth-success">Your account is ready. Sign in to continue.</div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <input type="hidden" name="next" value="<?= $next ?>">

                <div class="auth-field">
                    <input type="email" id="email" name="email" placeholder=" "
                           value="<?= htmlspecialchars($savedEmail) ?>" required autocomplete="username">
                    <label for="email">Email address</label>
                </div>

                <div class="auth-field">
                    <input type="password" id="password" name="password" placeholder=" "
                           required autocomplete="current-password">
                    <label for="password">Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword()" aria-label="Show password">
                        <?= icon('eye', 18) ?>
                    </button>
                </div>

                <div class="auth-row">
                    <label>
                        <input type="checkbox" name="remember" <?= $savedEmail !== "" ? "checked" : "" ?>>
                        <span>Remember me</span>
                    </label>
                    <a href="#" onclick="event.preventDefault(); alert('Password recovery is not set up yet. Please contact the AgriHub administrator.');">Forgot password?</a>
                </div>

                <button type="submit" class="auth-submit" id="submitBtn">Sign in</button>
            </form>

            <p class="auth-footer">New to AgriHub? <a href="register.php<?= $next ? '?next=cart' : '' ?>">Create an account</a></p>
        </div>
    </section>

</div>

<script>
function togglePassword() {
    const input = document.getElementById("password");
    input.type = input.type === "password" ? "text" : "password";
}

document.getElementById("loginForm").addEventListener("submit", function () {
    const btn = document.getElementById("submitBtn");
    btn.disabled = true;
    btn.textContent = "Signing in...";
});
</script>

</body>
</html>

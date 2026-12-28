<?php
require_once __DIR__ . '/../includes/schema_check.php';
require_once __DIR__ . '/../includes/map_box.php';
requireUpToDateDatabase();
session_start();

require_once __DIR__ . "/../config/db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../dashboard.php");
    exit;
}

$next = ($_POST["next"] ?? $_GET["next"] ?? "") === "cart" ? "cart" : "";
$error = "";
$success = "";

$fullName = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        $fullName === "" ||
        $email === "" ||
        $phone === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {

        $error = "Please complete all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 6) {

        $error = "Password must be at least 6 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        $check = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $error = "An account with this email already exists.";

        } else {

            $hashedPassword =
                password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users
                (
                    full_name,
                    email,
                    phone,
                    password,
                    role
                )
                VALUES (?, ?, ?, ?, 'User')
            ");

            $stmt->execute([
                $fullName,
                $email,
                $phone,
                $hashedPassword
            ]);

            header(
                "Location: login.php?registered=1" . ($next ? "&next=cart" : "")
            );

            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create account | AgriHub</title>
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
            <h1>Create your account</h1>
            <p class="auth-sub">You can start adding farmers and harvests right after.</p>

            <?php if ($error !== ""): ?>
                <div class="auth-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <input type="hidden" name="next" value="<?= $next ?>">

                <div class="auth-field">
                    <input type="text" id="full_name" name="full_name" placeholder=" "
                           value="<?= htmlspecialchars($fullName) ?>" required autocomplete="name">
                    <label for="full_name">Full name</label>
                </div>

                <div class="auth-field">
                    <input type="email" id="email" name="email" placeholder=" "
                           value="<?= htmlspecialchars($email) ?>" required autocomplete="email">
                    <label for="email">Email address</label>
                </div>

                <div class="auth-field">
                    <input type="tel" id="phone" name="phone" placeholder=" "
                           value="<?= htmlspecialchars($phone) ?>" required autocomplete="tel">
                    <label for="phone">Phone number</label>
                </div>

                <div class="auth-field">
                    <input type="password" id="password" name="password" placeholder=" "
                           minlength="6" required autocomplete="new-password">
                    <label for="password">Password, at least 6 characters</label>
                </div>

                <div class="auth-field">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder=" "
                           minlength="6" required autocomplete="new-password">
                    <label for="confirm_password">Password again</label>
                </div>

                <button type="submit" class="auth-submit">Create account</button>
            </form>

            <p class="auth-footer">Already have an account? <a href="login.php<?= $next ? '?next=cart' : '' ?>">Sign in</a></p>
        </div>
    </section>

</div>

</body>
</html>

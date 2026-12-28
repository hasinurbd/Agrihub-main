<?php
require_once __DIR__ . '/../includes/schema_check.php';
require_once __DIR__ . '/../includes/login_reply.php';
requireUpToDateDatabase();
session_start();

require_once __DIR__ . "/../config/db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../dashboard.php");
    exit;
}

$next = ($_POST["next"] ?? $_GET["next"] ?? "") === "cart" ? "cart" : "";
$error = "";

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

            loginReply("", loginPopupUrl("login", $next, "&registered=1"));
        }
    }

    loginReply($error, loginPopupUrl("register", $next));
}

header("Location: " . loginPopupUrl("register", $next));
exit;

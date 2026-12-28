<?php
require_once __DIR__ . '/../includes/schema_check.php';
require_once __DIR__ . '/../includes/login_reply.php';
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

            loginReply("", $afterLogin);

        } else {
            $error = "Invalid email or password.";
        }
    }

    loginReply($error, loginPopupUrl("login", $next));
}

header("Location: " . loginPopupUrl("login", $next, isset($_GET["registered"]) ? "&registered=1" : ""));
exit;

<?php

/*
| Database login.
| These values work with a standard XAMPP installation.
| Change them here if your MySQL user or password is different.
*/

$host = "localhost";
$dbname = "agrihub";
$username = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    http_response_code(503);
    die("Database connection failed: " . $e->getMessage());
}

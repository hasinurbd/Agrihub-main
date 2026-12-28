<?php

// Copied to config/db.php in the container. See hosting/start.php.
try {
    $pdo = hostedDatabase();
} catch (PDOException $e) {
    error_log('AgriHub database: ' . $e->getMessage());
    http_response_code(503);
    die('Database connection failed.');
}

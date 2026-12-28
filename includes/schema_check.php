<?php

/*
| Stops the page with a clear message when the database is older than the code.
| Fix: import database/database.sql into the agrihub database (the single full file).
*/

// config/db.php stops the script when MySQL cannot be reached.
// Show clear steps then, instead of a bare error line.
$databaseReady = false;
ob_start(function ($output) use (&$databaseReady) {
    if ($databaseReady) {
        return $output;
    }
    return databaseMessagePage('AgriHub cannot reach the database',
        '<p>The website needs MySQL to show products, the cart and the map.</p>
        <ol>
            <li>Open the <strong>XAMPP Control Panel</strong> and click <strong>Start</strong> next to <strong>MySQL</strong>.</li>
            <li>Check the user name and password in <code>config\\db.php</code>. The usual XAMPP login is <code>root</code> with an empty password.</li>
            <li>Check that the <strong>agrihub</strong> database exists. If not, import <code>database\\database.sql</code> in phpMyAdmin.</li>
            <li>Reload this page.</li>
        </ol>');
});
require_once __DIR__ . '/../config/db.php';
$databaseReady = true;
ob_end_flush();

function databaseNeedsUpgrade()
{
    global $pdo;

    $tables = ['attachments', 'cold_stores', 'cold_readings', 'products', 'districts', 'district_supply',
        'product_orders', 'product_order_items'];
    $in = "'" . implode("','", $tables) . "'";

    $found = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($in)"
    )->fetchColumn();

    $columns = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() 
           AND ((TABLE_NAME = 'inventory' AND COLUMN_NAME = 'cold_store_id')
             OR (TABLE_NAME IN ('farmers', 'cold_stores', 'products', 'market_orders') AND COLUMN_NAME = 'district_id'))"
    )->fetchColumn();

    return $found < count($tables) || $columns < 5;
}

function requireUpToDateDatabase()
{
    if (!databaseNeedsUpgrade()) {
        return;
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo databaseMessagePage('Your database needs to be re-imported',
        '<p>This version of AgriHub needs tables that your database does not have yet, such as the cart orders.</p>
        <ol>
            <li>Open <code>http://localhost/phpmyadmin</code>.</li>
            <li>Click the <strong>agrihub</strong> database on the left.</li>
            <li>Click the <strong>Import</strong> tab.</li>
            <li>Choose the file <code>database\\database.sql</code> from your AgriHub folder, then click <strong>Go</strong>.</li>
            <li>Come back here and reload this page.</li>
        </ol>
        <p class="note">Your own records are kept. The file only adds what is missing.</p>');
    exit;
}

function databaseMessagePage($title, $body)
{
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $title . ' | AgriHub</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; background: #f5f8f6; color: #1f2a24; margin: 0; }
        .box { max-width: 680px; margin: 60px auto; background: #fff; border: 1px solid #dfe7e2; border-radius: 14px; padding: 32px; box-shadow: 0 8px 24px rgba(13,59,34,.08); }
        h1 { color: #0d3b22; font-size: 24px; margin: 0 0 10px; }
        ol { line-height: 1.8; padding-left: 22px; }
        code { background: #eef5f0; padding: 2px 6px; border-radius: 6px; }
        .note { color: #5d6f64; font-size: 14px; margin-top: 18px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>' . $title . '</h1>
        ' . $body . '
    </div>
</body>
</html>';
}

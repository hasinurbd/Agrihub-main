<?php

/*
| Stops the page with a clear message when the database is older than the code.
| Fix: click the button on that page, or import database/database.sql.
*/

// config/db.php stops the script when MySQL cannot be reached.
// Show clear steps then, instead of a bare error line.
$databaseReady = false;
ob_start(function ($output) use (&$databaseReady) {
    if ($databaseReady) {
        return $output;
    }
    if (getenv('AGRIHUB_HOSTED')) {
        return databaseMessagePage('AgriHub cannot reach the database',
            '<ol>
                <li>In Vercel, open your project, then <strong>Settings</strong> and <strong>Environment Variables</strong>.</li>
                <li>Check that the database settings are there: <code>TIDB_HOST</code> and the others from TiDB Cloud, or <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_USER</code>, <code>DB_PASSWORD</code> and <code>DB_NAME</code>.</li>
                <li>After a change, open <strong>Deployments</strong> and choose <strong>Redeploy</strong>.</li>
            </ol>
            <p class="note">The exact error is in the project\'s Logs.</p>');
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

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_database'])) {
        $error = setUpDatabase();
        if ($error === '') {
            header('Location: ' . basename($_SERVER['SCRIPT_NAME']));
            exit;
        }
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo databaseMessagePage('Set up the database',
        ($error !== '' ? '<p><strong>That did not work.</strong> ' . htmlspecialchars($error) . '</p>' : '')
        . '<p>AgriHub needs tables that your database does not have yet. Click the button to add them, with the sample data.</p>
        <form method="POST"><button type="submit" name="setup_database" value="1">Set up the database</button></form>
        <p class="note">Your own records are kept. Only what is missing is added.
        You can also import <code>database/database.sql</code> yourself, for example in phpMyAdmin.</p>');
    exit;
}

// Runs database/database.sql in the connected database. Returns '' or an error message.
// Only called while tables are missing, and the file can safely run more than once.
function setUpDatabase()
{
    global $pdo;

    $sql = file_get_contents(__DIR__ . '/../database/database.sql');
    // Stay in the database config/db.php chose, whatever its name is.
    $sql = preg_replace('/^(CREATE DATABASE\b[^;]*|USE agrihub);/mi', '', $sql);

    try {
        $result = $pdo->query($sql);
        while ($result->nextRowset()) {
            // Reading every result also reports an error in any later statement.
        }
        $result->closeCursor();
        return databaseNeedsUpgrade() ? 'Some tables are still missing.' : '';
    } catch (PDOException $e) {
        return $e->getMessage();
    }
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
        button { font: inherit; font-weight: 600; border: 0; border-radius: 8px; padding: 12px 20px; background: #17834b; color: #fff; cursor: pointer; }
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

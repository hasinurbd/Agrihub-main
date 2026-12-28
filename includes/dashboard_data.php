<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/batch_data.php';
require_once __DIR__ . '/order_data.php';
require_once __DIR__ . '/cold_store_data.php';
require_once __DIR__ . '/price_data.php';

/*
| Everything the dashboard shows, in one place.
*/
function getDashboardStats()
{
    global $pdo;

    $count = function ($sql) use ($pdo) {
        return (int) $pdo->query($sql)->fetchColumn();
    };

    $stock = $pdo->query('SELECT COALESCE(SUM(available), 0) FROM inventory')->fetchColumn();

    // Things that need someone to act on them, shown as one list.
    $attention = [];

    $low = $count('SELECT COUNT(*) FROM inventory WHERE available <= threshold');
    if ($low > 0) {
        $attention[] = ['count' => $low, 'text' => 'stock item(s) at or below the low-stock level', 'link' => 'inventory.php', 'icon' => 'inventory'];
    }

    $newOrders = $count("SELECT COUNT(*) FROM product_orders WHERE status = 'New'");
    if ($newOrders > 0) {
        $attention[] = ['count' => $newOrders, 'text' => 'new product order(s) to confirm', 'link' => 'product_orders.php', 'icon' => 'cart'];
    }

    $pending = $count("SELECT COUNT(*) FROM harvest_batches WHERE qc_status = 'Pending'");
    if ($pending > 0) {
        $attention[] = ['count' => $pending, 'text' => 'harvest batch(es) waiting for quality check', 'link' => 'quality_checks.php', 'icon' => 'check'];
    }

    $coldAlerts = count(coldStoreAlerts());
    if ($coldAlerts > 0) {
        $attention[] = ['count' => $coldAlerts, 'text' => 'cold store(s) outside their safe temperature', 'link' => 'cold_stores.php', 'icon' => 'snow'];
    }

    $productLow = $count("SELECT COUNT(*) FROM products WHERE status IN ('low_stock', 'out_of_stock')");
    if ($productLow > 0) {
        $attention[] = ['count' => $productLow, 'text' => 'product(s) low or out of stock', 'link' => 'products.php', 'icon' => 'batch'];
    }

    $prices = [];
    foreach (getPriceTrendData() as $crop => $info) {
        $values = array_values($info['prices']);
        if (!$values) {
            continue;
        }
        $first = $values[0];
        $latest = end($values);
        $prices[] = [
            'crop'   => $crop,
            'unit'   => $info['unit'],
            'latest' => $latest,
            'change' => $first > 0 ? (($latest - $first) / $first) * 100 : 0,
        ];
    }

    return [
        'farmers_active' => $count("SELECT COUNT(*) FROM farmers WHERE status = 'active'"),
        'products_sale'  => $count("SELECT COUNT(*) FROM products WHERE status IN ('active', 'low_stock')"),
        'open_orders'    => $count("SELECT COUNT(*) FROM market_orders WHERE status NOT IN ('Delivered', 'Cancelled')"),
        'stock_available'=> (float) $stock,
        'attention'      => $attention,
        'recent_orders'  => array_slice(array_reverse(getAllMarketOrders()), 0, 5),
        'recent_batches' => array_slice(array_reverse(getAllBatches()), 0, 5),
        'prices'         => $prices,
    ];
}

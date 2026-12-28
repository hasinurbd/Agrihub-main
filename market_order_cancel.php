<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '' || !findMarketOrderById($id)) {
    redirect('market_orders.php');
}

if (cancelMarketOrder($id)) {
    redirect('market_orders.php?success=cancelled');
}

redirect('market_orders.php?error=' . urlencode('This order cannot be cancelled.'));

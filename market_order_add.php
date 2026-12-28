<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('market_orders.php');
}

list($data, $error) = validateMarketOrder($_POST);

if ($error !== '') {
    redirect('market_orders.php?error=' . urlencode($error));
}

list($newId, $error) = placeMarketOrder($data);

if ($error !== '') {
    redirect('market_orders.php?error=' . urlencode($error));
}

redirect('market_orders.php?success=added');

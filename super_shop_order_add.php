<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/super_shop_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('super_shop_orders.php');
}

list($data, $error) = validateSuperShopOrder($_POST);

if ($error !== '') {
    redirect('super_shop_orders.php?error=' . urlencode($error));
}

if (saveSuperShopOrder($data)) {
    redirect('super_shop_orders.php?success=added');
}

redirect('super_shop_orders.php?error=' . urlencode('Unable to create the order. Please try again.'));

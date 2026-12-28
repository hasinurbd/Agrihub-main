<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/super_shop_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('super_shop_orders.php');
}

if (cancelSuperShopOrder($id)) {
    redirect('super_shop_orders.php?success=cancelled');
}

redirect('super_shop_orders.php?error=' . urlencode('This order cannot be cancelled.'));

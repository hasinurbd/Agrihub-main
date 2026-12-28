<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/product_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '' || !findProductById($id)) {
    redirect('products.php');
}

if (deleteProduct($id)) {
    redirect('products.php?success=deleted');
}

redirect('products.php?error=' . urlencode('This product cannot be removed.'));

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/product_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

list($data, $error) = validateProduct($_POST);

if ($error !== '') {
    redirect('products.php?error=' . urlencode($error));
}

if (saveProduct($data)) {
    redirect('products.php?success=added');
}

redirect('products.php?error=' . urlencode('Unable to list the product. Please try again.'));

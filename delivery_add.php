<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/delivery_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('deliveries.php');
}

list($newId, $error) = createDelivery($_POST);

if ($error !== '') {
    redirect('deliveries.php?error=' . urlencode($error));
}

redirect('deliveries.php?success=added');

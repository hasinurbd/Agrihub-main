<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/cold_store_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cold_stores.php');
}

$storeId = trim($_POST['cold_store_id'] ?? '');
$back = 'cold_store_details.php?id=' . urlencode($storeId);

list($ok, $error) = addColdReading($storeId, trim($_POST['temperature_c'] ?? ''));

if (!$ok) {
    redirect($back . '&error=' . urlencode($error));
}

redirect($back . '&success=reading');

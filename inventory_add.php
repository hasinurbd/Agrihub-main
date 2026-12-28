<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/inventory_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('inventory.php');
}

$batchId = trim($_POST['batch_id'] ?? '');

list($newId, $error) = createInventoryFromBatch($batchId);

if ($error !== '') {
    redirect('inventory.php?batch=' . urlencode($batchId) . '&error=' . urlencode($error));
}

redirect('inventory.php?success=created');

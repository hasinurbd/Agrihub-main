<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/batch_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('harvest_batches.php');
}

list($data, $error) = validateBatch($_POST);

if ($error !== '') {
    redirect('harvest_batches.php?error=' . urlencode($error));
}

if (saveBatch($data)) {
    redirect('harvest_batches.php?success=added');
}

redirect('harvest_batches.php?error=' . urlencode('Unable to register the batch. Please try again.'));

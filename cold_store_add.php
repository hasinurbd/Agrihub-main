<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/cold_store_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cold_stores.php');
}

list($data, $error) = validateColdStore($_POST);

if ($error !== '') {
    redirect('cold_stores.php?error=' . urlencode($error));
}

if (saveColdStore($data)) {
    redirect('cold_stores.php?success=added');
}

redirect('cold_stores.php?error=' . urlencode('Unable to add the cold store. Please try again.'));

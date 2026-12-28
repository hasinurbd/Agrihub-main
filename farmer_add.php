<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/farmer_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('farmers.php');
}

list($data, $error) = validateFarmer($_POST, false);

if ($error !== '') {
    redirect('farmers.php?error=' . urlencode($error));
}

if (saveFarmer(null, $data)) {
    redirect('farmers.php?success=added');
}

redirect('farmers.php?error=' . urlencode('Unable to add the farmer. Email or NID may already be in use.'));

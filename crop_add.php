<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/crop_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('crops.php');
}

list($data, $error) = validateCrop($_POST);

if ($error !== '') {
    redirect('crops.php?error=' . urlencode($error));
}

if (saveCrop(null, $data)) {
    redirect('crops.php?success=added');
}

redirect('crops.php?error=' . urlencode('Unable to register the crop. Please try again.'));

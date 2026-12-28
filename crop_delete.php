<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/crop_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '' || !findCropById($id)) {
    redirect('crops.php');
}

if (deleteCrop($id)) {
    redirect('crops.php?success=deleted');
}

redirect('crops.php?error=' . urlencode(
    'This crop cannot be deleted because it is linked to harvest batches or orders.'
));

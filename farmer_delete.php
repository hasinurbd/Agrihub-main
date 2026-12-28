<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/farmer_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '' || !findFarmerById($id)) {
    redirect('farmers.php');
}

if (deleteFarmer($id)) {
    redirect('farmers.php?success=deleted');
}

redirect('farmers.php?error=' . urlencode(
    'This farmer cannot be deleted because they have crops or bookings.'
));

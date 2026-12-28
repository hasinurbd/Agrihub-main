<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/equipment_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('equipment_booking.php');
}

if (cancelEquipmentBooking($id)) {
    redirect('equipment_booking.php?success=cancelled');
}

redirect('equipment_booking.php?error=' . urlencode('This booking cannot be cancelled.'));

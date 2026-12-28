<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/equipment_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('equipment_booking.php');
}

list($data, $error) = validateEquipmentBooking($_POST);

if ($error !== '') {
    redirect('equipment_booking.php?error=' . urlencode($error));
}

if (saveEquipmentBooking($data)) {
    redirect('equipment_booking.php?success=added');
}

redirect('equipment_booking.php?error=' . urlencode('Unable to save the booking. Please try again.'));

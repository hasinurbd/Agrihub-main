<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/vehicle_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('vehicles.php');
}

list($data, $error) = validateVehicle($_POST);

if ($error !== '') {
    redirect('vehicles.php?error=' . urlencode($error));
}

if (saveVehicle(null, $data)) {
    redirect('vehicles.php?success=added');
}

redirect('vehicles.php?error=' . urlencode('Unable to add the vehicle. This registration number may already exist.'));

<?php

require_once __DIR__ . '/../config/db.php';

/*
|--------------------------------------------------------------------------
| Vehicle options and helpers
|--------------------------------------------------------------------------
*/

function vehicleStatuses()
{
    return ['Available', 'Active', 'In Transit', 'Maintenance'];
}

function vehicleStatusClass($status)
{
    if ($status === 'Available' || $status === 'Active') {
        return 'status-success';
    }

    if ($status === 'In Transit') {
        return 'status-info';
    }

    return 'status-warning';
}

/*
|--------------------------------------------------------------------------
| Reading vehicles (raw numbers, formatted by the pages)
|--------------------------------------------------------------------------
*/

function getAllVehicles()
{
    global $pdo;

    return $pdo->query(
        'SELECT id, registration, type, capacity, driver, phone, status
         FROM vehicles ORDER BY id ASC'
    )->fetchAll();
}

function findVehicleById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT id, registration, type, capacity, driver, phone, status
         FROM vehicles WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] or [null, $errorMessage].
*/

function validateVehicle(array $input)
{
    $data = [
        'registration' => strtoupper(trim($input['registration'] ?? '')),
        'type'         => trim($input['type'] ?? ''),
        'capacity'     => trim($input['capacity'] ?? ''),
        'driver'       => trim($input['driver'] ?? ''),
        'phone'        => trim($input['phone'] ?? ''),
        'status'       => trim($input['status'] ?? 'Available'),
    ];

    if ($data['registration'] === '' || $data['type'] === '' || $data['capacity'] === '') {
        return [null, 'Please complete all required fields.'];
    }

    if (!is_numeric($data['capacity']) || (float) $data['capacity'] <= 0) {
        return [null, 'Capacity must be a number greater than 0 (ton).'];
    }

    if (!in_array($data['status'], vehicleStatuses(), true)) {
        return [null, 'Please select a valid status.'];
    }

    // A vehicle without a driver is saved as "Unassigned".
    if ($data['driver'] === '') {
        $data['driver'] = 'Unassigned';
        $data['phone'] = '';
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Writing vehicles
|--------------------------------------------------------------------------
*/

function nextVehicleId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM vehicles'
    )->fetch();

    return 'VEH' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

// Returns true when saved. Duplicate registration numbers fail here.
function saveVehicle($id, array $data)
{
    global $pdo;

    $phone = $data['phone'] !== '' ? $data['phone'] : null;

    try {
        if ($id === null) {
            $pdo->prepare(
                'INSERT INTO vehicles (id, registration, type, capacity, driver, phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                nextVehicleId(), $data['registration'], $data['type'], (float) $data['capacity'],
                $data['driver'], $phone, $data['status'],
            ]);
        } else {
            $pdo->prepare(
                'UPDATE vehicles
                 SET registration = ?, type = ?, capacity = ?, driver = ?, phone = ?, status = ?
                 WHERE id = ?'
            )->execute([
                $data['registration'], $data['type'], (float) $data['capacity'],
                $data['driver'], $phone, $data['status'], $id,
            ]);
        }

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

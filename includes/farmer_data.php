<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/district_data.php';

/*
|--------------------------------------------------------------------------
| Farmer options
|--------------------------------------------------------------------------
*/

function farmerStatuses()
{
    return ['Active', 'Inactive'];
}

/*
|--------------------------------------------------------------------------
| Reading farmers
|--------------------------------------------------------------------------
| Lists show land as "12.5 acres" and status as "Active".
*/

function formatFarmer(array $farmer)
{
    $farmer['land'] = number_format((float) $farmer['land'], 1, '.', '') . ' acres';
    $farmer['status'] = ucfirst(strtolower($farmer['status']));

    return $farmer;
}

function getAllFarmers()
{
    global $pdo;

    $rows = $pdo->query(
        'SELECT id, name, phone, email, location, land, nid, joined, status
         FROM farmers
         ORDER BY id ASC'
    )->fetchAll();

    return array_map('formatFarmer', $rows);
}

function findFarmerById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT id, name, phone, email, location, land, nid, joined, status
         FROM farmers
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);

    $farmer = $stmt->fetch();

    return $farmer ? formatFarmer($farmer) : null;
}

// Values for the edit form, taken from a farmer row.
function farmerToFormValues(array $farmer)
{
    return [
        'name'     => $farmer['name'],
        'phone'    => $farmer['phone'],
        'email'    => $farmer['email'] ?? '',
        'location' => $farmer['location'],
        'land'     => (float) $farmer['land'], // "12.5 acres" -> 12.5
        'nid'      => $farmer['nid'] ?? '',
        'status'   => $farmer['status'],
    ];
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] when valid, or [null, $errorMessage] when not.
| $isEdit = true also reads the status field.
*/

function validateFarmer(array $input, $isEdit)
{
    $data = [
        'name'     => trim($input['name'] ?? ''),
        'phone'    => trim($input['phone'] ?? ''),
        'email'    => trim($input['email'] ?? ''),
        'location' => trim($input['location'] ?? ''),
        'land'     => trim($input['land'] ?? ''),
        'nid'      => trim($input['nid'] ?? ''),
        'status'   => $isEdit ? trim($input['status'] ?? '') : 'Active',
    ];

    if ($data['name'] === '' || $data['phone'] === '' || $data['location'] === '' || $data['land'] === '') {
        return [null, 'Please complete all required fields.'];
    }

    if (findDistrictId($data['location']) === null) {
        return [null, 'Include the district in the location, for example "Sadar, Bogura".'];
    }

    if (!is_numeric($data['land']) || (float) $data['land'] < 0) {
        return [null, 'Land must be a number, 0 or more.'];
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        return [null, 'Please enter a valid email address.'];
    }

    if ($isEdit && !in_array($data['status'], farmerStatuses(), true)) {
        return [null, 'Please select a valid status.'];
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Writing farmers
|--------------------------------------------------------------------------
*/

// Next free ID such as F007.
function nextFarmerId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 2) AS UNSIGNED)) AS max_number FROM farmers'
    )->fetch();

    return 'F' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

// Pass null to create, or an ID to update. Returns true when saved.
function saveFarmer($id, array $data)
{
    global $pdo;

    $email = $data['email'] !== '' ? $data['email'] : null;
    $nid = $data['nid'] !== '' ? $data['nid'] : null;

    try {
        if ($id === null) {
            $id = nextFarmerId();

            $pdo->prepare(
                'INSERT INTO farmers (id, name, phone, location, district_id, land, email, nid, status, joined)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())'
            )->execute([
                $id, $data['name'], $data['phone'], $data['location'], findDistrictId($data['location']),
                (float) $data['land'], $email, $nid, strtolower($data['status']),
            ]);
        } else {
            $pdo->prepare(
                'UPDATE farmers
                 SET name = ?, phone = ?, email = ?, location = ?, district_id = ?, land = ?, nid = ?, status = ?
                 WHERE id = ?'
            )->execute([
                $data['name'], $data['phone'], $email, $data['location'], findDistrictId($data['location']),
                (float) $data['land'], $nid, strtolower($data['status']), $id,
            ]);
        }

        return true;
    } catch (PDOException $e) {
        // Usually a duplicate email or NID.
        return false;
    }
}

function deleteFarmer($id)
{
    global $pdo;

    try {
        $pdo->prepare('DELETE FROM farmers WHERE id = ?')->execute([$id]);
        return true;
    } catch (PDOException $e) {
        // The farmer still has crops or bookings, so the database blocks it.
        return false;
    }
}

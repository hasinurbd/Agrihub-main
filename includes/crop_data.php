<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/farmer_data.php';

/*
|--------------------------------------------------------------------------
| Crop options
|--------------------------------------------------------------------------
*/

// value saved in the database => label shown to the user
function cropTypes()
{
    return [
        'Grain'      => 'Grain / Cereal',
        'Vegetable'  => 'Vegetable',
        'Fruit'      => 'Fruit',
        'Legume'     => 'Pulse / Legume',
        'Oilseed'    => 'Oilseed',
        'Fiber'      => 'Fiber',
        'Spice'      => 'Spice',
        'Tuber'      => 'Tuber / Root Crop',
        'Cash Crop'  => 'Cash Crop',
        'Fodder'     => 'Fodder / Feed Crop',
        'Plantation' => 'Plantation Crop',
        'Other'      => 'Other',
    ];
}

function cropStatuses()
{
    return ['Growing', 'Pending', 'Harvested'];
}

/*
|--------------------------------------------------------------------------
| Reading crops
|--------------------------------------------------------------------------
*/

// One SQL query is used for both the list and the single-crop lookup.
function cropSelectSql()
{
    return "
        SELECT
            c.id,
            c.name,
            c.category AS type,
            c.farmer_id,
            f.name AS farmer,
            c.land,
            c.planting_date,
            c.harvest_date,
            c.status
        FROM crops c
        INNER JOIN farmers f ON f.id = c.farmer_id
    ";
}

// Adds the readable "area" text, e.g. "5.0 acres".
function addCropArea(array $crop)
{
    $crop['area'] = number_format((float) $crop['land'], 1, '.', '') . ' acres';
    return $crop;
}

function getAllCrops()
{
    global $pdo;

    $rows = $pdo->query(cropSelectSql() . ' ORDER BY c.id ASC')->fetchAll();

    return array_map('addCropArea', $rows);
}

function findCropById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(cropSelectSql() . ' WHERE c.id = ? LIMIT 1');
    $stmt->execute([$id]);

    $crop = $stmt->fetch();

    return $crop ? addCropArea($crop) : null;
}

// Values for the edit form, taken from a crop row.
function cropToFormValues(array $crop)
{
    return [
        'name'          => $crop['name'],
        'type'          => $crop['type'],
        'farmer_id'     => $crop['farmer_id'],
        'area'          => $crop['land'],
        'status'        => $crop['status'],
        'planting_date' => $crop['planting_date'],
        'harvest_date'  => $crop['harvest_date'],
    ];
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] when valid, or [null, $errorMessage] when not.
*/

function validateCrop(array $input)
{
    $data = [
        'name'          => trim($input['name'] ?? ''),
        'type'          => trim($input['type'] ?? ''),
        'farmer_id'     => trim($input['farmer_id'] ?? ''),
        'area'          => trim($input['area'] ?? ''),
        'status'        => trim($input['status'] ?? ''),
        'planting_date' => trim($input['planting_date'] ?? ''),
        'harvest_date'  => trim($input['harvest_date'] ?? ''),
    ];

    if (in_array('', [
        $data['name'], $data['type'], $data['farmer_id'],
        $data['area'], $data['status'],
        $data['planting_date'], $data['harvest_date'],
    ], true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (!is_numeric($data['area']) || (float) $data['area'] <= 0) {
        return [null, 'Area must be a number greater than 0.'];
    }

    if (!array_key_exists($data['type'], cropTypes())) {
        return [null, 'Please select a valid crop type.'];
    }

    if (!in_array($data['status'], cropStatuses(), true)) {
        return [null, 'Please select a valid crop status.'];
    }

    if (!findFarmerById($data['farmer_id'])) {
        return [null, 'Please select a registered farmer.'];
    }

    foreach (['planting_date', 'harvest_date'] as $field) {
        if (!isIsoDate($data[$field])) {
            return [null, 'Please enter valid dates.'];
        }
    }

    if ($data['harvest_date'] < $data['planting_date']) {
        return [null, 'Harvest date cannot be earlier than planting date.'];
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Writing crops
|--------------------------------------------------------------------------
*/

// Next free ID such as C011. Pass null to create, or an ID to update.
function nextCropId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 2) AS UNSIGNED)) AS max_number FROM crops'
    )->fetch();

    return 'C' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

// Returns true when saved, false when the database refuses it.
function saveCrop($id, array $data)
{
    global $pdo;

    $values = [
        $data['name'],
        $data['type'],
        $data['farmer_id'],
        (float) $data['area'],
        $data['planting_date'],
        $data['harvest_date'],
        $data['status'],
    ];

    try {
        if ($id === null) {
            $id = nextCropId();
            array_unshift($values, $id);

            $pdo->prepare(
                'INSERT INTO crops
                    (id, name, category, farmer_id, land, planting_date, harvest_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute($values);
        } else {
            $values[] = $id;

            $pdo->prepare(
                'UPDATE crops
                 SET name = ?, category = ?, farmer_id = ?, land = ?,
                     planting_date = ?, harvest_date = ?, status = ?
                 WHERE id = ?'
            )->execute($values);
        }

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function deleteCrop($id)
{
    global $pdo;

    try {
        $pdo->prepare('DELETE FROM crops WHERE id = ?')->execute([$id]);
        return true;
    } catch (PDOException $e) {
        // The crop is still used by batches or orders, so the database blocks it.
        return false;
    }
}

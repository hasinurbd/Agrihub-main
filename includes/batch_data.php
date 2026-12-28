<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/crop_data.php';

/*
|--------------------------------------------------------------------------
| Harvest batch helpers
|--------------------------------------------------------------------------
*/

// "7.20" -> "7.2 ton"
function formatTons($value)
{
    $text = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    return $text . ' ton';
}

function batchQcClass($status)
{
    if ($status === 'Approved') {
        return 'status-success';
    }

    if ($status === 'Rejected') {
        return 'status-danger';
    }

    return 'status-warning';
}

function batchInventoryClass($status)
{
    if ($status === 'In Inventory') {
        return 'status-success';
    }

    if ($status === 'Rejected') {
        return 'status-danger';
    }

    if ($status === 'Sold') {
        return 'status-info';
    }

    return 'status-warning';
}

/*
|--------------------------------------------------------------------------
| Reading batches
|--------------------------------------------------------------------------
*/

function batchSelectSql()
{
    return "
        SELECT
            hb.id,
            hb.crop_id,
            c.name AS crop,
            c.farmer_id,
            f.name AS farmer,
            c.planting_date,
            hb.harvest_date,
            hb.quantity,
            hb.qc_status,
            hb.location,
            hb.inventory_status
        FROM harvest_batches hb
        INNER JOIN crops c ON c.id = hb.crop_id
        INNER JOIN farmers f ON f.id = c.farmer_id
    ";
}

function addBatchQuantity(array $batch)
{
    $batch['quantity'] = formatTons($batch['quantity']);
    return $batch;
}

function getAllBatches()
{
    global $pdo;

    $rows = $pdo->query(batchSelectSql() . ' ORDER BY hb.id ASC')->fetchAll();

    return array_map('addBatchQuantity', $rows);
}

function findBatchById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(batchSelectSql() . ' WHERE hb.id = ? LIMIT 1');
    $stmt->execute([$id]);

    $batch = $stmt->fetch();

    return $batch ? addBatchQuantity($batch) : null;
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] or [null, $errorMessage].
*/

function validateBatch(array $input)
{
    $data = [
        'crop_id'      => trim($input['crop_id'] ?? ''),
        'harvest_date' => trim($input['harvest_date'] ?? ''),
        'quantity'     => trim($input['quantity'] ?? ''),
        'location'     => trim($input['location'] ?? ''),
    ];

    if (in_array('', $data, true)) {
        return [null, 'Please complete all required fields.'];
    }

    $crop = findCropById($data['crop_id']);

    if (!$crop) {
        return [null, 'Please select a valid crop.'];
    }

    if (!is_numeric($data['quantity']) || (float) $data['quantity'] <= 0) {
        return [null, 'Quantity must be a number greater than 0.'];
    }

    if (!isIsoDate($data['harvest_date'])) {
        return [null, 'Please enter a valid harvest date.'];
    }

    if ($data['harvest_date'] < $crop['planting_date']) {
        return [null, 'Harvest date cannot be earlier than the crop planting date.'];
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Writing batches
|--------------------------------------------------------------------------
*/

function nextBatchId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) AS max_number FROM harvest_batches'
    )->fetch();

    return 'HB' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

// New batches start as "Pending" QC and "Awaiting QC" in inventory.
function saveBatch(array $data)
{
    global $pdo;

    try {
        $pdo->prepare(
            'INSERT INTO harvest_batches
                (id, crop_id, harvest_date, quantity, location, qc_status, inventory_status)
             VALUES (?, ?, ?, ?, ?, "Pending", "Awaiting QC")'
        )->execute([
            nextBatchId(),
            $data['crop_id'],
            $data['harvest_date'],
            (float) $data['quantity'],
            $data['location'],
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

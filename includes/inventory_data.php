<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/batch_data.php';
require_once __DIR__ . '/cold_store_data.php';

/*
|--------------------------------------------------------------------------
| Inventory helpers
|--------------------------------------------------------------------------
*/

function inventoryStatusClass($status)
{
    if ($status === 'Available') {
        return 'status-success';
    }

    if ($status === 'Partially Reserved') {
        return 'status-info';
    }

    if ($status === 'Out of Stock') {
        return 'status-danger';
    }

    return 'status-warning';
}

// Works out the stock status from the numbers.
function inventoryStatusFor($available, $reserved)
{
    if ($available <= 0) {
        return 'Out of Stock';
    }

    if ($reserved > 0) {
        return 'Partially Reserved';
    }

    return 'Available';
}

/*
|--------------------------------------------------------------------------
| Reading inventory (raw numbers, formatted by the pages)
|--------------------------------------------------------------------------
*/

function inventorySelectSql()
{
    return "
        SELECT
            i.id,
            i.batch_id,
            c.name AS crop,
            c.id AS crop_id,
            i.total,
            i.available,
            i.reserved,
            i.location,
            i.cold_store_id,
            i.status,
            i.threshold
        FROM inventory i
        INNER JOIN harvest_batches hb ON hb.id = i.batch_id
        INNER JOIN crops c ON c.id = hb.crop_id
    ";
}

function getAllInventory()
{
    global $pdo;

    return $pdo->query(inventorySelectSql() . ' ORDER BY i.id ASC')->fetchAll();
}

function findInventoryById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(inventorySelectSql() . ' WHERE i.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function findInventoryByBatch($batchId)
{
    global $pdo;

    $stmt = $pdo->prepare(inventorySelectSql() . ' WHERE i.batch_id = ? LIMIT 1');
    $stmt->execute([$batchId]);

    return $stmt->fetch() ?: null;
}

/*
|--------------------------------------------------------------------------
| Creating inventory from an approved batch
|--------------------------------------------------------------------------
| Returns [$newInventoryId, ''] or [null, $errorMessage].
*/

function createInventoryFromBatch($batchId)
{
    global $pdo;

    $batch = findBatchById($batchId);

    if (!$batch) {
        return [null, 'Batch not found.'];
    }

    if ($batch['qc_status'] !== 'Approved') {
        return [null, 'Only approved batches can be added to inventory.'];
    }

    if (findInventoryByBatch($batchId)) {
        return [null, 'This batch is already in inventory.'];
    }

    try {
        $pdo->beginTransaction();

        // Use the raw quantity from the batch table, not the "x ton" text.
        $quantity = (float) $pdo->query(
            "SELECT quantity FROM harvest_batches WHERE id = " . $pdo->quote($batchId)
        )->fetchColumn();

        if ($quantity <= 0) {
            throw new Exception('Invalid harvest batch quantity.');
        }

        $row = $pdo->query(
            'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM inventory'
        )->fetch();

        $newId = 'INV' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);

        $pdo->prepare(
            "INSERT INTO inventory
                (id, batch_id, total, available, reserved, location, status, threshold)
             VALUES (?, ?, ?, ?, 0, ?, 'Available', 2.00)"
        )->execute([$newId, $batchId, $quantity, $quantity, $batch['location']]);

        $pdo->commit();
        return [$newId, ''];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [null, 'Unable to add the batch to inventory. Please try again.'];
    }
}

/*
|--------------------------------------------------------------------------
| Manual stock update (admin edits the numbers)
|--------------------------------------------------------------------------
*/

function validateInventoryUpdate(array $input, array $item)
{
    $data = [
        'available'     => trim($input['available'] ?? ''),
        'reserved'      => trim($input['reserved'] ?? ''),
        'location'      => trim($input['location'] ?? ''),
        'threshold'     => trim($input['threshold'] ?? ''),
        'cold_store_id' => trim($input['cold_store_id'] ?? ''),
    ];

    if (in_array('', [$data['available'], $data['reserved'], $data['location'], $data['threshold']], true)) {
        return [null, 'Please complete all required fields.'];
    }

    if ($data['cold_store_id'] !== '' && !findColdStoreById($data['cold_store_id'])) {
        return [null, 'Please select a valid cold store.'];
    }

    if (!is_numeric($data['available']) || !is_numeric($data['reserved']) || !is_numeric($data['threshold'])) {
        return [null, 'Stock values must be valid numbers.'];
    }

    if ((float) $data['available'] < 0 || (float) $data['reserved'] < 0 || (float) $data['threshold'] < 0) {
        return [null, 'Stock values cannot be negative.'];
    }

    if ((float) $data['available'] + (float) $data['reserved'] > (float) $item['total']) {
        return [null, 'Available + reserved stock cannot exceed total stock.'];
    }

    return [$data, ''];
}

function saveInventoryUpdate($id, array $data)
{
    global $pdo;

    $available = (float) $data['available'];
    $reserved = (float) $data['reserved'];

    try {
        $pdo->prepare(
            'UPDATE inventory
             SET available = ?, reserved = ?, location = ?, threshold = ?, status = ?, cold_store_id = ?
             WHERE id = ?'
        )->execute([
            $available, $reserved, $data['location'], (float) $data['threshold'],
            inventoryStatusFor($available, $reserved),
            $data['cold_store_id'] !== '' ? $data['cold_store_id'] : null, $id,
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/district_data.php';

/*
|--------------------------------------------------------------------------
| Cold storage: stores with a temperature range and capacity.
|--------------------------------------------------------------------------
| A reading is "in range" when it is between the store's minimum and
| maximum temperature. Capacity use is the stock kept in the store.
*/

const COLD_NEAR_FULL_PERCENT = 85;

function coldStoreStatuses()
{
    return ['operational', 'maintenance'];
}

function coldSelectSql()
{
    return "
        SELECT
            cs.id,
            cs.name,
            cs.location,
            cs.district_id,
            cs.capacity_ton,
            cs.min_temp_c,
            cs.max_temp_c,
            cs.manager,
            cs.status,
            COALESCE((SELECT SUM(i.total) FROM inventory i WHERE i.cold_store_id = cs.id), 0) AS stored_ton,
            (SELECT r.temperature_c FROM cold_readings r WHERE r.cold_store_id = cs.id
                ORDER BY r.recorded_at DESC, r.id DESC LIMIT 1) AS latest_c,
            (SELECT r.recorded_at FROM cold_readings r WHERE r.cold_store_id = cs.id
                ORDER BY r.recorded_at DESC, r.id DESC LIMIT 1) AS latest_at
        FROM cold_stores cs
    ";
}

// Adds the derived values the pages show.
function addColdDerived(array $store)
{
    $capacity = (float) $store['capacity_ton'];
    $store['used_percent'] = $capacity > 0 ? min(100, round(((float) $store['stored_ton'] / $capacity) * 100)) : 0;
    $store['near_full'] = $store['used_percent'] >= COLD_NEAR_FULL_PERCENT;

    if ($store['latest_c'] === null) {
        $store['temp_ok'] = null;
    } else {
        $t = (float) $store['latest_c'];
        $store['temp_ok'] = $t >= (float) $store['min_temp_c'] && $t <= (float) $store['max_temp_c'];
    }

    return $store;
}

function getAllColdStores()
{
    global $pdo;

    $rows = $pdo->query(coldSelectSql() . ' ORDER BY cs.id ASC')->fetchAll();

    return array_map('addColdDerived', $rows);
}

function findColdStoreById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(coldSelectSql() . ' WHERE cs.id = ? LIMIT 1');
    $stmt->execute([$id]);

    $row = $stmt->fetch();

    return $row ? addColdDerived($row) : null;
}

// Stores whose latest reading is outside their range.
function coldStoreAlerts()
{
    return array_values(array_filter(getAllColdStores(), function ($s) {
        return $s['temp_ok'] === false;
    }));
}

function coldStatusClass($status)
{
    return $status === 'operational' ? 'status-success' : 'status-warning';
}

// Readings for one store, newest first.
function coldReadingHistory($storeId, $limit = 20)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT id, recorded_at, temperature_c FROM cold_readings
         WHERE cold_store_id = ? ORDER BY recorded_at DESC, id DESC LIMIT ' . (int) $limit
    );
    $stmt->execute([$storeId]);

    return $stmt->fetchAll();
}

// Stock kept in one store (for the details page).
function coldStoreStock($storeId)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT i.id, i.batch_id, c.name AS crop, i.total
         FROM inventory i
         INNER JOIN harvest_batches hb ON hb.id = i.batch_id
         INNER JOIN crops c ON c.id = hb.crop_id
         WHERE i.cold_store_id = ? ORDER BY i.id'
    );
    $stmt->execute([$storeId]);

    return $stmt->fetchAll();
}

/*
|--------------------------------------------------------------------------
| Validation and writing
|--------------------------------------------------------------------------
*/

function validateColdStore(array $input)
{
    $data = [
        'name'         => trim($input['name'] ?? ''),
        'location'     => trim($input['location'] ?? ''),
        'capacity_ton' => trim($input['capacity_ton'] ?? ''),
        'min_temp_c'   => trim($input['min_temp_c'] ?? ''),
        'max_temp_c'   => trim($input['max_temp_c'] ?? ''),
        'manager'      => trim($input['manager'] ?? ''),
    ];

    if ($data['name'] === '' || $data['location'] === '' || $data['capacity_ton'] === ''
        || $data['min_temp_c'] === '' || $data['max_temp_c'] === '') {
        return [null, 'Please complete all required fields.'];
    }

    if (findDistrictId($data['location']) === null) {
        return [null, 'Include the district in the location, for example "Tejgaon, Dhaka".'];
    }

    if (!is_numeric($data['capacity_ton']) || (float) $data['capacity_ton'] <= 0) {
        return [null, 'Capacity must be a number greater than 0 (ton).'];
    }

    if (!is_numeric($data['min_temp_c']) || !is_numeric($data['max_temp_c'])) {
        return [null, 'Temperatures must be numbers.'];
    }

    if ((float) $data['min_temp_c'] >= (float) $data['max_temp_c']) {
        return [null, 'Minimum temperature must be lower than the maximum.'];
    }

    if ((float) $data['min_temp_c'] < -40 || (float) $data['max_temp_c'] > 30) {
        return [null, 'Temperatures must be between -40 °C and 30 °C.'];
    }

    return [$data, ''];
}

function nextColdStoreId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) AS max_number FROM cold_stores'
    )->fetch();

    return 'CS' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

function saveColdStore(array $data)
{
    global $pdo;

    try {
        $pdo->prepare(
            'INSERT INTO cold_stores (id, name, location, district_id, capacity_ton, min_temp_c, max_temp_c, manager, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            nextColdStoreId(), $data['name'], $data['location'], findDistrictId($data['location']), (float) $data['capacity_ton'],
            (float) $data['min_temp_c'], (float) $data['max_temp_c'],
            $data['manager'] !== '' ? $data['manager'] : null, 'operational',
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Returns [true, ''] or [false, $errorMessage].
function addColdReading($storeId, $temperature)
{
    global $pdo;

    if (!findColdStoreById($storeId)) {
        return [false, 'Please select a valid cold store.'];
    }

    if (!is_numeric($temperature) || (float) $temperature < -40 || (float) $temperature > 30) {
        return [false, 'Temperature must be a number between -40 °C and 30 °C.'];
    }

    try {
        $pdo->prepare('INSERT INTO cold_readings (cold_store_id, temperature_c) VALUES (?, ?)')
            ->execute([$storeId, round((float) $temperature, 1)]);
        return [true, ''];
    } catch (PDOException $e) {
        return [false, 'Unable to save the reading. Please try again.'];
    }
}

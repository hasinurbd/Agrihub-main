<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/farmer_data.php';

function equipmentList()
{
    return [
        'Combine Harvester',
        'Tractor (MF 240)',
        'Drip Irrigation Set',
        'Sprayer Machine',
        'Power Tiller',
        'Seed Drill Machine',
    ];
}

function equipmentPurposes()
{
    return ['Harvesting', 'Tillage', 'Irrigation', 'Pest Control', 'Planting', 'Land Preparation'];
}

function equipmentStatusClass($status)
{
    if ($status === 'Active') {
        return 'status-success';
    }

    if ($status === 'Returned') {
        return 'status-info';
    }

    if ($status === 'Cancelled') {
        return 'status-danger';
    }

    return 'status-warning';
}

function equipmentSelectSql()
{
    return "
        SELECT
            eb.id,
            eb.equipment,
            eb.purpose,
            eb.farmer_id,
            f.name AS farmer,
            eb.start_date,
            eb.end_date,
            eb.status
        FROM equipment_bookings eb
        INNER JOIN farmers f ON f.id = eb.farmer_id
    ";
}

function getAllEquipmentBookings()
{
    global $pdo;

    return $pdo->query(equipmentSelectSql() . ' ORDER BY eb.id ASC')->fetchAll();
}

function findEquipmentBookingById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(equipmentSelectSql() . ' WHERE eb.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function validateEquipmentBooking(array $input)
{
    $data = [
        'equipment'  => trim($input['equipment'] ?? ''),
        'purpose'    => trim($input['purpose'] ?? ''),
        'farmer_id'  => trim($input['farmer_id'] ?? ''),
        'start_date' => trim($input['start_date'] ?? ''),
        'end_date'   => trim($input['end_date'] ?? ''),
    ];

    if (in_array('', $data, true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (!in_array($data['equipment'], equipmentList(), true) || !in_array($data['purpose'], equipmentPurposes(), true)) {
        return [null, 'Please select a valid equipment and purpose.'];
    }

    $farmer = findFarmerById($data['farmer_id']);

    if (!$farmer) {
        return [null, 'Please select a valid farmer.'];
    }

    if ($farmer['status'] !== 'Active') {
        return [null, 'Inactive farmers cannot book equipment.'];
    }

    if (!isIsoDate($data['start_date']) || !isIsoDate($data['end_date'])) {
        return [null, 'Please enter valid dates.'];
    }

    if ($data['end_date'] < $data['start_date']) {
        return [null, 'End date cannot be earlier than the start date.'];
    }

    return [$data, ''];
}

function nextEquipmentId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) AS max_number FROM equipment_bookings'
    )->fetch();

    return 'EB' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

function saveEquipmentBooking(array $data)
{
    global $pdo;

    try {
        $pdo->prepare(
            "INSERT INTO equipment_bookings
                (id, equipment, purpose, farmer_id, start_date, end_date, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Active')"
        )->execute([
            nextEquipmentId(), $data['equipment'], $data['purpose'],
            $data['farmer_id'], $data['start_date'], $data['end_date'],
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Active <-> Returned. Cancelled bookings cannot be changed.
function updateEquipmentStatus($id, $status)
{
    global $pdo;

    $booking = findEquipmentBookingById($id);

    if (!$booking) {
        return [false, 'Booking not found.'];
    }

    if ($booking['status'] === 'Cancelled') {
        return [false, 'A cancelled booking cannot be changed.'];
    }

    if (!in_array($status, ['Active', 'Returned'], true)) {
        return [false, 'Please select a valid status.'];
    }

    $pdo->prepare('UPDATE equipment_bookings SET status = ? WHERE id = ?')->execute([$status, $id]);

    return [true, ''];
}

function cancelEquipmentBooking($id)
{
    global $pdo;

    $booking = findEquipmentBookingById($id);

    if (!$booking || in_array($booking['status'], ['Returned', 'Cancelled'], true)) {
        return false;
    }

    $pdo->prepare("UPDATE equipment_bookings SET status = 'Cancelled' WHERE id = ?")->execute([$id]);

    return true;
}

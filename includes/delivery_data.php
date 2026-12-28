<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/inventory_data.php';
require_once __DIR__ . '/order_data.php';
require_once __DIR__ . '/vehicle_data.php';

function deliveryStatusClass($status)
{
    if ($status === 'Delivered') {
        return 'status-success';
    }

    if ($status === 'Cancelled') {
        return 'status-danger';
    }

    if ($status === 'In Transit') {
        return 'status-info';
    }

    return 'status-warning';
}

/*
|--------------------------------------------------------------------------
| Reading deliveries
|--------------------------------------------------------------------------
*/

function deliverySelectSql()
{
    return "
        SELECT
            d.id,
            d.order_id,
            mo.buyer,
            mo.quantity,
            mo.inventory_id,
            mo.status AS order_status,
            d.vehicle_id,
            v.registration AS vehicle,
            v.capacity,
            v.driver,
            d.delivery_date,
            d.status
        FROM deliveries d
        INNER JOIN market_orders mo ON mo.id = d.order_id
        INNER JOIN vehicles v ON v.id = d.vehicle_id
    ";
}

function getAllDeliveries()
{
    global $pdo;

    return $pdo->query(deliverySelectSql() . ' ORDER BY d.id ASC')->fetchAll();
}

function findDeliveryById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(deliverySelectSql() . ' WHERE d.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function findDeliveryByOrder($orderId)
{
    global $pdo;

    $stmt = $pdo->prepare(deliverySelectSql() . ' WHERE d.order_id = ? LIMIT 1');
    $stmt->execute([$orderId]);

    return $stmt->fetch() ?: null;
}

function nextDeliveryId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM deliveries'
    )->fetch();

    return 'DEL' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

/*
|--------------------------------------------------------------------------
| Creating a delivery
|--------------------------------------------------------------------------
| Starts the trip: order -> In Transit, vehicle -> In Transit.
| Returns [$newDeliveryId, ''] or [null, $errorMessage].
*/

function createDelivery(array $input)
{
    global $pdo;

    $orderId = trim($input['order_id'] ?? '');
    $driver = trim($input['driver'] ?? '');
    $vehicleId = trim($input['vehicle_id'] ?? '');
    $date = trim($input['delivery_date'] ?? '');

    if (in_array('', [$orderId, $driver, $vehicleId, $date], true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (!isIsoDate($date)) {
        return [null, 'Please enter a valid delivery date.'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT quantity, order_date, status FROM market_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            $pdo->rollBack();
            return [null, 'Please select a valid order.'];
        }

        if (in_array($order['status'], ['Delivered', 'Cancelled'], true)) {
            $pdo->rollBack();
            return [null, 'This order is already ' . strtolower($order['status']) . '.'];
        }

        if ($date < $order['order_date']) {
            $pdo->rollBack();
            return [null, 'Delivery date cannot be earlier than the order date.'];
        }

        $stmt = $pdo->prepare('SELECT id FROM deliveries WHERE order_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$orderId]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            return [null, 'A delivery already exists for this order.'];
        }

        $stmt = $pdo->prepare('SELECT capacity, status FROM vehicles WHERE id = ? FOR UPDATE');
        $stmt->execute([$vehicleId]);
        $vehicle = $stmt->fetch();

        if (!$vehicle) {
            $pdo->rollBack();
            return [null, 'Please select a valid vehicle.'];
        }

        if (in_array($vehicle['status'], ['In Transit', 'Maintenance'], true)) {
            $pdo->rollBack();
            return [null, 'This vehicle is ' . strtolower($vehicle['status']) . ' and cannot be used.'];
        }

        if ((float) $order['quantity'] > (float) $vehicle['capacity']) {
            $pdo->rollBack();
            return [null, 'The order is bigger than this vehicle\'s capacity.'];
        }

        $newId = nextDeliveryId();

        $pdo->prepare(
            "INSERT INTO deliveries (id, order_id, vehicle_id, delivery_date, status)
             VALUES (?, ?, ?, ?, 'In Transit')"
        )->execute([$newId, $orderId, $vehicleId, $date]);

        $pdo->prepare("UPDATE market_orders SET status = 'In Transit', delivery_date = ? WHERE id = ?")
            ->execute([$date, $orderId]);

        $pdo->prepare("UPDATE vehicles SET driver = ?, status = 'In Transit' WHERE id = ?")
            ->execute([$driver, $vehicleId]);

        $pdo->commit();
        return [$newId, ''];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [null, 'Unable to create the delivery. Please try again.'];
    }
}

/*
|--------------------------------------------------------------------------
| Updating a delivery
|--------------------------------------------------------------------------
| In Transit: updates the driver and date.
| Delivered: stock leaves the warehouse (total and reserved go down),
|            order -> Delivered, vehicle -> Available.
| Returns [true, ''] or [false, $errorMessage].
*/

function updateDelivery($id, $status, $driver, $date)
{
    global $pdo;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT order_id, vehicle_id, status FROM deliveries WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $delivery = $stmt->fetch();

        if (!$delivery) {
            $pdo->rollBack();
            return [false, 'Delivery not found.'];
        }

        if ($delivery['status'] === 'Delivered') {
            $pdo->rollBack();
            return [false, 'This delivery is already completed.'];
        }

        $stmt = $pdo->prepare('SELECT inventory_id, quantity, order_date FROM market_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$delivery['order_id']]);
        $order = $stmt->fetch();

        if ($date < $order['order_date']) {
            $pdo->rollBack();
            return [false, 'Delivery date cannot be earlier than the order date.'];
        }

        $pdo->prepare('UPDATE deliveries SET delivery_date = ?, status = ? WHERE id = ?')
            ->execute([$date, $status, $id]);

        $pdo->prepare('UPDATE market_orders SET delivery_date = ?, status = ? WHERE id = ?')
            ->execute([$date, $status, $delivery['order_id']]);

        if ($status === 'In Transit') {
            $pdo->prepare("UPDATE vehicles SET driver = ?, status = 'In Transit' WHERE id = ?")
                ->execute([$driver, $delivery['vehicle_id']]);

            $pdo->commit();
            return [true, ''];
        }

        // Status is Delivered: take the goods out of stock.
        $stmt = $pdo->prepare('SELECT total, available, reserved FROM inventory WHERE id = ? FOR UPDATE');
        $stmt->execute([$order['inventory_id']]);
        $stock = $stmt->fetch();

        $quantity = (float) $order['quantity'];

        if ((float) $stock['reserved'] + 0.00001 < $quantity) {
            $pdo->rollBack();
            return [false, 'Reserved stock is lower than the order quantity.'];
        }

        $reserved = (float) $stock['reserved'] - $quantity;
        $total = (float) $stock['total'] - $quantity;

        $pdo->prepare('UPDATE inventory SET total = ?, reserved = ?, status = ? WHERE id = ?')
            ->execute([$total, $reserved, inventoryStatusFor((float) $stock['available'], $reserved), $order['inventory_id']]);

        $pdo->prepare("UPDATE vehicles SET driver = ?, status = 'Available' WHERE id = ?")
            ->execute([$driver, $delivery['vehicle_id']]);

        $pdo->commit();
        return [true, ''];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [false, 'Unable to update the delivery. Please try again.'];
    }
}

<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/inventory_data.php';
require_once __DIR__ . '/district_data.php';

/*
|--------------------------------------------------------------------------
| Order helpers
|--------------------------------------------------------------------------
*/

function orderStatusClass($status)
{
    if ($status === 'Delivered') {
        return 'status-success';
    }

    if ($status === 'In Transit') {
        return 'status-info';
    }

    if ($status === 'Cancelled') {
        return 'status-danger';
    }

    return 'status-warning';
}

function orderPaymentClass($payment)
{
    if ($payment === 'Paid') {
        return 'status-success';
    }

    if ($payment === 'Unpaid') {
        return 'status-danger';
    }

    return 'status-warning';
}

function orderSelectSql()
{
    return "
        SELECT
            mo.id,
            mo.inventory_id,
            i.batch_id,
            c.id AS crop_id,
            c.name AS crop,
            mo.buyer,
            dd.name AS deliver_to,
            mo.quantity,
            mo.amount,
            mo.order_date,
            mo.delivery_date,
            mo.payment,
            mo.status
        FROM market_orders mo
        INNER JOIN inventory i ON i.id = mo.inventory_id
        INNER JOIN harvest_batches hb ON hb.id = i.batch_id
        INNER JOIN crops c ON c.id = hb.crop_id
        LEFT JOIN districts dd ON dd.id = mo.district_id
    ";
}

function getAllMarketOrders()
{
    global $pdo;

    return $pdo->query(orderSelectSql() . ' ORDER BY mo.id ASC')->fetchAll();
}

function findMarketOrderById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(orderSelectSql() . ' WHERE mo.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] or [null, $errorMessage].
| Stock is checked again inside placeMarketOrder(), with a lock.
*/

function validateMarketOrder(array $input)
{
    $data = [
        'inventory_id'  => trim($input['inventory_id'] ?? ''),
        'buyer'         => trim($input['buyer'] ?? ''),
        'district_id'   => trim($input['district_id'] ?? ''),
        'quantity'      => trim($input['quantity'] ?? ''),
        'amount'        => trim($input['amount'] ?? ''),
        'order_date'    => trim($input['order_date'] ?? ''),
        'delivery_date' => trim($input['delivery_date'] ?? ''),
        'payment'       => trim($input['payment'] ?? 'Unpaid'),
    ];

    if (in_array('', [$data['inventory_id'], $data['buyer'], $data['quantity'], $data['amount'], $data['order_date'], $data['delivery_date']], true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (validDistrictId($data['district_id']) === null) {
        return [null, 'Please choose the district to deliver to.'];
    }

    $inventory = findInventoryById($data['inventory_id']);

    if (!$inventory) {
        return [null, 'Please select a valid stock item.'];
    }

    if (!is_numeric($data['quantity']) || (float) $data['quantity'] <= 0) {
        return [null, 'Quantity must be a number greater than 0.'];
    }

    if ((float) $data['quantity'] > (float) $inventory['available']) {
        return [null, 'Not enough stock. Only ' . $inventory['available'] . ' ton is available.'];
    }

    if (!is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
        return [null, 'Amount must be a number greater than 0.'];
    }

    if (!in_array($data['payment'], ['Paid', 'Partial', 'Unpaid'], true)) {
        return [null, 'Please select a valid payment status.'];
    }

    if (!isIsoDate($data['order_date']) || !isIsoDate($data['delivery_date'])) {
        return [null, 'Please enter valid dates.'];
    }

    if ($data['delivery_date'] < $data['order_date']) {
        return [null, 'Delivery date cannot be earlier than the order date.'];
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Placing and cancelling orders (stock moves in one transaction)
|--------------------------------------------------------------------------
*/

// Returns [$newOrderId, ''] or [null, $errorMessage].
function placeMarketOrder(array $data)
{
    global $pdo;

    $quantity = (float) $data['quantity'];

    try {
        $pdo->beginTransaction();

        // FOR UPDATE locks the row, so two orders cannot take the same stock.
        $stmt = $pdo->prepare('SELECT available, reserved FROM inventory WHERE id = ? FOR UPDATE');
        $stmt->execute([$data['inventory_id']]);
        $stock = $stmt->fetch();

        if (!$stock || $quantity > (float) $stock['available']) {
            $pdo->rollBack();
            return [null, 'Not enough stock is left for this order.'];
        }

        $row = $pdo->query(
            'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM market_orders'
        )->fetch();

        $newId = 'ORD' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);

        $pdo->prepare(
            "INSERT INTO market_orders
                (id, inventory_id, buyer, district_id, quantity, amount, order_date, delivery_date, payment, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Processing')"
        )->execute([
            $newId, $data['inventory_id'], $data['buyer'], (int) $data['district_id'], $quantity,
            (float) $data['amount'], $data['order_date'], $data['delivery_date'], $data['payment'],
        ]);

        $available = (float) $stock['available'] - $quantity;
        $reserved = (float) $stock['reserved'] + $quantity;

        $pdo->prepare(
            'UPDATE inventory SET available = ?, reserved = ?, status = ? WHERE id = ?'
        )->execute([
            $available, $reserved, inventoryStatusFor($available, $reserved), $data['inventory_id'],
        ]);

        $pdo->commit();
        return [$newId, ''];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [null, 'Unable to create the order. Please try again.'];
    }
}

// Puts the reserved stock back and marks the order Cancelled.
// Returns true on success, false if the order cannot be cancelled.
function cancelMarketOrder($id)
{
    global $pdo;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT inventory_id, quantity, status FROM market_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if (!$order || in_array($order['status'], ['Delivered', 'Cancelled'], true)) {
            $pdo->rollBack();
            return false;
        }

        $stmt = $pdo->prepare('SELECT total, available, reserved FROM inventory WHERE id = ? FOR UPDATE');
        $stmt->execute([$order['inventory_id']]);
        $stock = $stmt->fetch();

        $back = min((float) $order['quantity'], (float) $stock['reserved']);
        $reserved = (float) $stock['reserved'] - $back;
        $available = (float) $stock['available'] + $back;

        $pdo->prepare('UPDATE inventory SET available = ?, reserved = ?, status = ? WHERE id = ?')
            ->execute([$available, $reserved, inventoryStatusFor($available, $reserved), $order['inventory_id']]);

        $pdo->prepare("UPDATE market_orders SET status = 'Cancelled' WHERE id = ?")->execute([$id]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

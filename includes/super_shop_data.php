<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/crop_data.php';

function superShopStatuses()
{
    return ['Pending', 'Processing', 'Delivered', 'Cancelled'];
}

function superShopStatusClass($status)
{
    if ($status === 'Delivered') {
        return 'status-success';
    }

    if ($status === 'Processing') {
        return 'status-info';
    }

    if ($status === 'Cancelled') {
        return 'status-danger';
    }

    return 'status-warning';
}

function superShopSelectSql()
{
    return "
        SELECT
            sso.id,
            sso.shop,
            rp.name AS product,
            rp.crop_id,
            c.name AS crop,
            sso.quantity,
            sso.unit,
            sso.order_date,
            sso.delivery_date,
            sso.status
        FROM super_shop_orders sso
        INNER JOIN retail_products rp ON rp.id = sso.retail_product_id
        INNER JOIN crops c ON c.id = rp.crop_id
    ";
}

function getAllSuperShopOrders()
{
    global $pdo;

    return $pdo->query(superShopSelectSql() . ' ORDER BY sso.id ASC')->fetchAll();
}

function findSuperShopOrderById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(superShopSelectSql() . ' WHERE sso.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function validateSuperShopOrder(array $input)
{
    $data = [
        'shop'          => trim($input['shop'] ?? ''),
        'product'       => trim($input['product'] ?? ''),
        'crop_id'       => trim($input['crop_id'] ?? ''),
        'quantity'      => (int) ($input['quantity'] ?? 0),
        'order_date'    => trim($input['order_date'] ?? ''),
        'delivery_date' => trim($input['delivery_date'] ?? ''),
    ];

    if (in_array('', [$data['shop'], $data['product'], $data['crop_id'], $data['order_date'], $data['delivery_date']], true)) {
        return [null, 'Please complete all required fields.'];
    }

    if ($data['quantity'] <= 0) {
        return [null, 'Quantity must be a whole number greater than 0.'];
    }

    if (!findCropById($data['crop_id'])) {
        return [null, 'Please select a valid crop.'];
    }

    if (!isIsoDate($data['order_date']) || !isIsoDate($data['delivery_date'])) {
        return [null, 'Please enter valid dates.'];
    }

    if ($data['delivery_date'] < $data['order_date']) {
        return [null, 'Delivery date cannot be earlier than the order date.'];
    }

    return [$data, ''];
}

function nextSuperShopId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) AS max_number FROM super_shop_orders'
    )->fetch();

    return 'SS' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

function saveSuperShopOrder(array $data)
{
    global $pdo;

    try {
        // Each pack is stored once in retail_products, together with its crop.
        $pdo->prepare('INSERT IGNORE INTO retail_products (name, crop_id) VALUES (?, ?)')
            ->execute([$data['product'], $data['crop_id']]);
        $find = $pdo->prepare('SELECT id FROM retail_products WHERE name = ? AND crop_id = ?');
        $find->execute([$data['product'], $data['crop_id']]);

        $pdo->prepare(
            "INSERT INTO super_shop_orders
                (id, shop, retail_product_id, quantity, unit, order_date, delivery_date, status)
             VALUES (?, ?, ?, ?, 'packs', ?, ?, 'Pending')"
        )->execute([
            nextSuperShopId(), $data['shop'], $find->fetchColumn(),
            $data['quantity'], $data['order_date'], $data['delivery_date'],
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Changes Pending / Processing / Delivered. Cancelled orders stay cancelled.
function updateSuperShopStatus($id, $status)
{
    global $pdo;

    $order = findSuperShopOrderById($id);

    if (!$order) {
        return [false, 'Order not found.'];
    }

    if ($order['status'] === 'Cancelled') {
        return [false, 'A cancelled order cannot be changed.'];
    }

    if (!in_array($status, ['Pending', 'Processing', 'Delivered'], true)) {
        return [false, 'Please select a valid status.'];
    }

    $pdo->prepare('UPDATE super_shop_orders SET status = ? WHERE id = ?')->execute([$status, $id]);

    return [true, ''];
}

function cancelSuperShopOrder($id)
{
    global $pdo;

    $order = findSuperShopOrderById($id);

    if (!$order || in_array($order['status'], ['Delivered', 'Cancelled'], true)) {
        return false;
    }

    $pdo->prepare("UPDATE super_shop_orders SET status = 'Cancelled' WHERE id = ?")->execute([$id]);

    return true;
}

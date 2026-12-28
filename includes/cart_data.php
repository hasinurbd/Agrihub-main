<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/product_data.php';
require_once __DIR__ . '/district_data.php';

/*
|--------------------------------------------------------------------------
| Cart: kept in the session as [product id => quantity].
| Prices and stock always come from the database, never from the browser.
|--------------------------------------------------------------------------
*/

function cartCount()
{
    return count($_SESSION['cart'] ?? []);
}

// Sets a quantity. 0 removes the product. Returns '' or an error message.
function setCartQuantity($productId, $quantity)
{
    if (!is_numeric($quantity) || (float) $quantity < 0) {
        return 'Please enter a quantity greater than 0.';
    }

    $quantity = round((float) $quantity, 2);

    if ($quantity == 0) {
        unset($_SESSION['cart'][$productId]);
        return '';
    }

    $product = findSaleProduct($productId);

    if (!$product) {
        return 'This product is no longer on sale.';
    }

    if ($quantity > (float) $product['quantity_available']) {
        return 'Only ' . formatQuantity($product['quantity_available'], $product['unit_type']) . ' of ' . $product['title'] . ' is left.';
    }

    $_SESSION['cart'][$productId] = $quantity;

    return '';
}

function addToCart($productId, $quantity = 1)
{
    return setCartQuantity($productId, (float) ($_SESSION['cart'][$productId] ?? 0) + (float) $quantity);
}

// Cart lines with current prices. Products that left the sale are dropped.
function getCartLines()
{
    $lines = [];

    foreach ($_SESSION['cart'] ?? [] as $id => $quantity) {
        $product = findSaleProduct($id);
        if (!$product) {
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $product['quantity'] = (float) $quantity;
        $product['line_total'] = round($quantity * (float) $product['unit_price'], 2);
        $lines[] = $product;
    }

    return $lines;
}

function findSaleProduct($id)
{
    foreach (getSaleProducts(100000) as $product) {
        if ($product['id'] === (string) $id) {
            return $product;
        }
    }

    return null;
}

// 1200 crate -> "1,200 crates"
function formatQuantity($quantity, $unit)
{
    $quantity = (float) $quantity;
    if ($unit !== 'kg' && $quantity != 1) {
        $unit = $unit === 'box' ? 'boxes' : $unit . 's';
    }

    return rtrim(rtrim(number_format($quantity, 2), '0'), '.') . ' ' . $unit;
}

/*
|--------------------------------------------------------------------------
| Product orders
|--------------------------------------------------------------------------
*/

// Returns [$newOrderId, ''] or [null, $errorMessage].
function placeProductOrder($userId, array $input)
{
    global $pdo;

    $name = trim($input['name'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $address = trim($input['address'] ?? '');
    $districtId = validDistrictId(trim($input['district_id'] ?? ''));

    if ($name === '' || $phone === '' || $address === '') {
        return [null, 'Please fill in your name, phone number and address.'];
    }

    if (strlen($name) > 100 || strlen($address) > 255) {
        return [null, 'The name or address is too long.'];
    }

    if (!preg_match('/^\+?[0-9][0-9 \-]{6,18}$/', $phone)) {
        return [null, 'Please enter a valid phone number.'];
    }

    if ($districtId === null) {
        return [null, 'Please choose your district.'];
    }

    $cart = $_SESSION['cart'] ?? [];
    ksort($cart); // the same lock order for everyone, so two orders never block each other

    if (!$cart) {
        return [null, 'Your cart is empty.'];
    }

    try {
        $pdo->beginTransaction();

        // FOR UPDATE locks the product, so two buyers cannot take the same stock.
        $find = $pdo->prepare(
            "SELECT id, title, unit_type, unit_price, quantity_available FROM products
             WHERE id = ? AND status IN ('active', 'low_stock')
               AND (expiry_date IS NULL OR expiry_date >= CURDATE()) FOR UPDATE"
        );
        $take = $pdo->prepare('UPDATE products SET quantity_available = ?, status = IF(? <= 0, \'out_of_stock\', status) WHERE id = ?');
        $lines = [];
        $total = 0;

        foreach ($cart as $id => $quantity) {
            $find->execute([$id]);
            $product = $find->fetch();
            if (!$product || $quantity > (float) $product['quantity_available']) {
                $pdo->rollBack();
                return [null, ($product ? $product['title'] : 'A product') . ' does not have enough stock left. Please change your cart.'];
            }
            $left = round((float) $product['quantity_available'] - $quantity, 2);
            $take->execute([$left, $left, $id]);
            $total += round($quantity * (float) $product['unit_price'], 2);
            $lines[] = [$id, $product['title'], $product['unit_type'], $product['unit_price'], $quantity];
        }

        $max = (int) $pdo->query('SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) FROM product_orders')->fetchColumn();
        $orderId = 'PO' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);

        $pdo->prepare(
            'INSERT INTO product_orders (id, user_id, name, phone, district_id, address, total) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$orderId, $userId, $name, $phone, $districtId, $address, $total]);

        $add = $pdo->prepare(
            'INSERT INTO product_order_items (order_id, product_id, title, unit_type, unit_price, quantity) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($lines as $line) {
            $add->execute(array_merge([$orderId], $line));
        }

        $pdo->commit();
        $_SESSION['cart'] = [];

        return [$orderId, ''];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [null, 'Unable to place the order. Please try again.'];
    }
}

// All orders, or one buyer's orders, newest first, with their items.
function getProductOrders($userId = null)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT o.*, d.name AS district FROM product_orders o
         LEFT JOIN districts d ON d.id = o.district_id'
        . ($userId !== null ? ' WHERE o.user_id = ?' : '')
        . ' ORDER BY o.created_at DESC, o.id DESC'
    );
    $stmt->execute($userId !== null ? [$userId] : []);
    $orders = $stmt->fetchAll();

    $items = [];
    foreach ($pdo->query('SELECT * FROM product_order_items ORDER BY id') as $item) {
        $items[$item['order_id']][] = $item;
    }
    foreach ($orders as &$order) {
        $order['items'] = $items[$order['id']] ?? [];
    }
    unset($order);

    return $orders;
}

// New -> Confirmed -> Delivered, or Cancelled, which puts the stock back.
function updateProductOrder($id, $status)
{
    global $pdo;

    $allowed = ['New' => ['Confirmed', 'Cancelled'], 'Confirmed' => ['Delivered', 'Cancelled']];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT status FROM product_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();

        if (!in_array($status, $allowed[$current] ?? [], true)) {
            $pdo->rollBack();
            return false;
        }

        if ($status === 'Cancelled') {
            $pdo->prepare(
                "UPDATE products p INNER JOIN product_order_items i ON i.product_id = p.id
                 SET p.quantity_available = p.quantity_available + i.quantity,
                     p.status = IF(p.status = 'out_of_stock', 'active', p.status)
                 WHERE i.order_id = ?"
            )->execute([$id]);
        }

        $pdo->prepare('UPDATE product_orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        $pdo->commit();

        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function productOrderStatusClass($status)
{
    $classes = ['New' => 'pending', 'Confirmed' => 'status-info', 'Delivered' => 'status-success', 'Cancelled' => 'status-danger'];

    return $classes[$status] ?? '';
}

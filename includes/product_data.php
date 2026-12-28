<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/farmer_data.php';

/*
|--------------------------------------------------------------------------
| Products: the lots buyers can order.
|--------------------------------------------------------------------------
*/

function productCategories()
{
    return ['Fruits & Berries', 'Grains & Cereals', 'Dairy & Cold Chain', 'Oils & Seeds', 'Vegetables'];
}

function productUnits()
{
    return ['kg', 'ton', 'bag', 'crate', 'liter', 'box'];
}

function productStatusClass($status)
{
    if ($status === 'active') {
        return 'status-success';
    }
    if ($status === 'low_stock') {
        return 'status-warning';
    }
    return 'status-danger';
}

// Photo files in assets/products.
function productImageFiles()
{
    $files = glob(__DIR__ . '/../assets/products/*.webp') ?: [];
    return array_map('basename', $files);
}

function productPhotoUrl($image)
{
    return 'assets/products/' . rawurlencode($image ?: 'none.webp');
}

function productSelectSql()
{
    return "
        SELECT
            p.id, p.farmer_id, f.name AS farmer, f.location AS farm_location,
            p.title, p.category, p.unit_price, p.unit_type, p.quantity_available,
            p.harvest_date, p.expiry_date, p.storage_temp_c, p.is_organic,
            p.image, p.status, p.district_id, d.name AS district, d.name_bn AS district_bn
        FROM products p
        INNER JOIN farmers f ON f.id = p.farmer_id
        LEFT JOIN districts d ON d.id = p.district_id
    ";
}

function getAllProducts()
{
    global $pdo;

    return $pdo->query(productSelectSql() . ' ORDER BY p.id')->fetchAll();
}

// Products buyers can still order (used on the home page).
function getSaleProducts($limit = 6)
{
    global $pdo;

    return $pdo->query(
        productSelectSql() . " WHERE p.status IN ('active', 'low_stock') AND p.quantity_available > 0
           AND (p.expiry_date IS NULL OR p.expiry_date >= CURDATE())
         ORDER BY p.id LIMIT " . (int) $limit
    )->fetchAll();
}

function findProductById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(productSelectSql() . ' WHERE p.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function nextProductId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM products'
    )->fetch();

    return 'PRD' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

// Returns [$cleanData, ''] or [null, $errorMessage].
function validateProduct(array $input)
{
    $data = [
        'farmer_id'          => trim($input['farmer_id'] ?? ''),
        'district_id'        => trim($input['district_id'] ?? ''),
        'title'              => trim($input['title'] ?? ''),
        'category'           => trim($input['category'] ?? ''),
        'unit_price'         => trim($input['unit_price'] ?? ''),
        'unit_type'          => trim($input['unit_type'] ?? ''),
        'quantity_available' => trim($input['quantity_available'] ?? ''),
        'harvest_date'       => trim($input['harvest_date'] ?? ''),
        'expiry_date'        => trim($input['expiry_date'] ?? ''),
        'storage_temp_c'     => trim($input['storage_temp_c'] ?? ''),
        'is_organic'         => isset($input['is_organic']) ? 1 : 0,
        'image'              => basename(trim($input['image'] ?? '')),
    ];

    $required = [$data['farmer_id'], $data['title'], $data['category'], $data['unit_price'],
        $data['unit_type'], $data['quantity_available'], $data['harvest_date'], $data['expiry_date']];

    if (in_array('', $required, true)) {
        return [null, 'Please complete all required fields.'];
    }
    if (!findFarmerById($data['farmer_id'])) {
        return [null, 'Please select a valid farmer.'];
    }
    if ($data['district_id'] !== '' && validDistrictId($data['district_id']) === null) {
        return [null, 'Please select a valid district.'];
    }
    if (!in_array($data['category'], productCategories(), true)) {
        return [null, 'Please select a valid category.'];
    }
    if (!in_array($data['unit_type'], productUnits(), true)) {
        return [null, 'Please select a valid unit.'];
    }
    if (!is_numeric($data['unit_price']) || (float) $data['unit_price'] < 0) {
        return [null, 'Price must be a number, 0 or more.'];
    }
    if (!is_numeric($data['quantity_available']) || (float) $data['quantity_available'] < 0) {
        return [null, 'Quantity must be a number, 0 or more.'];
    }
    if ($data['storage_temp_c'] !== '' && (!is_numeric($data['storage_temp_c'])
        || (float) $data['storage_temp_c'] < -40 || (float) $data['storage_temp_c'] > 30)) {
        return [null, 'Storage temperature must be between -40 °C and 30 °C.'];
    }
    if (!isIsoDate($data['harvest_date']) || !isIsoDate($data['expiry_date'])) {
        return [null, 'Please enter valid dates.'];
    }
    if ($data['expiry_date'] < $data['harvest_date']) {
        return [null, 'Expiry date cannot be earlier than the harvest date.'];
    }
    if ($data['image'] !== '' && !in_array($data['image'], productImageFiles(), true)) {
        return [null, 'Please choose a photo from the list.'];
    }

    $data['status'] = (float) $data['quantity_available'] > 0 ? 'active' : 'out_of_stock';
    return [$data, ''];
}

function saveProduct(array $data)
{
    global $pdo;

    try {
        $pdo->prepare(
            'INSERT INTO products
                (id, farmer_id, district_id, title, category, unit_price, unit_type, quantity_available,
                 harvest_date, expiry_date, storage_temp_c, is_organic, image, status)
             VALUES (?, ?, COALESCE(?, (SELECT f.district_id FROM farmers f WHERE f.id = ?)), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            nextProductId(), $data['farmer_id'],
            $data['district_id'] !== '' ? (int) $data['district_id'] : null, $data['farmer_id'],
            $data['title'], $data['category'],
            (float) $data['unit_price'], $data['unit_type'], (float) $data['quantity_available'],
            $data['harvest_date'], $data['expiry_date'],
            $data['storage_temp_c'] !== '' ? (float) $data['storage_temp_c'] : null,
            $data['is_organic'], $data['image'] !== '' ? $data['image'] : null, $data['status'],
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function deleteProduct($id)
{
    global $pdo;

    try {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

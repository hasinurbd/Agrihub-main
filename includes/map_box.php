<?php

/*
|--------------------------------------------------------------------------
| 3D map: collects the records and prints the map with its data inside
| the page, so the map never waits for a second request.
|--------------------------------------------------------------------------
| Vehicles, orders, temperatures and links are only added with $ops = true.
| Use that only on pages that require a login.
*/

require_once __DIR__ . '/product_data.php';
require_once __DIR__ . '/cold_store_data.php';

function getMapData($ops = false)
{
    global $pdo;

    $places = [];
    foreach ($pdo->query('SELECT * FROM district_supply') as $row) {
        $places[(int) $row['id']] = [
            'id'       => (int) $row['id'],
            'name'     => $row['name'],
            'bn'       => $row['name_bn'],
            'division' => $row['division'],
            'lat'      => (float) $row['latitude'],
            'lon'      => (float) $row['longitude'],
            'farmers'  => (int) $row['active_farmers'],
            'products' => [],
            'cold'     => [],
        ];
    }

    $productCount = 0;
    foreach (getSaleProducts(200) as $p) {
        $productCount++;
        if (isset($places[(int) $p['district_id']])) {
            $places[(int) $p['district_id']]['products'][] = [
                'id'      => $p['id'],
                'title'   => $p['title'],
                'category' => $p['category'],
                'price'   => (float) $p['unit_price'],
                'unit'    => $p['unit_type'],
                'qty'     => (float) $p['quantity_available'],
                'organic' => (int) $p['is_organic'] === 1,
                'image'   => productPhotoUrl($p['image']),
            ];
        }
    }

    $stores = getAllColdStores();
    $capacity = 0;
    foreach ($stores as $s) {
        $capacity += (float) $s['capacity_ton'];
        if (!isset($places[(int) $s['district_id']])) {
            continue;
        }
        $store = ['name' => $s['name'], 'capacity' => (float) $s['capacity_ton']];
        if ($ops) {
            $store += [
                'link'   => 'cold_store_details.php?id=' . urlencode($s['id']),
                'temp'   => $s['latest_c'] !== null ? (float) $s['latest_c'] : null,
                'min'    => (float) $s['min_temp_c'],
                'max'    => (float) $s['max_temp_c'],
                'ok'     => $s['temp_ok'],
            ];
        }
        $places[(int) $s['district_id']]['cold'][] = $store;
    }

    $data = [
        'scope'  => $ops ? 'ops' : 'public',
        'stats'  => [
            'farmers'   => (int) $pdo->query("SELECT COUNT(*) FROM farmers WHERE status = 'active'")->fetchColumn(),
            'products'  => $productCount,
            'stores'    => count($stores),
            'capacity'  => $capacity,
            'districts' => 0,
        ],
    ];

    if ($ops) {
        $data['vehicles'] = array_map(function ($v) {
            return [
                'id'     => $v['id'],
                'name'   => $v['registration'],
                'type'   => $v['type'],
                'driver' => $v['driver'],
                'status' => $v['status'],
                'lat'    => (float) $v['latitude'],
                'lon'    => (float) $v['longitude'],
                'speed'  => (float) $v['speed'],
                'temp'   => $v['temperature'] !== null ? (float) $v['temperature'] : null,
                'seen'   => $v['last_update'],
                'link'   => 'vehicle_details.php?id=' . urlencode($v['id']),
            ];
        }, $pdo->query(
            'SELECT v.id, v.registration, v.type, v.driver, v.status,
                    i.latitude, i.longitude, i.speed, i.temperature, i.last_update
             FROM vehicles v
             INNER JOIN iot_devices i ON i.vehicle_id = v.id
             WHERE i.latitude IS NOT NULL AND i.longitude IS NOT NULL
             ORDER BY v.id'
        )->fetchAll());

        // Open orders, from the farm's district to the buyer's district.
        $data['routes'] = array_map(function ($o) {
            return [
                'id'     => $o['id'],
                'buyer'  => $o['buyer'],
                'crop'   => $o['crop'],
                'qty'    => (float) $o['quantity'],
                'status' => $o['status'],
                'from'   => (int) $o['from_id'],
                'to'     => (int) $o['to_id'],
                'link'   => 'market_order_details.php?id=' . urlencode($o['id']),
            ];
        }, $pdo->query(
            "SELECT mo.id, mo.buyer, mo.quantity, mo.status, c.name AS crop,
                    f.district_id AS from_id, mo.district_id AS to_id
             FROM market_orders mo
             INNER JOIN inventory i ON i.id = mo.inventory_id
             INNER JOIN harvest_batches hb ON hb.id = i.batch_id
             INNER JOIN crops c ON c.id = hb.crop_id
             INNER JOIN farmers f ON f.id = c.farmer_id
             WHERE mo.status NOT IN ('Delivered', 'Cancelled')
               AND f.district_id IS NOT NULL AND mo.district_id IS NOT NULL
             ORDER BY mo.id"
        )->fetchAll());
    }

    // Keep districts with something in them, plus both ends of each route.
    $needed = [];
    foreach ($data['routes'] ?? [] as $r) {
        $needed[$r['from']] = $needed[$r['to']] = true;
    }
    $data['places'] = array_values(array_filter($places, function ($p) use ($needed) {
        return $p['farmers'] || $p['products'] || $p['cold'] || isset($needed[$p['id']]);
    }));
    $data['stats']['districts'] = count(array_filter($data['places'], function ($p) {
        return $p['farmers'] || $p['products'];
    }));

    return $data;
}

// $options: ops (bool), plain (bool, no buttons), base (path to the site folder), class.
function mapBox(array $options = [])
{
    $json = json_encode(
        getMapData(!empty($options['ops'])),
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
    );

    return '<div class="' . e($options['class'] ?? '') . '" data-agri-map data-base="' . e($options['base'] ?? '') . '"'
        . (!empty($options['plain']) ? ' data-plain' : '') . '>'
        . '<script type="application/json">' . $json . '</script></div>';
}

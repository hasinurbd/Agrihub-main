<?php
require_once __DIR__ . '/icons.php';

$currentPage = basename($_SERVER['PHP_SELF']);

// Highlights the menu item for the current page (and its detail/add pages).
function activePage(array $pages)
{
    global $currentPage;
    return in_array($currentPage, $pages, true) ? 'active' : '';
}

// One menu entry: [file, icon, label, related pages]
$menu = [
    ['dashboard.php', 'dashboard', 'Dashboard', ['dashboard.php']],
    ['farmers.php', 'farmer', 'Farmers', ['farmers.php', 'farmer_add.php', 'farmer_details.php', 'farmer_edit.php']],
    ['crops.php', 'crop', 'Crops', ['crops.php', 'crop_add.php', 'crop_details.php', 'crop_edit.php']],
    ['products.php', 'store', 'Products', ['products.php', 'product_delete.php']],
    ['harvest_batches.php', 'batch', 'Harvest Batches', ['harvest_batches.php', 'batch_add.php', 'batch_details.php']],
    ['quality_checks.php', 'check', 'Quality Checks', ['quality_checks.php', 'qc_add.php']],
    ['inventory.php', 'inventory', 'Inventory', ['inventory.php', 'inventory_details.php', 'inventory_update.php']],
    ['cold_stores.php', 'snow', 'Cold Storage', ['cold_stores.php', 'cold_store_details.php']],
    ['demand_forecast.php', 'forecast', 'Demand Forecast', ['demand_forecast.php']],
    ['price_trends.php', 'price', 'Price Trends', ['price_trends.php']],
    ['market_orders.php', 'cart', 'Market Orders', ['market_orders.php', 'market_order_details.php', 'market_order_add.php']],
    ['product_orders.php', 'cart', 'Product Orders', ['product_orders.php']],
    ['super_shop_orders.php', 'store', 'Super Shop Orders', ['super_shop_orders.php', 'super_shop_order_details.php', 'super_shop_order_update.php']],
    ['equipment_booking.php', 'tool', 'Equipment Booking', ['equipment_booking.php', 'equipment_details.php', 'equipment_update.php']],
    ['consultation.php', 'chat', 'Consultation', ['consultation.php', 'consultation_details.php', 'consultation_update.php']],
    ['deliveries.php', 'truck', 'Deliveries', ['deliveries.php', 'delivery_details.php', 'delivery_update.php']],
    ['vehicles.php', 'car', 'Vehicles', ['vehicles.php', 'vehicle_details.php', 'vehicle_edit.php']],
    ['iot_telematics.php', 'activity', 'IoT Telematics', ['iot_telematics.php']],
];
?>
<aside class="sidebar">

    <a href="dashboard.php" class="sidebar-brand">
        <img src="assets/images/agrihub-logo-light.png" alt="AgriHub">
    </a>

    <nav class="sidebar-menu">
        <?php foreach ($menu as [$file, $iconName, $label, $pages]): ?>
            <a href="<?= $file ?>" class="<?= activePage($pages) ?>">
                <span class="menu-icon"><?= icon($iconName, 18) ?></span>
                <span><?= $label ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="notification.php" class="<?= activePage(['notification.php', 'notification_open.php', 'notification_read.php']) ?>">
            <span class="menu-icon"><?= icon('bell', 18) ?></span>
            <span>Notifications</span>
        </a>
        <a href="profile.php" class="<?= activePage(['profile.php', 'profile_edit.php', 'change_password.php']) ?>">
            <span class="menu-icon"><?= icon('user', 18) ?></span>
            <span>Profile &amp; Settings</span>
        </a>
        <a href="auth/logout.php" class="logout-link">
            <span class="menu-icon"><?= icon('logout', 18) ?></span>
            <span>Logout</span>
        </a>
    </div>

</aside>

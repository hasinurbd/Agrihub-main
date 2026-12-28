<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/delivery_data.php';

$deliveries = getAllDeliveries();

// Opened from an order with ?order=ORD001.
$orderFilter = trim($_GET['order'] ?? '');

if ($orderFilter !== '') {
    $deliveries = array_values(array_filter($deliveries, function ($d) use ($orderFilter) {
        return $d['order_id'] === $orderFilter;
    }));
}

// Orders that can be sent: still open and without a delivery yet.
$openOrders = array_filter(getAllMarketOrders(), function ($order) use ($pdo) {
    return $order['status'] === 'Processing' && !findDeliveryByOrder($order['id']);
});

$vehicles = getAllVehicles();

$successMessages = [
    'added'   => 'Delivery created. The vehicle is now on its way.',
    'updated' => 'Delivery updated successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Deliveries';
$pageSubtitle = count($deliveries) . ' deliveries';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?>
    <div class="flash-message flash-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="page-toolbar">
    <div class="table-search">
        <span><?= icon('search', 16) ?></span>
        <input type="text" id="deliverySearch" placeholder="Search delivery, buyer or vehicle">
    </div>
    <div class="toolbar-right">
        <?php if ($orderFilter !== ''): ?>
            <a class="btn btn-light" href="deliveries.php">Clear filter</a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-modal-open="deliveryModal">+ New Delivery</button>
    </div>
</div>

<div class="table-responsive">
    <table id="deliveryTable">
        <thead>
            <tr>
                <th>Delivery ID</th>
                <th>Order</th>
                <th>Buyer</th>
                <th>Driver</th>
                <th>Vehicle</th>
                <th>Delivery date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($deliveries)): ?>
            <tr><td colspan="8" class="empty-state">No deliveries yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($deliveries as $d): ?>
            <tr>
                <td><strong><?= e($d['id']) ?></strong></td>
                <td><a href="market_order_details.php?id=<?= urlencode($d['order_id']) ?>"><?= e($d['order_id']) ?></a></td>
                <td><?= e($d['buyer']) ?></td>
                <td><?= e($d['driver']) ?></td>
                <td><a href="vehicle_details.php?id=<?= urlencode($d['vehicle_id']) ?>"><?= e($d['vehicle']) ?></a></td>
                <td><?= e($d['delivery_date']) ?></td>
                <td><span class="status-badge <?= deliveryStatusClass($d['status']) ?>"><?= e($d['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="delivery_details.php?id=<?= urlencode($d['id']) ?>">View</a>
                        <?php if ($d['status'] !== 'Delivered'): ?>
                            <a class="action-link edit" href="delivery_update.php?id=<?= urlencode($d['id']) ?>">Update</a>
                        <?php endif; ?>
                        <a class="action-link" href="iot_telematics.php?vehicle=<?= urlencode($d['vehicle_id']) ?>">IoT</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- New delivery modal -->
<div class="modal-overlay" id="deliveryModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>New Delivery</h2>
                <p class="muted-text">Send an open order on a vehicle.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="delivery_add.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Order</label>
                    <select name="order_id" required>
                        <option value="">Select order</option>
                        <?php foreach ($openOrders as $order): ?>
                            <option value="<?= e($order['id']) ?>" <?= $orderFilter === $order['id'] ? 'selected' : '' ?>>
                                <?= e($order['id']) ?> — <?= e($order['buyer']) ?> — <?= e(number_format((float) $order['quantity'], 2)) ?> ton
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Vehicle</label>
                    <select name="vehicle_id" required>
                        <option value="">Select vehicle</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?= e($vehicle['id']) ?>" <?= $vehicle['status'] === 'In Transit' || $vehicle['status'] === 'Maintenance' ? 'disabled' : '' ?>>
                                <?= e($vehicle['registration']) ?> — <?= e($vehicle['type']) ?> —
                                <?= e($vehicle['capacity']) ?> ton — <?= e($vehicle['status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Driver name</label>
                        <input type="text" name="driver" required>
                    </div>
                    <div class="form-group">
                        <label>Delivery date</label>
                        <input type="date" name="delivery_date" required>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Delivery</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("deliverySearch");
    const rows = document.querySelectorAll("#deliveryTable tbody tr");
    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

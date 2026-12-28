<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/vehicle_data.php';

$id = trim($_GET['id'] ?? '');
$vehicle = $id !== '' ? findVehicleById($id) : null;

if (!$vehicle) {
    redirect('vehicles.php');
}

$deliveries = $pdo->prepare(
    'SELECT d.id, d.order_id, mo.buyer, d.delivery_date, d.status
     FROM deliveries d
     INNER JOIN market_orders mo ON mo.id = d.order_id
     WHERE d.vehicle_id = ?
     ORDER BY d.delivery_date DESC'
);
$deliveries->execute([$id]);
$deliveries = $deliveries->fetchAll();

$pageTitle = 'Vehicle: ' . $vehicle['registration'];
$pageSubtitle = $vehicle['id'] . ' — ' . $vehicle['type'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-light" href="vehicles.php">← Back</a>
    <a class="btn btn-primary" href="vehicle_edit.php?id=<?= urlencode($id) ?>">Edit vehicle</a>
    <a class="btn btn-light" href="iot_telematics.php?vehicle=<?= urlencode($id) ?>">IoT telematics</a>
</div>

<div class="card details-section">
    <h3>Vehicle information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Registration</span><span><?= e($vehicle['registration']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Type</span><span><?= e($vehicle['type']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Capacity</span><span><?= e($vehicle['capacity']) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Driver</span><span><?= e($vehicle['driver']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Driver phone</span><span><?= e($vehicle['phone'] ?? '—') ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= vehicleStatusClass($vehicle['status']) ?>"><?= e($vehicle['status']) ?></span></div>
    </div>
</div>

<div class="card details-section">
    <h3>Deliveries</h3>
    <?php if (empty($deliveries)): ?>
        <p class="empty-state">This vehicle has no deliveries yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Delivery</th><th>Order</th><th>Buyer</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($deliveries as $d): ?>
                    <tr>
                        <td><a href="delivery_details.php?id=<?= urlencode($d['id']) ?>"><?= e($d['id']) ?></a></td>
                        <td><?= e($d['order_id']) ?></td>
                        <td><?= e($d['buyer']) ?></td>
                        <td><?= e($d['delivery_date']) ?></td>
                        <td><span class="status-badge <?= $d['status'] === 'Delivered' ? 'status-success' : 'status-info' ?>"><?= e($d['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

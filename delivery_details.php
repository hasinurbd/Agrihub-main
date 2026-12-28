<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/delivery_data.php';

$id = trim($_GET['id'] ?? '');
$delivery = $id !== '' ? findDeliveryById($id) : null;

if (!$delivery) {
    redirect('deliveries.php');
}

$pageTitle = 'Delivery: ' . $delivery['id'];
$pageSubtitle = $delivery['buyer'] . ' — ' . $delivery['order_id'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['updated'])): ?>
    <div class="flash-message flash-success">Delivery updated successfully.</div>
<?php endif; ?>

<div class="details-top-actions">
    <a class="btn btn-light" href="deliveries.php">← Back</a>
    <?php if ($delivery['status'] !== 'Delivered'): ?>
        <a class="btn btn-primary" href="delivery_update.php?id=<?= urlencode($id) ?>">Update delivery</a>
    <?php endif; ?>
    <a class="btn btn-light" href="iot_telematics.php?vehicle=<?= urlencode($delivery['vehicle_id']) ?>">IoT telematics</a>
</div>

<div class="card details-section">
    <h3>Delivery information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Delivery ID</span><span><?= e($delivery['id']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Order</span>
            <a href="market_order_details.php?id=<?= urlencode($delivery['order_id']) ?>"><?= e($delivery['order_id']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Buyer</span><span><?= e($delivery['buyer']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Quantity</span><span><?= e(number_format((float) $delivery['quantity'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Driver</span><span><?= e($delivery['driver']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Vehicle</span>
            <a href="vehicle_details.php?id=<?= urlencode($delivery['vehicle_id']) ?>"><?= e($delivery['vehicle']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Delivery date</span><span><?= e($delivery['delivery_date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= deliveryStatusClass($delivery['status']) ?>"><?= e($delivery['status']) ?></span></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/super_shop_data.php';

$id = trim($_GET['id'] ?? '');
$order = $id !== '' ? findSuperShopOrderById($id) : null;

if (!$order) {
    redirect('super_shop_orders.php');
}

$pageTitle = 'Super Shop Order: ' . $order['id'];
$pageSubtitle = $order['shop'] . ' — ' . $order['product'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-light" href="super_shop_orders.php">← Back</a>
    <?php if (!in_array($order['status'], ['Delivered', 'Cancelled'], true)): ?>
        <a class="btn btn-primary" href="super_shop_order_update.php?id=<?= urlencode($id) ?>">Update status</a>
        <a class="btn btn-danger" href="super_shop_order_cancel.php?id=<?= urlencode($id) ?>"
           data-confirm="Cancel order <?= e($id) ?>?">Cancel order</a>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Order information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Order ID</span><span><?= e($order['id']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Super shop</span><span><?= e($order['shop']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Product</span><span><?= e($order['product']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Crop</span>
            <a href="crop_details.php?id=<?= urlencode($order['crop_id']) ?>"><?= e($order['crop']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Quantity</span><span><?= e($order['quantity']) ?> <?= e($order['unit']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Order date</span><span><?= e($order['order_date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Delivery date</span><span><?= e($order['delivery_date'] ?? '—') ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= superShopStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

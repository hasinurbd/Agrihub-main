<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_data.php';

$id = trim($_GET['id'] ?? '');
$order = $id !== '' ? findMarketOrderById($id) : null;

if (!$order) {
    redirect('market_orders.php');
}

$pageTitle = 'Order: ' . $order['id'];
$pageSubtitle = $order['buyer'] . ' — ' . $order['crop'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-primary" href="order_pdf.php?id=<?= urlencode($order['id']) ?>" target="_blank"><?= icon('download', 16) ?> Invoice (PDF)</a>
    <a class="btn btn-light" href="market_orders.php">← Back</a>
    <a class="btn btn-light" href="deliveries.php?order=<?= urlencode($order['id']) ?>">Delivery</a>
    <?php if (!in_array($order['status'], ['Delivered', 'Cancelled'], true)): ?>
        <a class="btn btn-danger" href="market_order_cancel.php?id=<?= urlencode($order['id']) ?>"
           data-confirm="Cancel order <?= e($order['id']) ?>? The stock will be released.">Cancel order</a>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Order information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Order ID</span><span><?= e($order['id']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Buyer</span><span><?= e($order['buyer']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Deliver to</span><span><?= e($order['deliver_to'] ?? 'Not set') ?></span></div>
        <div class="detail-item"><span class="detail-label">Crop</span>
            <a href="crop_details.php?id=<?= urlencode($order['crop_id']) ?>"><?= e($order['crop']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Stock</span>
            <a href="inventory_details.php?id=<?= urlencode($order['inventory_id']) ?>"><?= e($order['inventory_id']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Quantity</span><span><?= e(number_format((float) $order['quantity'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Total amount</span><span>৳ <?= e(number_format((float) $order['amount'], 2)) ?></span></div>
        <div class="detail-item"><span class="detail-label">Order date</span><span><?= e($order['order_date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Delivery date</span><span><?= e($order['delivery_date'] ?? '—') ?></span></div>
        <div class="detail-item"><span class="detail-label">Payment</span>
            <span class="status-badge <?= orderPaymentClass($order['payment']) ?>"><?= e($order['payment']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= orderStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></div>
    </div>
</div>

<?php
$attachEntityType = 'order';
$attachEntityId = $order['id'];
$attachReturn = 'market_order_details.php?id=' . urlencode($order['id']);
require __DIR__ . '/includes/attachments_panel.php';
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

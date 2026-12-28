<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/inventory_data.php';
require_once __DIR__ . '/includes/order_data.php';
require_once __DIR__ . '/includes/cold_store_data.php';

$id = trim($_GET['id'] ?? '');
$item = $id !== '' ? findInventoryById($id) : null;

if (!$item) {
    redirect('inventory.php');
}

$orders = $pdo->prepare(
    'SELECT id, buyer, quantity, amount, status FROM market_orders WHERE inventory_id = ? ORDER BY id'
);
$orders->execute([$id]);
$orders = $orders->fetchAll();

$pageTitle = 'Inventory: ' . $item['id'];
$pageSubtitle = $item['crop'] . ' — batch ' . $item['batch_id'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-light" href="inventory.php">← Back</a>
    <a class="btn btn-primary" href="inventory_update.php?id=<?= urlencode($id) ?>">Update stock</a>
    <a class="btn btn-light" href="market_orders.php?inventory=<?= urlencode($id) ?>">New order</a>
</div>

<div class="card details-section">
    <h3>Stock</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Total</span><span><?= e(number_format((float) $item['total'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Available</span><span><?= e(number_format((float) $item['available'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Reserved</span><span><?= e(number_format((float) $item['reserved'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Low-stock threshold</span><span><?= e(number_format((float) $item['threshold'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Location</span><span><?= e($item['location']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Cold store</span><span>
            <?php $cs = $item['cold_store_id'] ? findColdStoreById($item['cold_store_id']) : null; ?>
            <?php if ($cs): ?><a href="cold_store_details.php?id=<?= urlencode($cs['id']) ?>"><?= e($cs['name']) ?></a><?php else: ?>Ambient storage<?php endif; ?>
        </span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= inventoryStatusClass($item['status']) ?>"><?= e($item['status']) ?></span>
        </div>
    </div>
</div>

<div class="card details-section">
    <h3>Orders from this stock</h3>
    <?php if (empty($orders)): ?>
        <p class="empty-state">No orders yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Order</th><th>Buyer</th><th>Quantity</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><a href="market_order_details.php?id=<?= urlencode($order['id']) ?>"><?= e($order['id']) ?></a></td>
                        <td><?= e($order['buyer']) ?></td>
                        <td><?= e(number_format((float) $order['quantity'], 2)) ?> ton</td>
                        <td>৳ <?= e(number_format((float) $order['amount'], 2)) ?></td>
                        <td><span class="status-badge <?= orderStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/cart_data.php';

// Orders buyers placed from the public cart.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = updateProductOrder(trim($_POST['id'] ?? ''), $_POST['status'] ?? '');
    redirect('product_orders.php?' . ($done ? 'success=1' : 'error=' . urlencode('This order cannot be changed that way.')));
}

$orders = getProductOrders();
$next = ['New' => 'Confirmed', 'Confirmed' => 'Delivered'];
$nextLabel = ['New' => 'Confirm', 'Confirmed' => 'Mark delivered'];

$pageTitle = 'Product Orders';
$pageSubtitle = count($orders) . ' orders from the website cart';

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['success'])): ?><div class="flash-message flash-success">Order updated.</div><?php endif; ?>
<?php if (isset($_GET['error'])): ?><div class="flash-message flash-error"><?= e($_GET['error']) ?></div><?php endif; ?>

<div class="table-responsive">
    <table>
        <thead>
            <tr><th>Order</th><th>Buyer</th><th>Deliver to</th><th>Products</th><th>Total</th><th>Date</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (!$orders): ?>
            <tr><td colspan="8" class="empty-state">No orders yet. Orders placed from the cart on the home page appear here.</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= e($order['id']) ?></strong></td>
                <td><?= e($order['name']) ?><br><small><?= e($order['phone']) ?></small></td>
                <td><?= e($order['address']) ?><br><small><?= e($order['district'] ?? '') ?></small></td>
                <td><?php foreach ($order['items'] as $item): ?><div><?= e($item['title']) ?> <small><?= e(formatQuantity($item['quantity'], $item['unit_type'])) ?></small></div><?php endforeach; ?></td>
                <td>৳<?= e(number_format((float) $order['total'], 2)) ?></td>
                <td><?= e(substr($order['created_at'], 0, 10)) ?></td>
                <td><span class="status-badge <?= productOrderStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
                <td>
                    <?php if (isset($next[$order['status']])): ?>
                    <form method="POST" action="product_orders.php" class="action-buttons">
                        <input type="hidden" name="id" value="<?= e($order['id']) ?>">
                        <button type="submit" name="status" value="<?= $next[$order['status']] ?>" class="btn btn-primary"><?= $nextLabel[$order['status']] ?></button>
                        <button type="submit" name="status" value="Cancelled" class="btn btn-light">Cancel</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

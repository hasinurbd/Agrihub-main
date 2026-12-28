<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/super_shop_data.php';

$orders = getAllSuperShopOrders();
$crops = getAllCrops();

$successMessages = [
    'added'     => 'Super shop order created successfully.',
    'updated'   => 'Order status updated.',
    'cancelled' => 'Super shop order cancelled.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Super Shop Orders';
$pageSubtitle = count($orders) . ' orders';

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
        <input type="text" id="shopSearch" placeholder="Search order, shop or product">
    </div>
    <button type="button" class="btn btn-primary" data-modal-open="superShopOrderModal">+ New Order</button>
</div>

<div class="table-responsive">
    <table id="shopTable">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Super shop</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Order date</th>
                <th>Delivery date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="8" class="empty-state">No super shop orders yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= e($order['id']) ?></strong></td>
                <td><?= e($order['shop']) ?></td>
                <td><?= e($order['product']) ?> <small>(<?= e($order['crop']) ?>)</small></td>
                <td><?= e($order['quantity']) ?> <?= e($order['unit']) ?></td>
                <td><?= e($order['order_date']) ?></td>
                <td><?= e($order['delivery_date'] ?? '—') ?></td>
                <td><span class="status-badge <?= superShopStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="super_shop_order_details.php?id=<?= urlencode($order['id']) ?>">View</a>
                        <?php if (!in_array($order['status'], ['Delivered', 'Cancelled'], true)): ?>
                            <a class="action-link edit" href="super_shop_order_update.php?id=<?= urlencode($order['id']) ?>">Update</a>
                            <a class="action-link delete" href="super_shop_order_cancel.php?id=<?= urlencode($order['id']) ?>"
                               data-confirm="Cancel order <?= e($order['id']) ?>?">Cancel</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- New super shop order modal -->
<div class="modal-overlay" id="superShopOrderModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>New Super Shop Order</h2>
                <p class="muted-text">Packaged products for retail shops.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="super_shop_order_add.php">
            <div class="modal-body">
                <?php $values = []; require __DIR__ . '/includes/super_shop_form.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Order</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("shopSearch");
    const rows = document.querySelectorAll("#shopTable tbody tr");
    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

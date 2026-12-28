<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_data.php';
require_once __DIR__ . '/includes/inventory_data.php';

$orders = getAllMarketOrders();
$stock = getAllInventory();

// Links from the inventory page: ?inventory=INV001 or ?crop=C001.
$inventoryFilter = trim($_GET['inventory'] ?? '');
$cropFilter = trim($_GET['crop'] ?? '');

if ($cropFilter !== '') {
    $orders = array_values(array_filter($orders, function ($order) use ($cropFilter) {
        return $order['crop_id'] === $cropFilter;
    }));
}

$successMessages = [
    'added'     => 'Market order created successfully.',
    'cancelled' => 'Market order cancelled successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Market Orders';
$pageSubtitle = count($orders) . ' market orders';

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
        <input type="text" id="orderSearch" placeholder="Search order, buyer or crop">
    </div>

    <div class="toolbar-right">
        <?php if ($cropFilter !== ''): ?>
            <a class="btn btn-light" href="market_orders.php">Clear filter</a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-modal-open="createOrderModal">
            + New Order
        </button>
    </div>

</div>

<div class="table-responsive">
    <table id="orderTable">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Buyer</th>
                <th>Crop</th>
                <th>Quantity</th>
                <th>Amount</th>
                <th>Order date</th>
                <th>Delivery date</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="10" class="empty-state">No market orders yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= e($order['id']) ?></strong></td>
                <td><?= e($order['buyer']) ?></td>
                <td><?= e($order['crop']) ?></td>
                <td><?= e(number_format((float) $order['quantity'], 2)) ?> ton</td>
                <td>৳ <?= e(number_format((float) $order['amount'], 2)) ?></td>
                <td><?= e($order['order_date']) ?></td>
                <td><?= e($order['delivery_date'] ?? '—') ?></td>
                <td><span class="status-badge <?= orderPaymentClass($order['payment']) ?>"><?= e($order['payment']) ?></span></td>
                <td><span class="status-badge <?= orderStatusClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="market_order_details.php?id=<?= urlencode($order['id']) ?>">View</a>
                        <a class="action-link" href="deliveries.php?order=<?= urlencode($order['id']) ?>">Delivery</a>
                        <?php if (!in_array($order['status'], ['Delivered', 'Cancelled'], true)): ?>
                            <a class="action-link delete" href="market_order_cancel.php?id=<?= urlencode($order['id']) ?>"
                               data-confirm="Cancel order <?= e($order['id']) ?>? The stock will be released.">Cancel</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- New order modal -->
<div class="modal-overlay" id="createOrderModal">
    <div class="app-modal">

        <div class="modal-header">
            <div>
                <h2>New Market Order</h2>
                <p class="muted-text">Reserve stock for a buyer.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="market_order_add.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Stock</label>
                    <select name="inventory_id" required>
                        <option value="">Select stock</option>
                        <?php foreach ($stock as $item): ?>
                            <option value="<?= e($item['id']) ?>"
                                <?= $inventoryFilter === $item['id'] ? 'selected' : '' ?>>
                                <?= e($item['id']) ?> — <?= e($item['crop']) ?> —
                                <?= e(number_format((float) $item['available'], 2)) ?> ton available
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Buyer</label>
                    <input type="text" name="buyer" placeholder="e.g. Meghna Food Ltd" required>
                </div>

                <div class="form-group">
                    <label>Deliver to (district)</label>
                    <select name="district_id" required>
                        <option value="">Select district</option>
                        <?= districtOptions() ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Quantity (ton)</label>
                        <input type="number" name="quantity" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Total amount (৳)</label>
                        <input type="number" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Order date</label>
                        <input type="date" name="order_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Delivery date</label>
                        <input type="date" name="delivery_date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Payment</label>
                    <select name="payment">
                        <option value="Unpaid">Unpaid</option>
                        <option value="Partial">Partial</option>
                        <option value="Paid">Paid</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Order</button>
            </div>
        </form>

    </div>
</div>

<script>
// Search for the orders table.
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("orderSearch");
    const rows = document.querySelectorAll("#orderTable tbody tr");

    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php
// Open the modal automatically when coming from the inventory page.
if ($inventoryFilter !== ''): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("createOrderModal");
    if (modal) { modal.classList.add("show"); }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/dashboard_data.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/map_box.php';

$s = getDashboardStats();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Overview for ' . date('F Y');
$pageHasMap = true;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Key numbers -->
<div class="dash-kpis">
    <a class="dash-kpi" href="farmers.php">
        <span class="dash-kpi-icon"><?= icon('farmer', 22) ?></span>
        <div><small>Active farmers</small><strong><?= e($s['farmers_active']) ?></strong></div>
    </a>
    <a class="dash-kpi" href="products.php">
        <span class="dash-kpi-icon"><?= icon('batch', 22) ?></span>
        <div><small>Products for sale</small><strong><?= e($s['products_sale']) ?></strong></div>
    </a>
    <a class="dash-kpi" href="market_orders.php">
        <span class="dash-kpi-icon"><?= icon('cart', 22) ?></span>
        <div><small>Open orders</small><strong><?= e($s['open_orders']) ?></strong></div>
    </a>
    <a class="dash-kpi" href="inventory.php">
        <span class="dash-kpi-icon"><?= icon('inventory', 22) ?></span>
        <div><small>Stock available</small><strong><?= e(number_format($s['stock_available'], 2)) ?> ton</strong></div>
    </a>
</div>

<!-- Live map, with what needs attention beside it -->
<div class="ops">
    <?= mapBox(['class' => 'ops-map', 'ops' => true]) ?>
    <section class="ops-side">
        <h2>Needs attention</h2>
        <?php if (empty($s['attention'])): ?>
            <div class="dash-clear">
                <span class="dash-clear-icon"><?= icon('check-badge', 22) ?></span>
                <span>Everything is running smoothly.</span>
            </div>
        <?php else: ?>
            <ul class="dash-list">
                <?php foreach ($s['attention'] as $item): ?>
                    <li>
                        <span class="dash-list-icon"><?= icon($item['icon'], 18) ?></span>
                        <span class="dash-list-text"><strong><?= e($item['count']) ?></strong> <?= e($item['text']) ?></span>
                        <a href="<?= e($item['link']) ?>">Open</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="dash-row">

    <!-- Recent orders -->
    <section class="card dash-card">
        <div class="card-header">
            <h3>Recent orders</h3>
            <a href="market_orders.php">All orders</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Order</th><th>Buyer</th><th>Quantity</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($s['recent_orders'])): ?>
                    <tr><td colspan="4" class="empty-state">No orders yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($s['recent_orders'] as $o): ?>
                    <tr>
                        <td><a href="market_order_details.php?id=<?= urlencode($o['id']) ?>"><?= e($o['id']) ?></a></td>
                        <td><?= e($o['buyer']) ?></td>
                        <td><?= e(number_format((float) $o['quantity'], 2)) ?> ton</td>
                        <td><span class="status-badge <?= orderStatusClass($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Market prices -->
    <section class="card dash-card">
        <div class="card-header">
            <h3>Market prices</h3>
            <a href="price_trends.php">All prices</a>
        </div>
        <?php if (empty($s['prices'])): ?>
            <p class="empty-state">No price data yet.</p>
        <?php else: ?>
            <ul class="dash-list">
                <?php foreach (array_slice($s['prices'], 0, 6) as $p): ?>
                    <li>
                        <span class="dash-list-title"><?= e($p['crop']) ?></span>
                        <span class="dash-list-price">৳ <?= e(number_format((float) $p['latest'], 2)) ?> <small><?= e($p['unit']) ?></small></span>
                        <span class="<?= $p['change'] >= 0 ? 'status-success' : 'status-danger' ?> dash-change">
                            <?= e(($p['change'] >= 0 ? '+' : '') . number_format($p['change'], 1)) ?>%
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Recent harvest batches -->
    <section class="card dash-card dash-wide">
        <div class="card-header">
            <h3>Recent harvest batches</h3>
            <a href="harvest_batches.php">All batches</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Batch</th><th>Crop</th><th>Quantity</th><th>QC</th></tr></thead>
                <tbody>
                <?php if (empty($s['recent_batches'])): ?>
                    <tr><td colspan="4" class="empty-state">No batches yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($s['recent_batches'] as $b): ?>
                    <tr>
                        <td><a href="batch_details.php?id=<?= urlencode($b['id']) ?>"><?= e($b['id']) ?></a></td>
                        <td><?= e($b['crop']) ?></td>
                        <td><?= e($b['quantity']) ?></td>
                        <td><span class="status-badge <?= batchQcClass($b['qc_status']) ?>"><?= e($b['qc_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

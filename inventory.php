<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/inventory_data.php';
require_once __DIR__ . '/includes/batch_data.php';

$items = getAllInventory();

// Opened from a batch with ?batch=HB001.
$batchFilter = trim($_GET['batch'] ?? '');

if ($batchFilter !== '') {
    $items = array_values(array_filter($items, function ($item) use ($batchFilter) {
        return $item['batch_id'] === $batchFilter;
    }));
}

// Show the "Add to inventory" button only when it makes sense.
$batch = $batchFilter !== '' ? findBatchById($batchFilter) : null;
$canAddToInventory = $batch && $batch['qc_status'] === 'Approved' && !findInventoryByBatch($batchFilter);

$successMessages = [
    'created' => 'Batch added to inventory.',
    'updated' => 'Inventory updated successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Inventory';
$pageSubtitle = count($items) . ' stock records';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?>
    <div class="flash-message flash-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($batch): ?>
    <div class="card details-section">
        <div class="card-header">
            <div>
                <h3>Batch <?= e($batch['id']) ?> — <?= e($batch['crop']) ?></h3>
                <p class="card-subtitle">
                    QC: <?= e($batch['qc_status']) ?> · Inventory: <?= e($batch['inventory_status']) ?>
                </p>
            </div>
            <div class="toolbar-right">
                <a class="btn btn-light" href="inventory.php">All stock</a>
                <?php if ($canAddToInventory): ?>
                    <form method="POST" action="inventory_add.php">
                        <input type="hidden" name="batch_id" value="<?= e($batch['id']) ?>">
                        <button type="submit" class="btn btn-primary">Add to inventory</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table id="inventoryTable">
        <thead>
            <tr>
                <th>Inventory ID</th>
                <th>Batch</th>
                <th>Crop</th>
                <th>Total (ton)</th>
                <th>Available</th>
                <th>Reserved</th>
                <th>Location</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="9" class="empty-state">No stock records yet. Approved batches appear here once added.</td></tr>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
            <tr>
                <td><strong><?= e($item['id']) ?></strong></td>
                <td><a href="batch_details.php?id=<?= urlencode($item['batch_id']) ?>"><?= e($item['batch_id']) ?></a></td>
                <td><?= e($item['crop']) ?></td>
                <td><?= e(number_format((float) $item['total'], 2)) ?></td>
                <td><?= e(number_format((float) $item['available'], 2)) ?></td>
                <td><?= e(number_format((float) $item['reserved'], 2)) ?></td>
                <td><?= e($item['location']) ?></td>
                <td><span class="status-badge <?= inventoryStatusClass($item['status']) ?>"><?= e($item['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link edit" href="inventory_update.php?id=<?= urlencode($item['id']) ?>">Update</a>
                        <a class="action-link view" href="inventory_details.php?id=<?= urlencode($item['id']) ?>">View</a>
                        <a class="action-link" href="market_orders.php?inventory=<?= urlencode($item['id']) ?>">New order</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/cold_store_data.php';

$id = trim($_GET['id'] ?? '');
$store = $id !== '' ? findColdStoreById($id) : null;

if (!$store) {
    redirect('cold_stores.php');
}

$readings = coldReadingHistory($id, 20);
$stock = coldStoreStock($id);

$successMessages = ['reading' => 'Temperature reading saved.'];
$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = $store['name'];
$pageSubtitle = $store['id'] . ' · ' . $store['location'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?><div class="flash-message flash-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="flash-message flash-error"><?= e($error) ?></div><?php endif; ?>

<div class="details-top-actions">
    <a class="btn btn-light" href="cold_stores.php">← Back</a>
    <button type="button" class="btn btn-primary" data-modal-open="readingModal">+ Add temperature reading</button>
</div>

<div class="card details-section">
    <h3>Store information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Location</span><span><?= e($store['location']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Safe range</span>
            <span><?= e(number_format((float) $store['min_temp_c'], 1)) ?> to <?= e(number_format((float) $store['max_temp_c'], 1)) ?> °C</span></div>
        <div class="detail-item"><span class="detail-label">Capacity</span><span><?= e(number_format((float) $store['capacity_ton'], 2)) ?> ton</span></div>
        <div class="detail-item"><span class="detail-label">Stored now</span><span><?= e(number_format((float) $store['stored_ton'], 2)) ?> ton (<?= (int) $store['used_percent'] ?>%)</span></div>
        <div class="detail-item"><span class="detail-label">Manager</span><span><?= e($store['manager'] ?? '—') ?></span></div>
        <div class="detail-item"><span class="detail-label">Latest temperature</span>
            <span>
                <?= $store['latest_c'] !== null ? e(number_format((float) $store['latest_c'], 1)) . ' °C' : 'No reading yet' ?>
                <?php if ($store['temp_ok'] !== null): ?>
                    <span class="status-badge <?= $store['temp_ok'] ? 'status-success' : 'status-danger' ?>"><?= $store['temp_ok'] ? 'In range' : 'Out of range' ?></span>
                <?php endif; ?>
            </span>
        </div>
    </div>
</div>

<div class="card details-section">
    <h3>Stock kept here</h3>
    <?php if (empty($stock)): ?>
        <p class="empty-state">No stock is kept in this store. Assign stock from the inventory page.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Stock ID</th><th>Batch</th><th>Crop</th><th>Total (ton)</th></tr></thead>
                <tbody>
                <?php foreach ($stock as $row): ?>
                    <tr>
                        <td><a href="inventory_details.php?id=<?= urlencode($row['id']) ?>"><?= e($row['id']) ?></a></td>
                        <td><?= e($row['batch_id']) ?></td>
                        <td><?= e($row['crop']) ?></td>
                        <td><?= e(number_format((float) $row['total'], 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Temperature history</h3>
    <?php if (empty($readings)): ?>
        <p class="empty-state">No readings yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Time</th><th>Temperature</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($readings as $r):
                    $t = (float) $r['temperature_c'];
                    $inRange = $t >= (float) $store['min_temp_c'] && $t <= (float) $store['max_temp_c']; ?>
                    <tr>
                        <td><?= e($r['recorded_at']) ?></td>
                        <td><strong><?= e(number_format($t, 1)) ?> °C</strong></td>
                        <td><span class="status-badge <?= $inRange ? 'status-success' : 'status-danger' ?>"><?= $inRange ? 'In range' : 'Out of range' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add reading modal -->
<div class="modal-overlay" id="readingModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>Add temperature reading</h2>
                <p class="muted-text">Safe range <?= e($store['min_temp_c']) ?> to <?= e($store['max_temp_c']) ?> °C</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="cold_reading_add.php">
            <input type="hidden" name="cold_store_id" value="<?= e($id) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Temperature (°C)</label>
                    <input type="number" name="temperature_c" step="0.1" min="-40" max="30" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save reading</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

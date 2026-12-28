<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/cold_store_data.php';

$stores = getAllColdStores();
$alerts = array_filter($stores, function ($s) { return $s['temp_ok'] === false; });

$successMessages = [
    'added' => 'Cold store added.',
    'reading' => 'Temperature reading saved.',
];
$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Cold Storage';
$pageSubtitle = count($stores) . ' cold stores' . (count($alerts) ? ' · ' . count($alerts) . ' out of range' : '');

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?><div class="flash-message flash-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="flash-message flash-error"><?= e($error) ?></div><?php endif; ?>

<?php if (!empty($alerts)): ?>
    <div class="dashboard-alert inventory-alert">
        <span class="inventory-alert-icon"><?= icon('thermo', 18) ?></span>
        <span><strong><?= count($alerts) ?></strong> cold store(s) have a temperature outside their safe range.
            Check the readings below.</span>
    </div>
<?php endif; ?>

<div class="page-toolbar">
    <p class="muted-text">Keep crops at the temperature they need, from harvest to sale.</p>
    <button type="button" class="btn btn-primary" data-modal-open="addColdStoreModal">+ Add cold store</button>
</div>

<div class="cold-grid">
    <?php if (empty($stores)): ?>
        <p class="empty-state">No cold stores yet.</p>
    <?php endif; ?>

    <?php foreach ($stores as $s): ?>
        <a class="card cold-card" href="cold_store_details.php?id=<?= urlencode($s['id']) ?>">
            <div class="card-header">
                <div>
                    <h3><?= e($s['name']) ?></h3>
                    <p class="card-subtitle"><?= e($s['location']) ?> · <?= e($s['id']) ?></p>
                </div>
                <span class="status-badge <?= coldStatusClass($s['status']) ?>"><?= e(ucfirst($s['status'])) ?></span>
            </div>

            <div class="cold-temp <?= $s['temp_ok'] === false ? 'is-alert' : ($s['temp_ok'] ? 'is-ok' : '') ?>">
                <span class="cold-temp-icon"><?= icon('snow', 22) ?></span>
                <div>
                    <strong><?= $s['latest_c'] !== null ? e(number_format((float) $s['latest_c'], 1)) . ' °C' : 'No reading' ?></strong>
                    <small>Safe range <?= e(number_format((float) $s['min_temp_c'], 1)) ?> to <?= e(number_format((float) $s['max_temp_c'], 1)) ?> °C</small>
                </div>
                <?php if ($s['temp_ok'] !== null): ?>
                    <span class="status-badge <?= $s['temp_ok'] ? 'status-success' : 'status-danger' ?>">
                        <?= $s['temp_ok'] ? 'In range' : 'Out of range' ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="cold-capacity">
                <div class="cold-capacity-row">
                    <span>Capacity used</span>
                    <strong><?= e(number_format((float) $s['stored_ton'], 2)) ?> / <?= e(number_format((float) $s['capacity_ton'], 0)) ?> ton</strong>
                </div>
                <div class="cold-bar"><span class="<?= $s['near_full'] ? 'is-full' : '' ?>" style="width: <?= (int) $s['used_percent'] ?>%"></span></div>
                <?php if ($s['near_full']): ?><small class="status-warning-text">Nearly full</small><?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<!-- Add cold store modal -->
<div class="modal-overlay" id="addColdStoreModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>Add cold store</h2>
                <p class="muted-text">A store keeps stock within its safe temperature range.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="cold_store_add.php">
            <div class="modal-body">
                <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
                <div class="form-group"><label for="coldLocation">Location</label><input type="text" id="coldLocation" name="location" list="districtNames" placeholder="e.g. Tejgaon, Dhaka" required>
                    <small class="form-help">End with the district name, so it shows on the map.</small>
                    <?= districtDatalist('districtNames') ?></div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Capacity (ton)</label><input type="number" name="capacity_ton" step="0.01" min="0.01" required></div>
                    <div class="form-group"><label>Manager <small>(optional)</small></label><input type="text" name="manager"></div>
                    <div class="form-group"><label>Minimum (°C)</label><input type="number" name="min_temp_c" step="0.1" min="-40" max="30" required></div>
                    <div class="form-group"><label>Maximum (°C)</label><input type="number" name="max_temp_c" step="0.1" min="-40" max="30" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Add cold store</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

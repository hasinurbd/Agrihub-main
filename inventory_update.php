<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/inventory_data.php';
require_once __DIR__ . '/includes/cold_store_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$item = $id !== '' ? findInventoryById($id) : null;

if (!$item) {
    redirect('inventory.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($data, $error) = validateInventoryUpdate($_POST, $item);

    if ($error === '') {
        if (saveInventoryUpdate($id, $data)) {
            redirect('inventory.php?success=updated');
        }
        $error = 'Unable to update inventory. Please try again.';
    }

    $values = $_POST;
} else {
    $values = [
        'available' => $item['available'],
        'reserved'  => $item['reserved'],
        'location'  => $item['location'],
        'threshold' => $item['threshold'],
        'cold_store_id' => $item['cold_store_id'] ?? '',
    ];
}
$coldStores = getAllColdStores();

$pageTitle = 'Update Inventory';
$pageSubtitle = $item['id'] . ' — ' . $item['crop'] . ' (total ' . $item['total'] . ' ton)';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="inventory_update.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <div class="form-grid-2">
            <div class="form-group">
                <label>Available (ton)</label>
                <input type="number" name="available" step="0.01" min="0" value="<?= e($values['available']) ?>" required>
            </div>
            <div class="form-group">
                <label>Reserved (ton)</label>
                <input type="number" name="reserved" step="0.01" min="0" value="<?= e($values['reserved']) ?>" required>
            </div>
            <div class="form-group">
                <label>Warehouse / location</label>
                <input type="text" name="location" value="<?= e($values['location']) ?>" required>
            </div>
            <div class="form-group">
                <label>Kept in cold store</label>
                <select name="cold_store_id">
                    <option value="">Not in a cold store (ambient)</option>
                    <?php foreach ($coldStores as $cs): ?>
                        <option value="<?= e($cs['id']) ?>" <?= ($values['cold_store_id'] ?? '') === $cs['id'] ? 'selected' : '' ?>>
                            <?= e($cs['name']) ?> (<?= e($cs['min_temp_c']) ?> to <?= e($cs['max_temp_c']) ?> °C)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Low-stock threshold (ton)</label>
                <input type="number" name="threshold" step="0.01" min="0" value="<?= e($values['threshold']) ?>" required>
            </div>
        </div>

        <p class="form-help">Available + reserved cannot be more than the total stock (<?= e($item['total']) ?> ton).</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="inventory.php">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

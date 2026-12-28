<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/batch_data.php';
require_once __DIR__ . '/includes/crop_data.php';

$batches = getAllBatches();
$crops = getAllCrops();

// Crops page links here with ?crop=C001 to show one crop's batches.
$cropFilter = trim($_GET['crop'] ?? '');

if ($cropFilter !== '') {
    $batches = array_values(array_filter($batches, function ($batch) use ($cropFilter) {
        return $batch['crop_id'] === $cropFilter;
    }));
}

$successMessages = ['added' => 'Harvest batch registered successfully.'];
$errorMessages = [];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Harvest Batches';
$pageSubtitle = count($batches) . ' batches' . ($cropFilter !== '' ? ' for ' . $cropFilter : '');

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
        <input type="text" id="batchSearch" placeholder="Search batch, crop or farmer">
    </div>

    <div class="toolbar-right">
        <?php if ($cropFilter !== ''): ?>
            <a class="btn btn-light" href="harvest_batches.php">Clear filter</a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-modal-open="addBatchModal">
            + Register Batch
        </button>
    </div>

</div>

<div class="table-responsive">
    <table id="batchTable">
        <thead>
            <tr>
                <th>Batch ID</th>
                <th>Crop</th>
                <th>Farmer</th>
                <th>Harvest date</th>
                <th>Quantity</th>
                <th>QC status</th>
                <th>Location</th>
                <th>Inventory</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (empty($batches)): ?>
            <tr><td colspan="9" class="empty-state">No harvest batches found.</td></tr>
        <?php endif; ?>

        <?php foreach ($batches as $batch): ?>
            <tr>
                <td><strong><?= e($batch['id']) ?></strong></td>
                <td><a class="table-id-link" href="crop_details.php?id=<?= urlencode($batch['crop_id']) ?>"><?= e($batch['crop']) ?></a></td>
                <td><a href="farmer_details.php?id=<?= urlencode($batch['farmer_id']) ?>"><?= e($batch['farmer']) ?></a></td>
                <td><?= e($batch['harvest_date']) ?></td>
                <td><?= e($batch['quantity']) ?></td>
                <td><span class="status-badge <?= batchQcClass($batch['qc_status']) ?>"><?= e($batch['qc_status']) ?></span></td>
                <td><?= e($batch['location']) ?></td>
                <td><span class="status-badge <?= batchInventoryClass($batch['inventory_status']) ?>"><?= e($batch['inventory_status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="batch_details.php?id=<?= urlencode($batch['id']) ?>">View</a>
                        <a class="action-link" href="quality_checks.php?batch=<?= urlencode($batch['id']) ?>">QC</a>
                        <?php if ($batch['qc_status'] === 'Approved'): ?>
                            <a class="action-link inventory" href="inventory.php?batch=<?= urlencode($batch['id']) ?>">Inventory</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Register batch modal -->
<div class="modal-overlay" id="addBatchModal">
    <div class="app-modal">

        <div class="modal-header">
            <div>
                <h2>Register Harvest Batch</h2>
                <p class="muted-text">Record a harvest from one of the crops.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="batch_add.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Crop</label>
                    <select name="crop_id" required>
                        <option value="">Select crop</option>
                        <?php foreach ($crops as $crop): ?>
                            <option value="<?= e($crop['id']) ?>" <?= $cropFilter === $crop['id'] ? 'selected' : '' ?>>
                                <?= e($crop['id']) ?> — <?= e($crop['name']) ?> — <?= e($crop['farmer']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Harvest date</label>
                        <input type="date" name="harvest_date" required>
                    </div>
                    <div class="form-group">
                        <label>Quantity (ton)</label>
                        <input type="number" name="quantity" step="0.01" min="0.01" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Current location</label>
                    <input type="text" name="location" placeholder="e.g. Dhaka Warehouse" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Register Batch</button>
            </div>
        </form>

    </div>
</div>

<script>
// Search for the batch table.
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("batchSearch");
    const rows = document.querySelectorAll("#batchTable tbody tr");

    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

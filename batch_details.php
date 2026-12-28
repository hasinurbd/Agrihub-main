<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/batch_data.php';
require_once __DIR__ . '/includes/qc_data.php';

$id = trim($_GET['id'] ?? '');
$batch = $id !== '' ? findBatchById($id) : null;

if (!$batch) {
    redirect('harvest_batches.php');
}

$check = findQualityCheckByBatch($id);

$pageTitle = 'Batch: ' . $batch['id'];
$pageSubtitle = $batch['crop'] . ' — ' . $batch['farmer'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-primary" href="batch_pdf.php?id=<?= urlencode($batch['id']) ?>" target="_blank"><?= icon('download', 16) ?> Certificate (PDF)</a>
    <a class="btn btn-light" href="harvest_batches.php">← Back</a>
    <a class="btn btn-primary" href="quality_checks.php?batch=<?= urlencode($batch['id']) ?>">Quality check</a>
    <?php if ($batch['qc_status'] === 'Approved'): ?>
        <a class="btn btn-light" href="inventory.php?batch=<?= urlencode($batch['id']) ?>">Inventory</a>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Batch information</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Batch ID</span>
            <span><?= e($batch['id']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Crop</span>
            <a href="crop_details.php?id=<?= urlencode($batch['crop_id']) ?>"><?= e($batch['crop']) ?></a>
        </div>
        <div class="detail-item">
            <span class="detail-label">Farmer</span>
            <a href="farmer_details.php?id=<?= urlencode($batch['farmer_id']) ?>"><?= e($batch['farmer']) ?></a>
        </div>
        <div class="detail-item">
            <span class="detail-label">Harvest date</span>
            <span><?= e($batch['harvest_date']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Quantity</span>
            <span><?= e($batch['quantity']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Location</span>
            <span><?= e($batch['location']) ?></span>
        </div>
    </div>
</div>

<div class="card details-section">
    <h3>Quality control</h3>
    <p>
        <span class="status-badge <?= batchQcClass($batch['qc_status']) ?>"><?= e($batch['qc_status']) ?></span>
    </p>

    <?php if ($check): ?>
        <div class="detail-grid">
            <div class="detail-item"><span class="detail-label">Check ID</span><span><?= e($check['id']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Inspector</span><span><?= e($check['inspector']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Date</span><span><?= e($check['date']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Grade</span><span><?= e($check['grade']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Moisture</span><span><?= e($check['moisture']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Result</span><span><?= e($check['result']) ?></span></div>
        </div>
    <?php else: ?>
        <p class="muted-text">This batch has not been inspected yet.</p>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Inventory</h3>
    <p>
        <span class="status-badge <?= batchInventoryClass($batch['inventory_status']) ?>">
            <?= e($batch['inventory_status']) ?>
        </span>
    </p>
</div>

<?php
$attachEntityType = 'batch';
$attachEntityId = $batch['id'];
$attachReturn = 'batch_details.php?id=' . urlencode($batch['id']);
require __DIR__ . '/includes/attachments_panel.php';
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

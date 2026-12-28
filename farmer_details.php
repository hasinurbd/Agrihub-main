<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/farmer_data.php';

$id = trim($_GET['id'] ?? '');
$farmer = $id !== '' ? findFarmerById($id) : null;

if (!$farmer) {
    redirect('farmers.php');
}

// Everything linked to this farmer, read from the database.
$crops = $pdo->prepare(
    'SELECT id, name, category AS type, land, status
     FROM crops WHERE farmer_id = ? ORDER BY id'
);
$crops->execute([$id]);
$crops = $crops->fetchAll();

$batches = $pdo->prepare(
    'SELECT hb.id, c.name AS crop, hb.quantity, hb.qc_status
     FROM harvest_batches hb
     INNER JOIN crops c ON c.id = hb.crop_id
     WHERE c.farmer_id = ?
     ORDER BY hb.id'
);
$batches->execute([$id]);
$batches = $batches->fetchAll();

$equipment = $pdo->prepare(
    'SELECT id, equipment, purpose, start_date, end_date, status
     FROM equipment_bookings WHERE farmer_id = ? ORDER BY start_date DESC'
);
$equipment->execute([$id]);
$equipment = $equipment->fetchAll();

$consultations = $pdo->prepare(
    'SELECT id, expert, topic, consultation_date, status
     FROM consultations WHERE farmer_id = ? ORDER BY consultation_date DESC'
);
$consultations->execute([$id]);
$consultations = $consultations->fetchAll();

$pageTitle = 'Farmer: ' . $farmer['name'];
$pageSubtitle = 'Farmer ID: ' . $farmer['id'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['updated'])): ?>
    <div class="flash-message flash-success">Farmer updated successfully.</div>
<?php endif; ?>

<div class="details-top-actions">
    <a class="btn btn-light" href="farmers.php">← Back</a>
    <a class="btn btn-primary" href="farmer_edit.php?id=<?= urlencode($farmer['id']) ?>">Edit farmer</a>
</div>

<div class="card details-section">
    <h3>Farmer information</h3>

    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Farmer ID</span>
            <span><?= e($farmer['id']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Name</span>
            <span><?= e($farmer['name']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Phone</span>
            <span><?= e($farmer['phone']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Email</span>
            <span><?= e($farmer['email'] ?? '—') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Location</span>
            <span><?= e($farmer['location']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Land</span>
            <span><?= e($farmer['land']) ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">NID</span>
            <span><?= e($farmer['nid'] ?? '—') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Joined</span>
            <span><?= e($farmer['joined'] ?? '—') ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status</span>
            <span class="status-badge <?= $farmer['status'] === 'Active' ? 'status-success' : 'status-danger' ?>">
                <?= e($farmer['status']) ?>
            </span>
        </div>
    </div>
</div>

<div class="card details-section">
    <h3>Registered crops</h3>
    <?php if (empty($crops)): ?>
        <p class="empty-state">No crops registered for this farmer.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Crop ID</th><th>Crop</th><th>Type</th><th>Area</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($crops as $crop): ?>
                    <tr>
                        <td><strong><?= e($crop['id']) ?></strong></td>
                        <td><?= e($crop['name']) ?></td>
                        <td><?= e($crop['type']) ?></td>
                        <td><?= e(number_format((float) $crop['land'], 1)) ?> acres</td>
                        <td><span class="status-badge <?= cropStatusClass($crop['status']) ?>"><?= e($crop['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Harvest batches</h3>
    <?php if (empty($batches)): ?>
        <p class="empty-state">No harvest batches yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Batch ID</th><th>Crop</th><th>Quantity (ton)</th><th>QC status</th></tr></thead>
                <tbody>
                <?php foreach ($batches as $batch): ?>
                    <tr>
                        <td><strong><?= e($batch['id']) ?></strong></td>
                        <td><?= e($batch['crop']) ?></td>
                        <td><?= e($batch['quantity']) ?></td>
                        <td><span class="status-badge"><?= e($batch['qc_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Equipment bookings</h3>
    <?php if (empty($equipment)): ?>
        <p class="empty-state">No equipment bookings.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Booking</th><th>Equipment</th><th>Purpose</th><th>Dates</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($equipment as $item): ?>
                    <tr>
                        <td><strong><?= e($item['id']) ?></strong></td>
                        <td><?= e($item['equipment']) ?></td>
                        <td><?= e($item['purpose']) ?></td>
                        <td><?= e($item['start_date']) ?> → <?= e($item['end_date']) ?></td>
                        <td><span class="status-badge"><?= e($item['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Consultations</h3>
    <?php if (empty($consultations)): ?>
        <p class="empty-state">No consultations booked.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>ID</th><th>Expert</th><th>Topic</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($consultations as $item): ?>
                    <tr>
                        <td><strong><?= e($item['id']) ?></strong></td>
                        <td><?= e($item['expert']) ?></td>
                        <td><?= e($item['topic']) ?></td>
                        <td><?= e($item['consultation_date']) ?></td>
                        <td><span class="status-badge"><?= e($item['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
$attachEntityType = 'farmer';
$attachEntityId = $farmer['id'];
$attachReturn = 'farmer_details.php?id=' . urlencode($farmer['id']);
require __DIR__ . '/includes/attachments_panel.php';
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/qc_data.php';

$checks = getAllQualityChecks();

// Opened from a batch with ?batch=HB001.
$batchId = trim($_GET['batch'] ?? '');
$batch = $batchId !== '' ? findBatchById($batchId) : null;
$check = $batch ? findQualityCheckByBatch($batchId) : null;

$successMessages = ['added' => 'Quality check saved and batch status updated.'];
$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Quality Checks';
$pageSubtitle = count($checks) . ' inspections';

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
                    <?= e($batch['farmer']) ?> · <?= e($batch['quantity']) ?> · harvested <?= e($batch['harvest_date']) ?>
                </p>
            </div>
            <div class="toolbar-right">
                <a class="btn btn-light" href="batch_details.php?id=<?= urlencode($batch['id']) ?>">View batch</a>
                <a class="btn btn-light" href="quality_checks.php">All checks</a>
                <?php if (!$check): ?>
                    <button type="button" class="btn btn-primary" data-modal-open="performQcModal">Perform QC</button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($check): ?>
            <div class="detail-grid">
                <div class="detail-item"><span class="detail-label">Check ID</span><span><?= e($check['id']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Inspector</span><span><?= e($check['inspector']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Date</span><span><?= e($check['date']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Grade</span><span><?= e($check['grade']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Moisture</span><span><?= e($check['moisture']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Result</span>
                    <span class="status-badge <?= $check['result'] === 'Approved' ? 'status-success' : 'status-danger' ?>">
                        <?= e($check['result']) ?>
                    </span>
                </div>
            </div>
        <?php else: ?>
            <p class="muted-text">This batch has not been inspected yet.</p>
        <?php endif; ?>
    </div>

    <?php if (!$check): ?>
    <div class="modal-overlay" id="performQcModal">
        <div class="app-modal">
            <div class="modal-header">
                <div>
                    <h2>Perform quality check</h2>
                    <p class="muted-text">Batch <?= e($batch['id']) ?></p>
                </div>
                <button type="button" class="modal-close" data-modal-close>×</button>
            </div>

            <form method="POST" action="qc_add.php">
                <div class="modal-body">
                    <?php require __DIR__ . '/includes/qc_form.php'; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save check</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
<?php endif; ?>

<div class="table-responsive">
    <table id="qcTable">
        <thead>
            <tr>
                <th>QC ID</th>
                <th>Batch</th>
                <th>Crop</th>
                <th>Inspector</th>
                <th>Date</th>
                <th>Grade</th>
                <th>Moisture</th>
                <th>Result</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($checks)): ?>
            <tr><td colspan="9" class="empty-state">No quality checks yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($checks as $item): ?>
            <tr>
                <td><strong><?= e($item['id']) ?></strong></td>
                <td><a href="quality_checks.php?batch=<?= urlencode($item['batch_id']) ?>"><?= e($item['batch_id']) ?></a></td>
                <td><?= e($item['crop']) ?></td>
                <td><?= e($item['inspector']) ?></td>
                <td><?= e($item['date']) ?></td>
                <td><?= e($item['grade']) ?></td>
                <td><?= e($item['moisture']) ?></td>
                <td>
                    <span class="status-badge <?= $item['result'] === 'Approved' ? 'status-success' : 'status-danger' ?>">
                        <?= e($item['result']) ?>
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="quality_checks.php?batch=<?= urlencode($item['batch_id']) ?>">View</a>
                        <?php if ($item['result'] === 'Approved'): ?>
                            <a class="action-link inventory" href="inventory.php?batch=<?= urlencode($item['batch_id']) ?>">Inventory</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

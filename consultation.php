<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/consultation_data.php';
require_once __DIR__ . '/includes/farmer_data.php';

$consultations = getAllConsultations();
$farmers = array_filter(getAllFarmers(), function ($f) { return $f['status'] === 'Active'; });

$successMessages = [
    'added'     => 'Consultation scheduled successfully.',
    'updated'   => 'Consultation updated successfully.',
    'cancelled' => 'Consultation cancelled.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Consultations';
$pageSubtitle = count($consultations) . ' consultations';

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
        <input type="text" id="consultationSearch" placeholder="Search farmer, expert or topic">
    </div>
    <button type="button" class="btn btn-primary" data-modal-open="consultationModal">+ Schedule Consultation</button>
</div>

<div class="table-responsive">
    <table id="consultationTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Farmer</th>
                <th>Expert</th>
                <th>Topic</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($consultations)): ?>
            <tr><td colspan="7" class="empty-state">No consultations yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($consultations as $c): ?>
            <tr>
                <td><strong><?= e($c['id']) ?></strong></td>
                <td><a href="farmer_details.php?id=<?= urlencode($c['farmer_id']) ?>"><?= e($c['farmer']) ?></a></td>
                <td><?= e($c['expert']) ?></td>
                <td><?= e($c['topic']) ?></td>
                <td><?= e($c['date']) ?></td>
                <td><span class="status-badge <?= consultationStatusClass($c['status']) ?>"><?= e($c['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="consultation_details.php?id=<?= urlencode($c['id']) ?>">View</a>
                        <?php if (!in_array($c['status'], ['Completed', 'Cancelled'], true)): ?>
                            <a class="action-link edit" href="consultation_update.php?id=<?= urlencode($c['id']) ?>">Update</a>
                            <a class="action-link delete" href="consultation_cancel.php?id=<?= urlencode($c['id']) ?>"
                               data-confirm="Cancel consultation <?= e($c['id']) ?>?">Cancel</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Schedule consultation modal -->
<div class="modal-overlay" id="consultationModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>Schedule Consultation</h2>
                <p class="muted-text">Book an expert for an active farmer.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="consultation_add.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Farmer</label>
                    <select name="farmer_id" required>
                        <option value="">Select farmer</option>
                        <?php foreach ($farmers as $farmer): ?>
                            <option value="<?= e($farmer['id']) ?>"><?= e($farmer['name']) ?> (<?= e($farmer['id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Expert</label>
                    <select name="expert" required>
                        <option value="">Select expert</option>
                        <?php foreach (consultationExperts() as $expert): ?>
                            <option value="<?= e($expert) ?>"><?= e($expert) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Topic</label>
                    <input type="text" name="topic" placeholder="e.g. Pest control for Boro rice" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Schedule</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("consultationSearch");
    const rows = document.querySelectorAll("#consultationTable tbody tr");
    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

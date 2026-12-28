<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/equipment_data.php';
require_once __DIR__ . '/includes/farmer_data.php';

$bookings = getAllEquipmentBookings();
$farmers = array_filter(getAllFarmers(), function ($f) { return $f['status'] === 'Active'; });

$successMessages = [
    'added'     => 'Equipment booked successfully.',
    'updated'   => 'Booking updated successfully.',
    'cancelled' => 'Booking cancelled.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Equipment Booking';
$pageSubtitle = count($bookings) . ' bookings';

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
        <input type="text" id="equipmentSearch" placeholder="Search booking, equipment or farmer">
    </div>
    <button type="button" class="btn btn-primary" data-modal-open="equipmentModal">+ New Booking</button>
</div>

<div class="table-responsive">
    <table id="equipmentTable">
        <thead>
            <tr>
                <th>Booking ID</th>
                <th>Equipment</th>
                <th>Purpose</th>
                <th>Farmer</th>
                <th>Start</th>
                <th>End</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($bookings)): ?>
            <tr><td colspan="8" class="empty-state">No bookings yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><strong><?= e($b['id']) ?></strong></td>
                <td><?= e($b['equipment']) ?></td>
                <td><?= e($b['purpose']) ?></td>
                <td><a href="farmer_details.php?id=<?= urlencode($b['farmer_id']) ?>"><?= e($b['farmer']) ?></a></td>
                <td><?= e($b['start_date']) ?></td>
                <td><?= e($b['end_date']) ?></td>
                <td><span class="status-badge <?= equipmentStatusClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="equipment_details.php?id=<?= urlencode($b['id']) ?>">View</a>
                        <?php if (!in_array($b['status'], ['Returned', 'Cancelled'], true)): ?>
                            <a class="action-link edit" href="equipment_update.php?id=<?= urlencode($b['id']) ?>">Update</a>
                            <a class="action-link delete" href="equipment_cancel.php?id=<?= urlencode($b['id']) ?>"
                               data-confirm="Cancel booking <?= e($b['id']) ?>?">Cancel</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- New booking modal -->
<div class="modal-overlay" id="equipmentModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>New Equipment Booking</h2>
                <p class="muted-text">Only active farmers can book equipment.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="equipment_add.php">
            <div class="modal-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Equipment</label>
                        <select name="equipment" required>
                            <option value="">Select equipment</option>
                            <?php foreach (equipmentList() as $item): ?>
                                <option value="<?= e($item) ?>"><?= e($item) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Purpose</label>
                        <select name="purpose" required>
                            <option value="">Select purpose</option>
                            <?php foreach (equipmentPurposes() as $item): ?>
                                <option value="<?= e($item) ?>"><?= e($item) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Farmer</label>
                    <select name="farmer_id" required>
                        <option value="">Select farmer</option>
                        <?php foreach ($farmers as $farmer): ?>
                            <option value="<?= e($farmer['id']) ?>"><?= e($farmer['name']) ?> (<?= e($farmer['id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Start date</label>
                        <input type="date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>End date</label>
                        <input type="date" name="end_date" required>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Book Equipment</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("equipmentSearch");
    const rows = document.querySelectorAll("#equipmentTable tbody tr");
    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

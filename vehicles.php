<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/vehicle_data.php';

$vehicles = getAllVehicles();

$successMessages = [
    'added'   => 'Vehicle registered successfully.',
    'updated' => 'Vehicle updated successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Vehicles';
$pageSubtitle = count($vehicles) . ' vehicles';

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
        <input type="text" id="vehicleSearch" placeholder="Search registration, driver or type">
    </div>
    <button type="button" class="btn btn-primary" data-modal-open="addVehicleModal">+ Add Vehicle</button>
</div>

<div class="table-responsive">
    <table id="vehicleTable">
        <thead>
            <tr>
                <th>Vehicle ID</th>
                <th>Registration</th>
                <th>Type</th>
                <th>Capacity</th>
                <th>Driver</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($vehicles)): ?>
            <tr><td colspan="7" class="empty-state">No vehicles registered.</td></tr>
        <?php endif; ?>

        <?php foreach ($vehicles as $vehicle): ?>
            <tr>
                <td><strong><?= e($vehicle['id']) ?></strong></td>
                <td><?= e($vehicle['registration']) ?></td>
                <td><?= e($vehicle['type']) ?></td>
                <td><?= e(rtrim(rtrim(number_format((float) $vehicle['capacity'], 2), '0'), '.')) ?> ton</td>
                <td>
                    <?= e($vehicle['driver']) ?>
                    <?php if (!empty($vehicle['phone'])): ?>
                        <small class="vehicle-driver-phone"><?= e($vehicle['phone']) ?></small>
                    <?php endif; ?>
                </td>
                <td><span class="status-badge <?= vehicleStatusClass($vehicle['status']) ?>"><?= e($vehicle['status']) ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="vehicle_details.php?id=<?= urlencode($vehicle['id']) ?>">View</a>
                        <a class="action-link edit" href="vehicle_edit.php?id=<?= urlencode($vehicle['id']) ?>">Edit</a>
                        <a class="action-link" href="iot_telematics.php?vehicle=<?= urlencode($vehicle['id']) ?>">IoT</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add vehicle modal -->
<div class="modal-overlay" id="addVehicleModal">
    <div class="app-modal">
        <div class="modal-header">
            <div>
                <h2>Add Vehicle</h2>
                <p class="muted-text">Register a delivery vehicle.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="vehicle_add.php">
            <div class="modal-body">
                <?php $values = ['status' => 'Available']; $isEdit = false; require __DIR__ . '/includes/vehicle_form.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Add Vehicle</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("vehicleSearch");
    const rows = document.querySelectorAll("#vehicleTable tbody tr");
    input.addEventListener("input", function () {
        const search = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

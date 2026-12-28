<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/crop_data.php';
require_once __DIR__ . '/includes/farmer_data.php';

$crops = getAllCrops();
$farmers = getAllFarmers();
$types = cropTypes();
$statuses = cropStatuses();

// Messages come back in the URL after a form is submitted.
$successMessages = [
    'added'   => 'Crop registered successfully.',
    'updated' => 'Crop updated successfully.',
    'deleted' => 'Crop deleted successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Crop Management';
$pageSubtitle = count($crops) . ' registered crops';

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
        <input type="text" id="cropSearch" placeholder="Search by name, ID or farmer">
    </div>

    <div class="toolbar-right">
        <div class="filter-buttons">
            <button type="button" class="filter-btn active" data-status="all">All</button>
            <button type="button" class="filter-btn" data-status="growing">Growing</button>
            <button type="button" class="filter-btn" data-status="harvested">Harvested</button>
            <button type="button" class="filter-btn" data-status="pending">Pending</button>
        </div>

        <button type="button" class="btn btn-primary" data-modal-open="registerCropModal">
            + Register Crop
        </button>
    </div>

</div>

<div class="table-responsive">
    <table id="cropsTable">
        <thead>
            <tr>
                <th>Crop ID</th>
                <th>Name</th>
                <th>Type</th>
                <th>Farmer</th>
                <th>Area</th>
                <th>Planting</th>
                <th>Harvest</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (empty($crops)): ?>
            <tr>
                <td colspan="9" class="empty-state">No crops found.</td>
            </tr>
        <?php endif; ?>

        <?php foreach ($crops as $crop): ?>
            <tr data-status="<?= e(strtolower($crop['status'])) ?>">
                <td><strong><?= e($crop['id']) ?></strong></td>
                <td><?= e($crop['name']) ?></td>
                <td><?= e($crop['type']) ?></td>
                <td>
                    <a class="table-id-link" href="farmer_details.php?id=<?= urlencode($crop['farmer_id']) ?>">
                        <?= e($crop['farmer']) ?>
                    </a>
                </td>
                <td><?= e($crop['area']) ?></td>
                <td><?= e($crop['planting_date']) ?></td>
                <td><?= e($crop['harvest_date']) ?></td>
                <td>
                    <span class="status-badge <?= cropStatusClass($crop['status']) ?>">
                        <?= e($crop['status']) ?>
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="crop_details.php?id=<?= urlencode($crop['id']) ?>">View</a>
                        <a class="action-link edit" href="crop_edit.php?id=<?= urlencode($crop['id']) ?>">Edit</a>
                        <a class="action-link delete" href="crop_delete.php?id=<?= urlencode($crop['id']) ?>"
                           data-confirm="Delete <?= e($crop['name']) ?>?">Delete</a>
                        <a class="action-link batches" href="harvest_batches.php?crop=<?= urlencode($crop['id']) ?>">Batches</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Register crop modal -->
<div class="modal-overlay" id="registerCropModal">
    <div class="app-modal">

        <div class="modal-header">
            <div>
                <h2>Register Crop</h2>
                <p class="muted-text">Add a crop to a registered farmer.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="crop_add.php">
            <div class="modal-body">
                <?php $values = []; require __DIR__ . '/includes/crop_form.php'; ?>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Register Crop</button>
            </div>
        </form>

    </div>
</div>

<script>
// Search and status filter for the crops table.
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("cropSearch");
    const rows = document.querySelectorAll("#cropsTable tbody tr[data-status]");
    const buttons = document.querySelectorAll(".filter-btn");
    let activeStatus = "all";

    function applyFilters() {
        const search = searchInput.value.toLowerCase().trim();

        rows.forEach(function (row) {
            const matchesSearch = row.innerText.toLowerCase().includes(search);
            const matchesStatus = activeStatus === "all" || row.dataset.status === activeStatus;
            row.style.display = matchesSearch && matchesStatus ? "" : "none";
        });
    }

    searchInput.addEventListener("input", applyFilters);

    buttons.forEach(function (button) {
        button.addEventListener("click", function () {
            buttons.forEach(function (item) { item.classList.remove("active"); });
            button.classList.add("active");
            activeStatus = button.dataset.status;
            applyFilters();
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

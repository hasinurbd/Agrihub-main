<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/farmer_data.php';

$farmers = getAllFarmers();

$successMessages = [
    'added'   => 'Farmer registered successfully.',
    'updated' => 'Farmer updated successfully.',
    'deleted' => 'Farmer deleted successfully.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Farmers';
$pageSubtitle = count($farmers) . ' registered farmers';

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
        <input type="text" id="farmerSearch" placeholder="Search by name, ID or location">
    </div>

    <button type="button" class="btn btn-primary" data-modal-open="addFarmerModal">
        + Add Farmer
    </button>

</div>

<div class="table-responsive">
    <table id="farmersTable">
        <thead>
            <tr>
                <th>Farmer ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Location</th>
                <th>Land</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (empty($farmers)): ?>
            <tr>
                <td colspan="7" class="empty-state">No farmers found.</td>
            </tr>
        <?php endif; ?>

        <?php foreach ($farmers as $farmer): ?>
            <tr>
                <td><strong><?= e($farmer['id']) ?></strong></td>
                <td><?= e($farmer['name']) ?></td>
                <td><?= e($farmer['phone']) ?></td>
                <td><?= e($farmer['location']) ?></td>
                <td><?= e($farmer['land']) ?></td>
                <td>
                    <span class="status-badge <?= $farmer['status'] === 'Active' ? 'status-success' : 'status-danger' ?>">
                        <?= e($farmer['status']) ?>
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a class="action-link view" href="farmer_details.php?id=<?= urlencode($farmer['id']) ?>">View</a>
                        <a class="action-link edit" href="farmer_edit.php?id=<?= urlencode($farmer['id']) ?>">Edit</a>
                        <a class="action-link delete" href="farmer_delete.php?id=<?= urlencode($farmer['id']) ?>"
                           data-confirm="Delete <?= e($farmer['name']) ?>?">Delete</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add farmer modal -->
<div class="modal-overlay" id="addFarmerModal">
    <div class="app-modal">

        <div class="modal-header">
            <div>
                <h2>Add Farmer</h2>
                <p class="muted-text">Register a new farmer.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>

        <form method="POST" action="farmer_add.php">
            <div class="modal-body">
                <?php $values = []; $isEdit = false; require __DIR__ . '/includes/farmer_form.php'; ?>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Add Farmer</button>
            </div>
        </form>

    </div>
</div>

<script>
// Search for the farmers table.
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("farmerSearch");
    const rows = document.querySelectorAll("#farmersTable tbody tr");

    searchInput.addEventListener("input", function () {
        const search = searchInput.value.toLowerCase().trim();

        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(search) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

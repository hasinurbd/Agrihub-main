<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/vehicle_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$vehicle = $id !== '' ? findVehicleById($id) : null;

if (!$vehicle) {
    redirect('vehicles.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($data, $error) = validateVehicle($_POST);

    if ($error === '') {
        if (saveVehicle($id, $data)) {
            redirect('vehicles.php?success=updated');
        }
        $error = 'Unable to update the vehicle. This registration number may already exist.';
    }

    $values = $_POST;
} else {
    $values = $vehicle;
}

$isEdit = true;

$pageTitle = 'Edit Vehicle';
$pageSubtitle = $vehicle['id'] . ' — ' . $vehicle['registration'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="vehicle_edit.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <?php require __DIR__ . '/includes/vehicle_form.php'; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="vehicle_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

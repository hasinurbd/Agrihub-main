<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/crop_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$crop = $id !== '' ? findCropById($id) : null;

if (!$crop) {
    redirect('crops.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($data, $error) = validateCrop($_POST);

    if ($error === '') {
        if (saveCrop($id, $data)) {
            redirect('crop_details.php?id=' . urlencode($id) . '&updated=1');
        }
        $error = 'Unable to update the crop. Please try again.';
    }

    // Keep what the user typed when validation fails.
    $values = $_POST;
} else {
    $values = cropToFormValues($crop);
}

$types = cropTypes();
$statuses = cropStatuses();
$farmers = getAllFarmers();

$pageTitle = 'Edit Crop';
$pageSubtitle = $crop['id'] . ' — ' . $crop['name'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">

    <form method="POST" action="crop_edit.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <?php require __DIR__ . '/includes/crop_form.php'; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="crop_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

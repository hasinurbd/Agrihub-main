<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/farmer_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$farmer = $id !== '' ? findFarmerById($id) : null;

if (!$farmer) {
    redirect('farmers.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($data, $error) = validateFarmer($_POST, true);

    if ($error === '') {
        if (saveFarmer($id, $data)) {
            redirect('farmer_details.php?id=' . urlencode($id) . '&updated=1');
        }
        $error = 'Unable to update the farmer. Email or NID may already be in use.';
    }

    // Keep what the user typed when validation fails.
    $values = $_POST;
} else {
    $values = farmerToFormValues($farmer);
}

$isEdit = true;

$pageTitle = 'Edit Farmer';
$pageSubtitle = $farmer['id'] . ' — ' . $farmer['name'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">

    <form method="POST" action="farmer_edit.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <?php require __DIR__ . '/includes/farmer_form.php'; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="farmer_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

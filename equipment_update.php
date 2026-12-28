<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/equipment_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$booking = $id !== '' ? findEquipmentBookingById($id) : null;

if (!$booking || in_array($booking['status'], ['Returned', 'Cancelled'], true)) {
    redirect('equipment_booking.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($ok, $message) = updateEquipmentStatus($id, trim($_POST['status'] ?? ''));

    if ($ok) {
        redirect('equipment_booking.php?success=updated');
    }
    $error = $message;
}

$pageTitle = 'Update Booking';
$pageSubtitle = $booking['id'] . ' — ' . $booking['equipment'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="equipment_update.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <option value="Active" <?= $booking['status'] === 'Active' ? 'selected' : '' ?>>Active (in use)</option>
                <option value="Returned">Returned</option>
            </select>
            <small>Choose "Returned" when the farmer gives the equipment back.</small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save status</button>
            <a class="btn btn-light" href="equipment_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

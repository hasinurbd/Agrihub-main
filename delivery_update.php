<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/delivery_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$delivery = $id !== '' ? findDeliveryById($id) : null;

if (!$delivery) {
    redirect('deliveries.php');
}

if ($delivery['status'] === 'Delivered') {
    redirect('delivery_details.php?id=' . urlencode($id));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = trim($_POST['status'] ?? '');
    $driver = trim($_POST['driver'] ?? '');
    $date = trim($_POST['delivery_date'] ?? '');

    if (!in_array($status, ['In Transit', 'Delivered'], true) || $driver === '' || $date === '') {
        $error = 'Please complete all fields correctly.';
    } else {
        list($ok, $message) = updateDelivery($id, $status, $driver, $date);

        if ($ok) {
            redirect('delivery_details.php?id=' . urlencode($id) . '&updated=1');
        }
        $error = $message;
    }

    $values = $_POST;
} else {
    $values = [
        'status' => $delivery['status'],
        'driver' => $delivery['driver'],
        'delivery_date' => $delivery['delivery_date'],
    ];
}

$pageTitle = 'Update Delivery';
$pageSubtitle = $delivery['id'] . ' — ' . $delivery['buyer'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="delivery_update.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <div class="form-grid-2">
            <div class="form-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="In Transit" <?= $values['status'] === 'In Transit' ? 'selected' : '' ?>>In Transit</option>
                    <option value="Delivered" <?= $values['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                </select>
                <small>"Delivered" removes the goods from stock. This cannot be undone.</small>
            </div>
            <div class="form-group">
                <label>Driver name</label>
                <input type="text" name="driver" value="<?= e($values['driver']) ?>" required>
            </div>
            <div class="form-group">
                <label>Delivery date</label>
                <input type="date" name="delivery_date" value="<?= e($values['delivery_date']) ?>" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save</button>
            <a class="btn btn-light" href="delivery_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

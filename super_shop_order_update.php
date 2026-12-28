<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/super_shop_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$order = $id !== '' ? findSuperShopOrderById($id) : null;

if (!$order || in_array($order['status'], ['Delivered', 'Cancelled'], true)) {
    redirect('super_shop_orders.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($ok, $message) = updateSuperShopStatus($id, trim($_POST['status'] ?? ''));

    if ($ok) {
        redirect('super_shop_orders.php?success=updated');
    }
    $error = $message;
}

$pageTitle = 'Update Order';
$pageSubtitle = $order['id'] . ' — ' . $order['shop'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="super_shop_order_update.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <?php foreach (['Pending', 'Processing', 'Delivered'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>>
                        <?= e($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save status</button>
            <a class="btn btn-light" href="super_shop_order_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

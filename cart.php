<?php
/*
| Cart and checkout. Anyone can fill a cart; placing the order needs a login.
| POST actions: add, set, remove, order. home.js sends "add" in the background
| and gets JSON back; everything else is a normal form.
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/schema_check.php';
requireUpToDateDatabase();
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/cart_data.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = trim($_POST['id'] ?? '');

    if ($action === 'order') {
        if (!isset($_SESSION['user_id'])) {
            redirect('auth/login.php?next=cart');
        }
        list($orderId, $error) = placeProductOrder((int) $_SESSION['user_id'], $_POST);
        if ($error === '') {
            redirect('cart.php?ordered=' . urlencode($orderId));
        }
    } else {
        if ($action === 'add') {
            $error = addToCart($productId);
        } elseif ($action === 'set') {
            $error = setCartQuantity($productId, $_POST['quantity'] ?? '');
        } elseif ($action === 'remove') {
            $error = setCartQuantity($productId, 0);
        }

        if (($_POST['reply'] ?? '') === 'json') {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => $error, 'count' => cartCount()]);
            exit;
        }
        if ($error === '') {
            redirect('cart.php');
        }
    }
}

$lines = getCartLines();
$total = array_sum(array_column($lines, 'line_total'));

$user = null;
$orders = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT full_name, phone FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    $orders = getProductOrders((int) $_SESSION['user_id']);
}

$siteTitle = 'Cart | AgriHub';
require __DIR__ . '/includes/site_header.php';
?>

<main class="section cart-page" id="content">
<div class="wrap">
    <h1><?= t('Your cart') ?></h1>

    <?php if (isset($_GET['ordered'])): ?>
        <p class="notice notice-ok"><?= t('Order placed. We will call you to confirm it.') ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-bad" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$lines): ?>
        <p class="cart-empty"><?= t('Your cart is empty. Add something from the produce list.') ?></p>
        <a href="index.php#produce" class="btn btn-main btn-big"><?= t('See fresh produce') ?></a>
    <?php else: ?>
    <div class="cart">
        <ul class="cart-lines">
            <?php foreach ($lines as $line): ?>
            <li>
                <img src="<?= e(productPhotoUrl($line['image'])) ?>" alt="" width="112" height="84">
                <div>
                    <h2><?= e($line['title']) ?></h2>
                    <p><?= money($line['unit_price']) ?> / <?= tr($line['unit_type'], bnUnit($line['unit_type'])) ?></p>
                </div>
                <form method="POST" action="cart.php" class="cart-qty">
                    <input type="hidden" name="action" value="set">
                    <input type="hidden" name="id" value="<?= e($line['id']) ?>">
                    <input type="number" name="quantity" value="<?= e($line['quantity']) ?>" min="1" step="any"
                           max="<?= e((float) $line['quantity_available']) ?>" required aria-label="Quantity of <?= e($line['title']) ?>">
                    <button type="submit" class="btn btn-line"><?= t('Update') ?></button>
                </form>
                <strong><?= money($line['line_total']) ?></strong>
                <form method="POST" action="cart.php">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="id" value="<?= e($line['id']) ?>">
                    <button type="submit" class="cart-remove"><?= t('Remove') ?></button>
                </form>
            </li>
            <?php endforeach; ?>
        </ul>

        <section class="checkout">
            <p class="checkout-total"><span><?= t('Total') ?></span><strong><?= money($total) ?></strong></p>
            <?php if (!$user): ?>
                <p><?= t('Log in to place your order. Your cart will still be here.') ?></p>
                <a href="?login=1" class="btn btn-main btn-big" data-login-view="login"><?= t('Log in to order') ?></a>
                <a href="?register=1" class="btn btn-line btn-big" data-login-view="register"><?= t('Create an account') ?></a>
            <?php else: ?>
                <form method="POST" action="cart.php">
                    <input type="hidden" name="action" value="order">
                    <label><?= t('Name') ?><input type="text" name="name" maxlength="100" autocomplete="name" value="<?= e($_POST['name'] ?? $user['full_name']) ?>" required></label>
                    <label><?= t('Phone number') ?><input type="tel" name="phone" maxlength="20" autocomplete="tel" value="<?= e($_POST['phone'] ?? $user['phone']) ?>" required></label>
                    <label><?= t('District') ?><select name="district_id" required>
                        <option value="">-</option>
                        <?= districtOptions($_POST['district_id'] ?? '') ?>
                    </select></label>
                    <label><?= t('Address') ?><input type="text" name="address" maxlength="255" autocomplete="street-address" value="<?= e($_POST['address'] ?? '') ?>" required></label>
                    <button type="submit" class="btn btn-main btn-big"><?= t('Place order') ?></button>
                    <p><?= t('You pay when the order is delivered.') ?></p>
                </form>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>

    <?php if ($orders): ?>
    <section class="my-orders">
        <h2><?= t('Your orders') ?></h2>
        <ul>
            <?php foreach ($orders as $order): ?>
            <li>
                <strong><?= e($order['id']) ?></strong>
                <span><?php foreach ($order['items'] as $i => $item): ?><?= $i ? ', ' : '' ?><?= e($item['title']) ?> (<?= tr(formatQuantity($item['quantity'], $item['unit_type']), bnQuantity($item['quantity'], $item['unit_type'])) ?>)<?php endforeach; ?></span>
                <b><?= money($order['total']) ?></b>
                <em><?= t($order['status']) ?></em>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>
</main>
</body>
</html>

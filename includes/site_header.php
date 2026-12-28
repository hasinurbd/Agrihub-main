<?php
/*
| Top of every public page: <head>, menu, language and light/dark.
| Set $siteTitle first. Needs a started session and includes/cart_data.php.
*/

$loggedIn = isset($_SESSION['user_id']);

// Text that has a Bengali version in assets/js/home.js.
function t($text)
{
    return '<span data-t>' . e($text) . '</span>';
}

// Text with its own Bengali version, for names and numbers from the database.
function tr($english, $bengali)
{
    return '<span data-t data-bn="' . e($bengali) . '">' . e($english) . '</span>';
}

function bnDigits($text)
{
    return strtr((string) $text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function bnUnit($unit)
{
    $units = ['kg' => 'কেজি', 'ton' => 'টন', 'bag' => 'বস্তা', 'crate' => 'ক্রেট', 'liter' => 'লিটার', 'box' => 'বাক্স'];

    return $units[$unit] ?? $unit;
}

function bnQuantity($quantity, $unit)
{
    return bnDigits(rtrim(rtrim(number_format((float) $quantity, 2), '0'), '.')) . ' ' . bnUnit($unit);
}

// ৳1,200 or ৳85.50, in both languages.
function money($amount)
{
    $text = '৳' . preg_replace('/\.00$/', '', number_format((float) $amount, 2));

    return tr($text, bnDigits($text));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteTitle) ?></title>
    <meta name="description" content="Buy fresh produce and track farmers, harvests, cold storage, orders and deliveries across Bangladesh.">
    <link rel="icon" type="image/png" href="assets/images/agrihub-logo.png">
    <link rel="stylesheet" href="assets/css/fonts.css?v=1">
    <link rel="stylesheet" href="assets/map/agri-map.css?v=4">
    <link rel="stylesheet" href="assets/css/home.css?v=6">
    <script src="assets/js/home.js?v=4" defer></script>
</head>
<body>
<script>if (localStorage.getItem("agrihub_theme") === "dark") document.body.classList.add("theme-dark");</script>

<a class="skip-link" href="#content"><?= t('Skip to content') ?></a>

<header class="nav" id="top">
    <div class="wrap nav-row">
        <a href="index.php" class="nav-brand"><img src="assets/images/agrihub-logo.png" alt="AgriHub"></a>
        <nav class="nav-links" aria-label="Main">
            <a href="index.php"><?= t('Home') ?></a>
            <a href="index.php#features"><?= t('Features') ?></a>
            <a href="index.php#contact"><?= t('Contact') ?></a>
        </nav>
        <div class="nav-tools">
            <button type="button" class="theme" id="themeToggle" aria-label="Change between light and dark" title="Change theme">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path class="fill" d="M12 4a8 8 0 0 1 0 16z"/></svg>
            </button>
            <div class="lang" role="group" aria-label="Language">
                <button type="button" data-lang="en" aria-pressed="true">Eng</button>
                <button type="button" data-lang="bn" aria-pressed="false" lang="bn">বাংলা</button>
            </div>
            <a href="cart.php" class="nav-cart" aria-label="Cart" title="Cart"><?= icon('cart', 24) ?><b id="cartCount"<?= cartCount() ? '' : ' hidden' ?>><?= cartCount() ?></b></a>
            <?php if ($loggedIn): ?>
                <a href="auth/logout.php" class="btn btn-line"><?= t('Log out') ?></a>
                <a href="dashboard.php" class="btn btn-main"><?= t('My dashboard') ?></a>
            <?php else: ?>
                <a href="?login=1" class="btn btn-main" data-login-view="login"><?= t('Login') ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php if (!$loggedIn) { require __DIR__ . '/login_box.php'; } ?>
<p class="toast" id="toast" role="status" hidden></p>

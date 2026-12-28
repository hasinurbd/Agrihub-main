<?php
/*
| Public home page. This is the first page visitors see.
| The products and the map are printed with the page, so nothing loads later.
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/schema_check.php';
requireUpToDateDatabase();
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/cart_data.php';
require_once __DIR__ . '/includes/map_box.php';

$siteTitle = 'AgriHub | Agriculture supply chain for Bangladesh';
require __DIR__ . '/includes/site_header.php';

// Take one product from each category in turn, so the first rows show variety.
$byCategory = [];
foreach (getSaleProducts(200) as $product) {
    $byCategory[$product['category']][] = $product;
}
ksort($byCategory);
$products = [];
for ($turn = 0; $byCategory && $turn < max(array_map('count', $byCategory)); $turn++) {
    foreach ($byCategory as $list) {
        if (isset($list[$turn])) {
            $products[] = $list[$turn];
        }
    }
}
$storeCount = count(getAllColdStores());
$districtCount = count(array_unique(array_filter(array_column($products, 'district_id'))));
?>
<script src="assets/map/agri-map.js?v=3" defer></script>

<main id="content">
<section class="hero">
    <?= str_replace(' data-agri-map', ' data-agri-map data-shop', mapBox(['class' => 'hero-map'])) ?>
    <div class="wrap hero-row">
        <div class="hero-text">
            <h1><?= t('Follow every harvest from field to market') ?></h1>
            <p><?= t('AgriHub keeps farmers, quality checks, cold storage, orders and deliveries in one place, for teams working anywhere in Bangladesh.') ?></p>
            <div class="hero-actions">
                <a href="#produce" class="btn btn-main btn-big"><?= t('Shop fresh produce') ?></a>
                <a href="#how" class="btn btn-line btn-big"><?= t('How it works') ?></a>
            </div>
            <p class="hero-count"><?= tr(
                count($products) . ' products and ' . $storeCount . ' cold stores, across ' . $districtCount . ' districts today.',
                bnDigits('আজ ' . $districtCount . 'টি জেলায় ' . count($products) . 'টি পণ্য ও ' . $storeCount . 'টি হিমাগার।')
            ) ?></p>
        </div>
    </div>
</section>

<section class="section" id="produce">
    <div class="wrap">
        <div class="section-head">
            <h2><?= t('Fresh produce on sale') ?></h2>
            <p><?= t('Every lot shows where it comes from, how much is left and its price today.') ?></p>
        </div>
        <?php if (!$products): ?>
            <p class="produce-note"><?= t('Nothing is on sale right now. Products appear here as soon as they are listed.') ?></p>
        <?php else: ?>
        <div class="tabs" id="produceTabs" role="group" aria-label="Category">
            <button type="button" data-category="" aria-pressed="true"><?= t('All') ?></button>
            <?php foreach (array_keys($byCategory) as $category): ?>
                <button type="button" data-category="<?= e($category) ?>" aria-pressed="false"><?= t($category) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="produce" id="produceGrid">
            <?php foreach ($products as $p): ?>
            <article class="lot" data-category="<?= e($p['category']) ?>">
                <img src="<?= e(productPhotoUrl($p['image'])) ?>" alt="" loading="lazy" width="400" height="300">
                <h3><?= e($p['title']) ?></h3>
                <p class="lot-price"><?= money($p['unit_price']) ?> <small>/ <?= tr($p['unit_type'], bnUnit($p['unit_type'])) ?></small></p>
                <p class="lot-info"><?= tr(
                    ($p['district'] ? $p['district'] . ', ' : '') . formatQuantity($p['quantity_available'], $p['unit_type']) . ' left' . ($p['is_organic'] ? ', organic' : ''),
                    ($p['district_bn'] ? $p['district_bn'] . ', ' : '') . bnQuantity($p['quantity_available'], $p['unit_type']) . ' আছে' . ($p['is_organic'] ? ', জৈব' : '')
                ) ?></p>
                <form method="POST" action="cart.php">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button type="submit" class="btn btn-main" data-add="<?= e($p['id']) ?>" aria-label="Add to cart: <?= e($p['title']) ?>"><?= t('Add to cart') ?></button>
                </form>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="produce-note"><button type="button" class="btn btn-line" id="showAll" hidden><?= t('Show all products') ?></button></p>
        <?php endif; ?>
    </div>
</section>

<section class="section how" id="how">
    <div class="wrap">
        <div class="section-head">
            <h2><?= t('From a field in Bogura to a shop in Dhaka') ?></h2>
        </div>
        <ol class="route">
            <li><h3><?= t('Register the farm') ?></h3><p><?= t('Add the farmer, their land and their crops. Each record gets its own ID.') ?></p></li>
            <li><h3><?= t('Check the harvest') ?></h3><p><?= t('Log each batch, then grade it. Only approved batches can be sold.') ?></p></li>
            <li><h3><?= t('Store and sell') ?></h3><p><?= t('Approved stock goes to a warehouse or cold store. An order reserves what it needs.') ?></p></li>
            <li><h3><?= t('Deliver and invoice') ?></h3><p><?= t('Put the order on a vehicle, mark it delivered and send the buyer a PDF invoice.') ?></p></li>
        </ol>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap features">
        <h2><?= t('What your team can do') ?></h2>
        <div class="feature">
            <img src="assets/photos/join-farmer-640.webp" alt="" loading="lazy" width="640" height="420">
            <h3><?= t('At the farm') ?></h3>
            <ul>
                <li><?= t('Keep farmer profiles, land and crop calendars') ?></li>
                <li><?= t('Book tractors, harvesters and irrigation sets') ?></li>
                <li><?= t('Schedule visits with crop experts') ?></li>
            </ul>
        </div>
        <div class="feature">
            <img src="assets/photos/start-drive-640.webp" alt="" loading="lazy" width="640" height="420">
            <h3><?= t('In the store') ?></h3>
            <ul>
                <li><?= t('See available and reserved stock at a glance') ?></li>
                <li><?= t('Get an alert when a cold store leaves its safe range') ?></li>
                <li><?= t('Compare crop prices and expected demand') ?></li>
            </ul>
        </div>
        <div class="feature">
            <img src="assets/photos/join-supplier-640.webp" alt="" loading="lazy" width="640" height="420">
            <h3><?= t('On the road') ?></h3>
            <ul>
                <li><?= t('Assign a vehicle and driver to each order') ?></li>
                <li><?= t('See vehicles and open orders on the 3D map') ?></li>
                <li><?= t('Watch speed and cargo temperature') ?></li>
            </ul>
        </div>
    </div>
</section>

<section class="contact" id="contact">
    <div class="wrap contact-row">
        <div>
            <h2><?= t('Talk to us') ?></h2>
            <p><?= t('Ask a question, or tell us what your farm, store or shop needs.') ?></p>
        </div>
        <address>
            <a href="mailto:group4dbms@gmail.com">group4dbms@gmail.com</a>
            <a href="tel:+8801647706099">+880 1647-706099</a>
            <span><?= t('United City, Badda, Dhaka') ?></span>
        </address>
    </div>
    <div class="wrap foot">
        <span>© <?= date('Y') ?> AgriHub</span>
        <a href="#top"><?= t('Back to top') ?></a>
    </div>
</section>
</main>
</body>
</html>

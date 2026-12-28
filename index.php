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
<script src="assets/map/agri-map.js?v=4" defer></script>

<main id="content">
<section class="hero">
    <?= str_replace(' data-agri-map', ' data-agri-map data-shop data-fixed', mapBox(['class' => 'hero-map'])) ?>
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
        <ol class="route" id="route">
            <li><h3><?= t('Register the farm') ?></h3><p><?= t('Add the farmer, their land and their crops. Each record gets its own ID.') ?></p></li>
            <li><h3><?= t('Check the harvest') ?></h3><p><?= t('Log each batch, then grade it. Only approved batches can be sold.') ?></p></li>
            <li><h3><?= t('Store and sell') ?></h3><p><?= t('Approved stock goes to a warehouse or cold store. An order reserves what it needs.') ?></p></li>
            <li><h3><?= t('Deliver and invoice') ?></h3><p><?= t('Put the order on a vehicle, mark it delivered and send the buyer a PDF invoice.') ?></p></li>
            <li class="route-truck" aria-hidden="true"><?= icon('truck', 24) ?></li>
        </ol>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap">
        <h2><?= t('What your team can do') ?></h2>
        <!-- Three photos side by side. home.js turns them into one moving picture with a small demo on it. -->
        <div class="features" id="featureStage">
            <div class="feature">
                <figure>
                    <img src="assets/photos/farm.webp?v=2" alt="Workers drying red chillies in Bogura, seen from above" width="1200" height="800">
                    <div class="demo demo-farm" aria-hidden="true">
                        <b><?= t('Chilli, Bogura') ?></b>
                        <ol>
                            <li><?= t('Planting') ?></li>
                            <li><?= t('Growing') ?></li>
                            <li><?= t('Harvest') ?></li>
                        </ol>
                    </div>
                </figure>
                <h3><?= t('At the farm') ?></h3>
                <ul>
                    <li><?= t('Keep farmer profiles, land and crop calendars') ?></li>
                    <li><?= t('Book tractors, harvesters and irrigation sets') ?></li>
                    <li><?= t('Schedule visits with crop experts') ?></li>
                </ul>
            </div>
            <div class="feature">
                <figure>
                    <img src="assets/photos/store.webp?v=2" alt="A trader sorting potatoes beside full sacks in Kawran Bazar, Dhaka" width="1200" height="800">
                    <div class="demo demo-store" aria-hidden="true">
                        <b><?= t('Cold store, Munshiganj') ?></b>
                        <span class="demo-temp"><i><?= tr('4 °C', '৪ °সে') ?></i><i><?= tr('9 °C', '৯ °সে') ?></i></span>
                        <span class="demo-gauge"></span>
                        <span class="demo-alert"><?= t('Too warm. Alert sent.') ?></span>
                    </div>
                </figure>
                <h3><?= t('In the store') ?></h3>
                <ul>
                    <li><?= t('See available and reserved stock at a glance') ?></li>
                    <li><?= t('Get an alert when a cold store leaves its safe range') ?></li>
                    <li><?= t('Compare crop prices and expected demand') ?></li>
                </ul>
            </div>
            <div class="feature">
                <figure>
                    <img src="assets/photos/road.webp?v=2" alt="A yellow painted truck near Dhaka" width="1200" height="800">
                    <div class="demo demo-road" aria-hidden="true">
                        <span class="demo-ends"><b><?= t('Bogura') ?></b><b><?= t('Dhaka') ?></b></span>
                        <span class="demo-lane"><span><?= icon('truck', 26) ?></span></span>
                        <span class="demo-state"><i><?= t('On the way') ?></i><i><?= t('Delivered') ?></i></span>
                    </div>
                </figure>
                <h3><?= t('On the road') ?></h3>
                <ul>
                    <li><?= t('Assign a vehicle and driver to each order') ?></li>
                    <li><?= t('See vehicles and open orders on the 3D map') ?></li>
                    <li><?= t('Watch speed and cargo temperature') ?></li>
                </ul>
            </div>
            <button type="button" class="feature-pause" id="featurePause" hidden></button>
        </div>
        <p class="photo-credit"><?= t('Photos:') ?>
            <a href="https://commons.wikimedia.org/wiki/File:Havesting_red_chilies_37.jpg">Azimronnie</a>,
            <a href="https://commons.wikimedia.org/wiki/File:Kawran_Bazar_market_126.jpg">Wasiul Bahar</a>
            (<a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>),
            <a href="https://commons.wikimedia.org/wiki/File:Bangladeshi_truck_Near_Dhaka.jpg">Gary Todd</a>
        </p>
    </div>
</section>

<section class="contact" id="contact">
    <div class="wrap contact-row">
        <div class="contact-say">
            <h2><?= t('Talk to us') ?></h2>
            <p><?= t('Ask a question, or tell us what your farm, store or shop needs.') ?></p>
            <a class="btn btn-main btn-big" href="mailto:group4dbms@gmail.com"><?= t('Send an email') ?></a>
        </div>
        <address>
            <a href="mailto:group4dbms@gmail.com"><?= icon('mail', 24) ?><span><small><?= t('Email address') ?></small>group4dbms@gmail.com</span></a>
            <a href="tel:+8801647706099"><?= icon('phone', 24) ?><span><small><?= t('Phone number') ?></small>+880 1647-706099</span></a>
            <div><?= icon('pin', 24) ?><span><small><?= t('Address') ?></small><?= t('United City, Badda, Dhaka') ?></span></div>
        </address>
    </div>
    <footer class="wrap foot">
        <span class="nav-brand"><img src="assets/images/agrihub-logo.png" alt="AgriHub"></span>
        <span>© <?= date('Y') ?> AgriHub</span>
        <a class="foot-top" href="#top"><?= t('Back to top') ?><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20V5M5 12l7-7 7 7"/></svg></a>
    </footer>
</section>
</main>
</body>
</html>

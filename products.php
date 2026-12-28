<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/product_data.php';
require_once __DIR__ . '/includes/icons.php';

$products = getAllProducts();
$farmers = getAllFarmers();
$images = productImageFiles();

$successMessages = [
    'added' => 'Product listed for sale.',
    'deleted' => 'Product removed.',
];
$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';

$pageTitle = 'Products';
$pageSubtitle = count($products) . ' products listed';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?><div class="flash-message flash-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="flash-message flash-error"><?= e($error) ?></div><?php endif; ?>

<div class="page-toolbar">
    <div class="toolbar-right">
        <div class="table-search">
            <?= icon('search', 16) ?>
            <input type="text" id="productSearch" placeholder="Search product, farmer or category">
        </div>
        <select id="productCategory" class="filter-select">
            <option value="">All categories</option>
            <?php foreach (productCategories() as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="button" class="btn btn-primary" data-modal-open="addProductModal">+ List a product</button>
</div>

<div class="product-grid" id="productGrid">
    <?php if (empty($products)): ?>
        <p class="empty-state">No products yet.</p>
    <?php endif; ?>

    <?php foreach ($products as $p): ?>
        <article class="product-card" data-search="<?= e(strtolower($p['title'] . ' ' . $p['farmer'] . ' ' . $p['category'])) ?>"
                 data-category="<?= e($p['category']) ?>">
            <div class="product-photo">
                <img src="<?= e(productPhotoUrl($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                <?php if ((int) $p['is_organic'] === 1): ?><span class="product-badge">Organic</span><?php endif; ?>
            </div>
            <div class="product-body">
                <span class="product-category"><?= e($p['category']) ?></span>
                <h3><?= e($p['title']) ?></h3>
                <p class="product-farm"><?= e($p['farmer']) ?> · <?= e($p['district'] ?? $p['farm_location']) ?></p>
                <div class="product-price">৳ <?= e(number_format((float) $p['unit_price'], 2)) ?> <small>/ <?= e($p['unit_type']) ?></small></div>
                <div class="product-meta">
                    <span><?= e(number_format((float) $p['quantity_available'])) ?> <?= e($p['unit_type']) ?> left</span>
                    <?php if ($p['storage_temp_c'] !== null): ?><span><?= e(number_format((float) $p['storage_temp_c'], 1)) ?> °C</span><?php endif; ?>
                    <span>Expires <?= e($p['expiry_date']) ?></span>
                </div>
                <div class="product-foot">
                    <span class="status-badge <?= productStatusClass($p['status']) ?>"><?= e(str_replace('_', ' ', ucfirst($p['status']))) ?></span>
                    <a class="action-link delete" href="product_delete.php?id=<?= urlencode($p['id']) ?>"
                       data-confirm="Remove <?= e($p['title']) ?> from sale?">Remove</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>


<!-- List a product modal -->
<div class="modal-overlay" id="addProductModal">
    <div class="app-modal app-modal-wide">
        <div class="modal-header">
            <div>
                <h2>List a product for sale</h2>
                <p class="muted-text">Buyers see this on the home page and in the catalogue.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="product_add.php">
            <div class="modal-body">
                <div class="form-grid-2">
                    <div class="form-group"><label>Product name</label><input type="text" name="title" required></div>
                    <div class="form-group"><label>Farmer</label>
                        <select name="farmer_id" required>
                            <option value="">Select farmer</option>
                            <?php foreach ($farmers as $f): ?>
                                <option value="<?= e($f['id']) ?>"><?= e($f['name']) ?> (<?= e($f['location']) ?>)</option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="form-group"><label>Grown or made in</label>
                        <select name="district_id">
                            <option value="">Same district as the farmer</option>
                            <?= districtOptions() ?>
                        </select></div>
                    <div class="form-group"><label>Category</label>
                        <select name="category" required>
                            <option value="">Select category</option>
                            <?php foreach (productCategories() as $cat): ?><option value="<?= e($cat) ?>"><?= e($cat) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="form-group"><label>Photo</label>
                        <select name="image">
                            <option value="">No photo</option>
                            <?php foreach ($images as $img): ?><option value="<?= e($img) ?>"><?= e(ucfirst(str_replace(['-', '.webp'], [' ', ''], $img))) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="form-group"><label>Price (৳)</label><input type="number" name="unit_price" step="0.01" min="0" required></div>
                    <div class="form-group"><label>Unit</label>
                        <select name="unit_type" required>
                            <?php foreach (productUnits() as $u): ?><option value="<?= e($u) ?>"><?= e($u) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="form-group"><label>Quantity available</label><input type="number" name="quantity_available" step="0.01" min="0" required></div>
                    <div class="form-group"><label>Storage temperature (°C) <small>(optional)</small></label><input type="number" name="storage_temp_c" step="0.1" min="-40" max="30"></div>
                    <div class="form-group"><label>Harvest date</label><input type="date" name="harvest_date" required></div>
                    <div class="form-group"><label>Expiry date</label><input type="date" name="expiry_date" required></div>
                </div>
                <label class="check-line"><input type="checkbox" name="is_organic" value="1"> Organic</label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">List product</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var search = document.getElementById("productSearch");
    var category = document.getElementById("productCategory");
    var cards = document.querySelectorAll("#productGrid .product-card");
    function apply() {
        var q = search.value.toLowerCase().trim();
        var c = category.value;
        cards.forEach(function (card) {
            var okText = card.dataset.search.indexOf(q) !== -1;
            var okCat = c === "" || card.dataset.category === c;
            card.style.display = okText && okCat ? "" : "none";
        });
    }
    search.addEventListener("input", apply);
    category.addEventListener("change", apply);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

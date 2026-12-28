<?php
/*
| Super shop order fields (add popup).
| Needs: $values, $crops
*/
$v = function ($key) use ($values) {
    return e($values[$key] ?? '');
};
?>
<div class="form-grid-2">
    <div class="form-group">
        <label>Super shop</label>
        <input type="text" name="shop" value="<?= $v('shop') ?>" placeholder="e.g. Shwapno Superstore" required>
    </div>
    <div class="form-group">
        <label>Product</label>
        <input type="text" name="product" value="<?= $v('product') ?>" placeholder="e.g. Aman Rice 5 kg pack" required>
    </div>
    <div class="form-group">
        <label>Crop</label>
        <select name="crop_id" required>
            <option value="">Select crop</option>
            <?php foreach ($crops as $crop): ?>
                <option value="<?= e($crop['id']) ?>" <?= ($values['crop_id'] ?? '') === $crop['id'] ? 'selected' : '' ?>>
                    <?= e($crop['name']) ?> (<?= e($crop['farmer']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Quantity (packs)</label>
        <input type="number" name="quantity" min="1" step="1" value="<?= $v('quantity') ?>" required>
    </div>
    <div class="form-group">
        <label>Order date</label>
        <input type="date" name="order_date" value="<?= $v('order_date') ?: date('Y-m-d') ?>" required>
    </div>
    <div class="form-group">
        <label>Delivery date</label>
        <input type="date" name="delivery_date" value="<?= $v('delivery_date') ?>" required>
    </div>
</div>

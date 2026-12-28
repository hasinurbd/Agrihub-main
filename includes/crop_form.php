<?php
/*
| Shared crop form fields.
| Used by the "Register Crop" modal and the edit page.
| Needs: $values (array of field values), $farmers, $types, $statuses
*/

$v = function ($key) use ($values) {
    return e($values[$key] ?? '');
};
?>

<div class="form-grid-2">

    <div class="form-group">
        <label>Crop name</label>
        <input type="text" name="name" value="<?= $v('name') ?>" required>
    </div>

    <div class="form-group">
        <label>Crop type</label>
        <select name="type" required>
            <option value="">Select type</option>
            <?php foreach ($types as $value => $label): ?>
                <option value="<?= e($value) ?>"
                    <?= ($values['type'] ?? '') === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Farmer</label>
        <select name="farmer_id" required>
            <option value="">Select farmer</option>
            <?php foreach ($farmers as $farmer): ?>
                <option value="<?= e($farmer['id']) ?>"
                    <?= ($values['farmer_id'] ?? '') === $farmer['id'] ? 'selected' : '' ?>>
                    <?= e($farmer['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Area (acres)</label>
        <input type="number" name="area" step="0.1" min="0.1" value="<?= $v('area') ?>" required>
    </div>

    <div class="form-group">
        <label>Status</label>
        <select name="status" required>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= e($status) ?>"
                    <?= ($values['status'] ?? 'Growing') === $status ? 'selected' : '' ?>>
                    <?= e($status) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Planting date</label>
        <input type="date" name="planting_date" value="<?= $v('planting_date') ?>" required>
    </div>

    <div class="form-group">
        <label>Expected harvest date</label>
        <input type="date" name="harvest_date" value="<?= $v('harvest_date') ?>" required>
    </div>

</div>

<?php
/*
| Shared farmer form fields.
| Used by the "Add farmer" modal (add) and the edit page (edit).
| Needs: $values, $isEdit (true on the edit page)
*/

$v = function ($key) use ($values) {
    return e($values[$key] ?? '');
};
?>

<div class="form-grid-2">

    <div class="form-group">
        <label>Full name</label>
        <input type="text" name="name" value="<?= $v('name') ?>" required>
    </div>

    <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" value="<?= $v('phone') ?>" placeholder="01XXX-XXXXXX" required>
    </div>

    <div class="form-group">
        <label>Email <small>(optional)</small></label>
        <input type="email" name="email" value="<?= $v('email') ?>">
    </div>

    <div class="form-group">
        <label>Location (district)</label>
        <input type="text" name="location" value="<?= $v('location') ?>" list="farmerDistricts" placeholder="e.g. Bogura" required>
        <?= districtDatalist('farmerDistricts') ?>
    </div>

    <div class="form-group">
        <label>Land (acres)</label>
        <input type="number" name="land" step="0.1" min="0" value="<?= $v('land') ?>" required>
    </div>

    <?php if ($isEdit): ?>
        <div class="form-group">
            <label>National ID (NID) <small>(optional)</small></label>
            <input type="text" name="nid" value="<?= $v('nid') ?>">
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <?php foreach (farmerStatuses() as $status): ?>
                    <option value="<?= e($status) ?>"
                        <?= ($values['status'] ?? '') === $status ? 'selected' : '' ?>>
                        <?= e($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

</div>

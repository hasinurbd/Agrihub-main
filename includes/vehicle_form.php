<?php
/*
| Shared vehicle form fields (add popup and edit page).
| Needs: $values, $isEdit
*/
$v = function ($key) use ($values) {
    return e($values[$key] ?? '');
};
?>
<div class="form-grid-2">
    <div class="form-group">
        <label>Registration no.</label>
        <input type="text" name="registration" value="<?= $v('registration') ?>" placeholder="DHA-GA-1234" required>
    </div>
    <div class="form-group">
        <label>Vehicle type</label>
        <input type="text" name="type" value="<?= $v('type') ?>" placeholder="e.g. Covered Truck" required>
    </div>
    <div class="form-group">
        <label>Capacity (ton)</label>
        <input type="number" name="capacity" step="0.1" min="0.1" value="<?= $v('capacity') ?>" required>
    </div>
    <div class="form-group">
        <label>Driver <small>(leave empty if unassigned)</small></label>
        <input type="text" name="driver" value="<?= $v('driver') === 'Unassigned' ? '' : $v('driver') ?>">
    </div>
    <div class="form-group">
        <label>Driver phone</label>
        <input type="text" name="phone" value="<?= $v('phone') ?>" placeholder="01XXX-XXXXXX">
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" required>
            <?php foreach (vehicleStatuses() as $status): ?>
                <option value="<?= e($status) ?>" <?= ($values['status'] ?? 'Available') === $status ? 'selected' : '' ?>>
                    <?= e($status) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

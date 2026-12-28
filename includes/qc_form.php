<?php
/*
| Quality check form fields (used by the "Perform QC" popup).
| Needs: $batch (array with 'id')
*/
?>
<input type="hidden" name="batch_id" value="<?= e($batch['id']) ?>">

<div class="form-group">
    <label>Inspector</label>
    <input type="text" name="inspector" placeholder="Inspector name" required>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <label>Inspection date</label>
        <input type="date" name="date" required>
    </div>
    <div class="form-group">
        <label>Grade</label>
        <select name="grade" required>
            <option value="">Select grade</option>
            <?php foreach (qcGrades() as $grade): ?>
                <option value="<?= e($grade) ?>"><?= e($grade) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Moisture (%)</label>
        <input type="number" name="moisture" step="0.01" min="0" max="100" required>
    </div>
    <div class="form-group">
        <label>Result</label>
        <select name="result" required>
            <option value="">Select result</option>
            <?php foreach (qcResults() as $result): ?>
                <option value="<?= e($result) ?>"><?= e($result) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

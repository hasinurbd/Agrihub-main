<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/batch_data.php';

function qcGrades()
{
    return ['A+', 'A', 'B+', 'B', 'C'];
}

function qcResults()
{
    return ['Approved', 'Rejected'];
}

function qcSelectSql()
{
    return "
        SELECT
            qc.id,
            qc.batch_id,
            c.name AS crop,
            qc.inspector,
            qc.inspection_date AS date,
            qc.grade,
            qc.moisture,
            qc.result
        FROM quality_checks qc
        INNER JOIN harvest_batches hb ON hb.id = qc.batch_id
        INNER JOIN crops c ON c.id = hb.crop_id
    ";
}

function addQcMoisture(array $check)
{
    $check['moisture'] = rtrim(rtrim(number_format((float) $check['moisture'], 2, '.', ''), '0'), '.') . '%';
    return $check;
}

function getAllQualityChecks()
{
    global $pdo;

    $rows = $pdo->query(qcSelectSql() . ' ORDER BY qc.id ASC')->fetchAll();

    return array_map('addQcMoisture', $rows);
}

function findQualityCheckByBatch($batchId)
{
    global $pdo;

    $stmt = $pdo->prepare(qcSelectSql() . ' WHERE qc.batch_id = ? LIMIT 1');
    $stmt->execute([$batchId]);

    $check = $stmt->fetch();

    return $check ? addQcMoisture($check) : null;
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| Returns [$cleanData, ''] or [null, $errorMessage].
*/

function validateQc(array $input)
{
    $data = [
        'batch_id'  => trim($input['batch_id'] ?? ''),
        'inspector' => trim($input['inspector'] ?? ''),
        'date'      => trim($input['date'] ?? ''),
        'grade'     => trim($input['grade'] ?? ''),
        'moisture'  => trim($input['moisture'] ?? ''),
        'result'    => trim($input['result'] ?? ''),
    ];

    $batch = findBatchById($data['batch_id']);

    if (!$batch) {
        return [null, 'Please select a valid harvest batch.'];
    }

    if (in_array('', $data, true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (!in_array($data['grade'], qcGrades(), true)) {
        return [null, 'Please select a valid grade.'];
    }

    if (!in_array($data['result'], qcResults(), true)) {
        return [null, 'Please select Approved or Rejected.'];
    }

    if (!is_numeric($data['moisture']) || (float) $data['moisture'] < 0 || (float) $data['moisture'] > 100) {
        return [null, 'Moisture must be between 0 and 100.'];
    }

    if (!isIsoDate($data['date'])) {
        return [null, 'Please enter a valid inspection date.'];
    }

    if ($data['date'] < $batch['harvest_date']) {
        return [null, 'Inspection date cannot be earlier than the harvest date.'];
    }

    if (findQualityCheckByBatch($data['batch_id'])) {
        return [null, 'This batch has already been inspected.'];
    }

    return [$data, ''];
}

/*
|--------------------------------------------------------------------------
| Writing quality checks
|--------------------------------------------------------------------------
| Saves the check and updates the batch status in one transaction,
| so both succeed or neither does.
*/

function nextQcId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 3) AS UNSIGNED)) AS max_number FROM quality_checks'
    )->fetch();

    return 'QC' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

function saveQualityCheck(array $data)
{
    global $pdo;

    $approved = $data['result'] === 'Approved';

    try {
        $pdo->beginTransaction();

        $pdo->prepare(
            'INSERT INTO quality_checks
                (id, batch_id, inspector, inspection_date, grade, moisture, result)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            nextQcId(), $data['batch_id'], $data['inspector'], $data['date'],
            $data['grade'], (float) $data['moisture'], $data['result'],
        ]);

        $pdo->prepare(
            'UPDATE harvest_batches SET qc_status = ?, inventory_status = ? WHERE id = ?'
        )->execute([
            $approved ? 'Approved' : 'Rejected',
            $approved ? 'In Inventory' : 'Rejected',
            $data['batch_id'],
        ]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

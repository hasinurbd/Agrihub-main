<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/batch_data.php';
require_once __DIR__ . '/includes/qc_data.php';
require_once __DIR__ . '/includes/pdf_documents.php';

$id = trim($_GET['id'] ?? '');
$batch = $id !== '' ? findBatchById($id) : null;

if (!$batch) {
    redirect('harvest_batches.php');
}

$check = findQualityCheckByBatch($id);
$pdf = buildBatchCertificate($batch, $check);

$mode = ($_GET['dl'] ?? '') === '1' ? 'D' : 'I';
$pdf->Output($mode, 'Certificate-' . $batch['id'] . '.pdf');
exit;

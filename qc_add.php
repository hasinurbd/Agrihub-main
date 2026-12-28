<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/qc_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('quality_checks.php');
}

list($data, $error) = validateQc($_POST);

// Go back to the batch's QC page, so the user sees the error in context.
$back = 'quality_checks.php?batch=' . urlencode($_POST['batch_id'] ?? '');

if ($error !== '') {
    redirect($back . '&error=' . urlencode($error));
}

if (saveQualityCheck($data)) {
    redirect($back . '&success=added');
}

redirect($back . '&error=' . urlencode('Unable to save the quality check. Please try again.'));

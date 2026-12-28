<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/consultation_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('consultation.php');
}

list($data, $error) = validateConsultation($_POST);

if ($error !== '') {
    redirect('consultation.php?error=' . urlencode($error));
}

if (saveConsultation($data)) {
    redirect('consultation.php?success=added');
}

redirect('consultation.php?error=' . urlencode('Unable to schedule the consultation. Please try again.'));

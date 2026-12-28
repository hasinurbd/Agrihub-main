<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/consultation_data.php';

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('consultation.php');
}

if (cancelConsultation($id)) {
    redirect('consultation.php?success=cancelled');
}

redirect('consultation.php?error=' . urlencode('This consultation cannot be cancelled.'));

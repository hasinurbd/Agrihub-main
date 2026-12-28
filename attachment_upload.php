<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/attachment_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$entityType = $_POST['entity_type'] ?? '';
$entityId = trim($_POST['entity_id'] ?? '');
$return = safeReturnUrl($_POST['return'] ?? '');

if (!in_array($entityType, ['farmer', 'crop', 'batch', 'order'], true) || $entityId === ''
    || !attachmentEntityExists($entityType, $entityId)) {
    redirect($return . (strpos($return, '?') === false ? '?' : '&') . 'error=' . urlencode('This record could not be found.'));
}

if (!isset($_FILES['attachment'])) {
    redirect($return . (strpos($return, '?') === false ? '?' : '&') . 'error=' . urlencode('Please choose a file to upload.'));
}

list($id, $error) = saveAttachment($entityType, $entityId, $_FILES['attachment']);

$sep = strpos($return, '?') === false ? '?' : '&';

if ($error !== '') {
    redirect($return . $sep . 'error=' . urlencode($error));
}

redirect($return . $sep . 'success=uploaded');

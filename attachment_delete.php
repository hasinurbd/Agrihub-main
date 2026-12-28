<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/attachment_data.php';

$id = (int) ($_GET['id'] ?? 0);
$return = safeReturnUrl($_GET['return'] ?? '');
$sep = strpos($return, '?') === false ? '?' : '&';

if ($id > 0 && deleteAttachment($id)) {
    redirect($return . $sep . 'success=deleted');
}

redirect($return . $sep . 'error=' . urlencode('The file could not be deleted.'));

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/attachment_data.php';

$id = (int) ($_GET['id'] ?? 0);
$row = $id > 0 ? findAttachment($id) : null;

if (!$row) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$path = attachmentStorageDir() . '/' . $row['stored_name'];

if (!is_file($path)) {
    http_response_code(404);
    echo 'File not found on the server.';
    exit;
}

// ?dl=1 forces a download; otherwise the browser shows it (pictures and PDFs).
$asDownload = ($_GET['dl'] ?? '') === '1';
$name = str_replace(['"', "\r", "\n"], '', $row['original_name']);

header('Content-Type: ' . $row['mime_type']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($asDownload ? 'attachment' : 'inline') . '; filename="' . $name . '"');
readfile($path);
exit;

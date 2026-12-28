<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/farmer_data.php';
require_once __DIR__ . '/crop_data.php';
require_once __DIR__ . '/batch_data.php';
require_once __DIR__ . '/order_data.php';

/*
|--------------------------------------------------------------------------
| Attachments: pictures (JPG, PNG) and PDF files
|--------------------------------------------------------------------------
| Files are saved in storage/attachments with random names. On Vercel, where
| files do not last, they are saved in the attachment_files table. The database
| row keeps the original name. Files are only sent through download.php.
*/

define('ATTACHMENTS_IN_DATABASE', (bool) getenv('AGRIHUB_HOSTED'));
define('ATTACHMENT_MAX_MB', ATTACHMENTS_IN_DATABASE ? 4 : 5); // Vercel accepts requests up to 4.5 MB
define('ATTACHMENT_MAX_BYTES', ATTACHMENT_MAX_MB * 1024 * 1024);

function attachmentStorageDir()
{
    return __DIR__ . '/../storage/attachments';
}

function storeAttachmentFile($uploadedPath, $storedName)
{
    global $pdo;

    if (!ATTACHMENTS_IN_DATABASE) {
        return move_uploaded_file($uploadedPath, attachmentStorageDir() . '/' . $storedName);
    }
    if (!is_uploaded_file($uploadedPath)) {
        return false;
    }

    try {
        return $pdo->prepare('INSERT INTO attachment_files (stored_name, content) VALUES (?, ?)')
            ->execute([$storedName, file_get_contents($uploadedPath)]);
    } catch (PDOException $e) {
        return false;
    }
}

// The file's content, or null when it is missing.
function readAttachmentFile($storedName)
{
    global $pdo;

    if (!ATTACHMENTS_IN_DATABASE) {
        $path = attachmentStorageDir() . '/' . $storedName;
        return is_file($path) ? file_get_contents($path) : null;
    }

    $stmt = $pdo->prepare('SELECT content FROM attachment_files WHERE stored_name = ?');
    $stmt->execute([$storedName]);
    $content = $stmt->fetchColumn();

    return $content === false ? null : $content;
}

function removeAttachmentFile($storedName)
{
    global $pdo;

    if (!ATTACHMENTS_IN_DATABASE) {
        @unlink(attachmentStorageDir() . '/' . $storedName);
        return;
    }
    $pdo->prepare('DELETE FROM attachment_files WHERE stored_name = ?')->execute([$storedName]);
}

function attachmentAllowedMimes()
{
    return [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/pdf' => 'pdf',
    ];
}

// Returns true when the entity (farmer, crop, batch or order) exists.
function attachmentEntityExists($entityType, $entityId)
{
    switch ($entityType) {
        case 'farmer': return (bool) findFarmerById($entityId);
        case 'crop':   return (bool) findCropById($entityId);
        case 'batch':  return (bool) findBatchById($entityId);
        case 'order':  return (bool) findMarketOrderById($entityId);
    }
    return false;
}

// Checks a file from $_FILES. Returns [$mime, $extension, ''] or [null, null, $error].
function validateAttachmentUpload(array $file)
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return [null, null, 'Please choose a file to upload.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return [null, null, 'Please choose a file to upload.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [null, null, 'The file is too large. The maximum size is ' . ATTACHMENT_MAX_MB . ' MB.'];
        default:
            return [null, null, 'The upload failed. Please try again.'];
    }

    if ($file['size'] <= 0 || $file['size'] > ATTACHMENT_MAX_BYTES) {
        return [null, null, 'The file must be between 1 byte and ' . ATTACHMENT_MAX_MB . ' MB.'];
    }

    // Check the real file content, not just the name.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = attachmentAllowedMimes();

    if (!isset($allowed[$mime])) {
        return [null, null, 'Only JPG, PNG pictures and PDF files are allowed.'];
    }

    return [$mime, $allowed[$mime], ''];
}

// Saves the file and its database row. Returns [$attachmentId, ''] or [null, $error].
function saveAttachment($entityType, $entityId, array $file)
{
    global $pdo;

    list($mime, $ext, $error) = validateAttachmentUpload($file);
    if ($error !== '') {
        return [null, $error];
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $ext;

    if (!storeAttachmentFile($file['tmp_name'], $storedName)) {
        return [null, 'Could not save the file. Check that the storage folder is writable.'];
    }

    $originalName = basename($file['name']);
    $originalName = preg_replace('/[^A-Za-z0-9 _.\-()]/', '_', $originalName);

    try {
        $pdo->prepare(
            'INSERT INTO attachments (entity_type, entity_id, original_name, stored_name, mime_type, file_size)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$entityType, $entityId, $originalName, $storedName, $mime, (int) $file['size']]);

        return [(int) $pdo->lastInsertId(), ''];
    } catch (PDOException $e) {
        removeAttachmentFile($storedName);
        return [null, 'Could not save the file details. Please try again.'];
    }
}

function listAttachments($entityType, $entityId)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT id, original_name, mime_type, file_size, uploaded_at
         FROM attachments WHERE entity_type = ? AND entity_id = ?
         ORDER BY uploaded_at DESC, id DESC'
    );
    $stmt->execute([$entityType, $entityId]);

    return $stmt->fetchAll();
}

function findAttachment($id)
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT * FROM attachments WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);

    return $stmt->fetch() ?: null;
}

function deleteAttachment($id)
{
    global $pdo;

    $row = findAttachment($id);
    if (!$row) {
        return false;
    }

    $pdo->prepare('DELETE FROM attachments WHERE id = ?')->execute([(int) $id]);
    removeAttachmentFile($row['stored_name']);

    return true;
}

// "2.4 MB", "830 KB"
function formatFileSize($bytes)
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    return max(1, round($bytes / 1024)) . ' KB';
}

// Only local page addresses such as "batch_details.php?id=HB001" are allowed.
function safeReturnUrl($value)
{
    $value = (string) $value;
    if (preg_match('/^[a-z_]+\.php\?id=[A-Za-z0-9]+$/', $value)) {
        return $value;
    }
    return 'dashboard.php';
}

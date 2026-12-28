<?php
/*
| Attachments panel: pictures and PDFs for one record.
| Needs: $attachEntityType ('farmer','crop','batch','order'), $attachEntityId, $attachReturn (e.g. "batch_details.php?id=HB001")
*/
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/attachment_data.php';

$attachments = listAttachments($attachEntityType, $attachEntityId);
$attachSuccess = ['uploaded' => 'File uploaded.', 'deleted' => 'File deleted.'][$_GET['success'] ?? ''] ?? '';
$attachError = $_GET['error'] ?? '';
$returnQuery = urlencode($attachReturn);
?>
<div class="card attachments-card dashboard-section">
    <div class="card-header">
        <div>
            <h3>Pictures and documents</h3>
            <p class="card-subtitle">JPG, PNG or PDF, up to <?= ATTACHMENT_MAX_MB ?> MB each.</p>
        </div>
        <span class="status-badge"><?= count($attachments) ?> file<?= count($attachments) === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($attachSuccess !== ''): ?>
        <div class="flash-message flash-success"><?= e($attachSuccess) ?></div>
    <?php endif; ?>
    <?php if ($attachError !== ''): ?>
        <div class="flash-message flash-error"><?= e($attachError) ?></div>
    <?php endif; ?>

    <form class="upload-form" method="POST" action="attachment_upload.php" enctype="multipart/form-data">
        <input type="hidden" name="entity_type" value="<?= e($attachEntityType) ?>">
        <input type="hidden" name="entity_id" value="<?= e($attachEntityId) ?>">
        <input type="hidden" name="return" value="<?= e($attachReturn) ?>">

        <label class="upload-drop">
            <span class="upload-drop-icon"><?= icon('upload', 22) ?></span>
            <span class="upload-drop-text">Choose a picture or PDF</span>
            <input type="file" name="attachment" onchange="this.setCustomValidity(this.files[0] && this.files[0].size > <?= ATTACHMENT_MAX_BYTES ?> ? 'The file is too large. The maximum size is <?= ATTACHMENT_MAX_MB ?> MB.' : ''); this.reportValidity()" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
        </label>
        <button type="submit" class="btn btn-primary">Upload</button>
    </form>

    <?php if (empty($attachments)): ?>
        <p class="empty-state">No files yet. Upload a photo or a document above.</p>
    <?php else: ?>
        <div class="attachment-grid">
            <?php foreach ($attachments as $file):
                $isImage = strpos($file['mime_type'], 'image/') === 0; ?>
                <div class="attachment-item">
                    <a class="attachment-preview" href="download.php?id=<?= (int) $file['id'] ?>" target="_blank" rel="noopener">
                        <?php if ($isImage): ?>
                            <img src="download.php?id=<?= (int) $file['id'] ?>" alt="<?= e($file['original_name']) ?>">
                        <?php else: ?>
                            <span class="attachment-pdf"><?= icon('file', 30) ?><b>PDF</b></span>
                        <?php endif; ?>
                    </a>
                    <div class="attachment-meta">
                        <strong title="<?= e($file['original_name']) ?>"><?= e($file['original_name']) ?></strong>
                        <small><?= e(formatFileSize((int) $file['file_size'])) ?> · <?= e(date('d M Y', strtotime($file['uploaded_at']))) ?></small>
                    </div>
                    <div class="attachment-actions">
                        <a class="action-link view" href="download.php?id=<?= (int) $file['id'] ?>" target="_blank" rel="noopener">Open</a>
                        <a class="action-link" href="download.php?id=<?= (int) $file['id'] ?>&amp;dl=1"><?= icon('download', 14) ?> Download</a>
                        <a class="action-link delete" href="attachment_delete.php?id=<?= (int) $file['id'] ?>&amp;return=<?= $returnQuery ?>"
                           data-confirm="Delete this file?"><?= icon('trash', 14) ?> Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/consultation_data.php';

$id = trim($_GET['id'] ?? '');
$consultation = $id !== '' ? findConsultationById($id) : null;

if (!$consultation) {
    redirect('consultation.php');
}

$canChange = !in_array($consultation['status'], ['Completed', 'Cancelled'], true);

$pageTitle = 'Consultation: ' . $consultation['id'];
$pageSubtitle = $consultation['topic'] . ' — ' . $consultation['farmer'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-light" href="consultation.php">← Back</a>
    <?php if ($canChange): ?>
        <a class="btn btn-primary" href="consultation_update.php?id=<?= urlencode($id) ?>">Update</a>
        <a class="btn btn-danger" href="consultation_cancel.php?id=<?= urlencode($id) ?>"
           data-confirm="Cancel consultation <?= e($id) ?>?">Cancel</a>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Consultation information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">ID</span><span><?= e($consultation['id']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Farmer</span>
            <a href="farmer_details.php?id=<?= urlencode($consultation['farmer_id']) ?>"><?= e($consultation['farmer']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Expert</span><span><?= e($consultation['expert']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Topic</span><span><?= e($consultation['topic']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Date</span><span><?= e($consultation['date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= consultationStatusClass($consultation['status']) ?>"><?= e($consultation['status']) ?></span></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

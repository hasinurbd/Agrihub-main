<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/consultation_data.php';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
$consultation = $id !== '' ? findConsultationById($id) : null;

if (!$consultation || in_array($consultation['status'], ['Completed', 'Cancelled'], true)) {
    redirect('consultation.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'expert' => trim($_POST['expert'] ?? ''),
        'topic'  => trim($_POST['topic'] ?? ''),
        'date'   => trim($_POST['date'] ?? ''),
    ];

    if ($data['topic'] === '') {
        $error = 'Please enter a topic.';
    } else {
        list($ok, $message) = updateConsultation($id, $data, trim($_POST['status'] ?? ''));

        if ($ok) {
            redirect('consultation.php?success=updated');
        }
        $error = $message;
    }

    $values = $_POST;
} else {
    $values = [
        'expert' => $consultation['expert'],
        'topic'  => $consultation['topic'],
        'date'   => $consultation['date'],
        'status' => $consultation['status'],
    ];
}

$pageTitle = 'Update Consultation';
$pageSubtitle = $consultation['id'] . ' — ' . $consultation['farmer'];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card edit-form-card">
    <form method="POST" action="consultation_update.php">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <div class="form-grid-2">
            <div class="form-group">
                <label>Expert</label>
                <select name="expert" required>
                    <?php foreach (consultationExperts() as $expert): ?>
                        <option value="<?= e($expert) ?>" <?= $values['expert'] === $expert ? 'selected' : '' ?>><?= e($expert) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Topic</label>
                <input type="text" name="topic" value="<?= e($values['topic']) ?>" required>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" name="date" value="<?= e($values['date']) ?>" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="Scheduled" <?= $values['status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                    <option value="Completed" <?= $values['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="consultation_details.php?id=<?= urlencode($id) ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/equipment_data.php';

$id = trim($_GET['id'] ?? '');
$booking = $id !== '' ? findEquipmentBookingById($id) : null;

if (!$booking) {
    redirect('equipment_booking.php');
}

$canChange = !in_array($booking['status'], ['Returned', 'Cancelled'], true);

$pageTitle = 'Booking: ' . $booking['id'];
$pageSubtitle = $booking['equipment'] . ' — ' . $booking['farmer'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="details-top-actions">
    <a class="btn btn-light" href="equipment_booking.php">← Back</a>
    <?php if ($canChange): ?>
        <a class="btn btn-primary" href="equipment_update.php?id=<?= urlencode($id) ?>">Update status</a>
        <a class="btn btn-danger" href="equipment_cancel.php?id=<?= urlencode($id) ?>"
           data-confirm="Cancel booking <?= e($id) ?>?">Cancel booking</a>
    <?php endif; ?>
</div>

<div class="card details-section">
    <h3>Booking information</h3>
    <div class="detail-grid">
        <div class="detail-item"><span class="detail-label">Booking ID</span><span><?= e($booking['id']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Equipment</span><span><?= e($booking['equipment']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Purpose</span><span><?= e($booking['purpose']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Farmer</span>
            <a href="farmer_details.php?id=<?= urlencode($booking['farmer_id']) ?>"><?= e($booking['farmer']) ?></a></div>
        <div class="detail-item"><span class="detail-label">Start date</span><span><?= e($booking['start_date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">End date</span><span><?= e($booking['end_date']) ?></span></div>
        <div class="detail-item"><span class="detail-label">Status</span>
            <span class="status-badge <?= equipmentStatusClass($booking['status']) ?>"><?= e($booking['status']) ?></span></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/notification_data.php';

$filter = ($_GET['filter'] ?? 'all') === 'unread' ? 'unread' : 'all';

$all = getAllNotifications();
$unreadCount = getUnreadNotificationCount();

$shown = $filter === 'unread'
    ? array_values(array_filter($all, function ($n) { return !$n['read']; }))
    : $all;

$successMessages = [
    'read'     => 'Notification marked as read.',
    'all-read' => 'All notifications marked as read.',
];
$errorMessages = [
    'notfound' => 'That notification could not be found.',
    'database' => 'Something went wrong. Please try again.',
];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';
$error = $errorMessages[$_GET['error'] ?? ''] ?? '';

$pageTitle = 'Notifications';
$pageSubtitle = $unreadCount . ' unread';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($success !== ''): ?>
    <div class="flash-message flash-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="flash-message flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="notification-toolbar">
    <div class="notification-tabs">
        <a href="notification.php?filter=all" class="notification-tab <?= $filter === 'all' ? 'active' : '' ?>">
            All (<?= count($all) ?>)
        </a>
        <a href="notification.php?filter=unread" class="notification-tab <?= $filter === 'unread' ? 'active' : '' ?>">
            Unread (<?= $unreadCount ?>)
        </a>
    </div>

    <?php if ($unreadCount > 0): ?>
        <a class="btn btn-light" href="notification_read.php?all=1">Mark all as read</a>
    <?php endif; ?>
</div>

<?php if (empty($shown)): ?>
    <div class="card empty-state">
        <span class="notification-empty-icon"><?= icon('check-badge', 36) ?></span>
        <h3>You're all caught up</h3>
        <p>No notifications to show.</p>
    </div>
<?php endif; ?>

<div class="notification-list">
    <?php foreach ($shown as $n): ?>
        <div class="notification-item <?= $n['read'] ? '' : 'unread' ?>">
            <div class="notification-content">
                <div class="notification-title-row">
                    <strong><?= e($n['title']) ?></strong>
                    <?php if (!$n['read']): ?>
                        <span class="notification-new-badge">New</span>
                    <?php endif; ?>
                    <span class="notification-type"><?= e($n['type']) ?></span>
                </div>
                <p><?= e($n['message']) ?></p>
                <span class="notification-time"><?= e(notificationTimeAgo($n['created_at'])) ?></span>
            </div>

            <div class="notification-actions">
                <a class="action-link view" href="notification_open.php?id=<?= urlencode($n['id']) ?>">Open</a>
                <?php if (!$n['read']): ?>
                    <a class="action-link notification-read-link" href="notification_read.php?id=<?= urlencode($n['id']) ?>">Mark as read</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

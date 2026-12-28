<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/config/db.php';

// ?all=1 marks everything as read. ?id=N marks one notification.
if (($_GET['all'] ?? '') === '1') {
    try {
        $pdo->exec('UPDATE notifications SET is_read = 1 WHERE is_read = 0');
        redirect('notification.php?success=all-read');
    } catch (PDOException $e) {
        redirect('notification.php?error=database');
    }
}

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    redirect('notification.php');
}

$stmt = $pdo->prepare('SELECT id FROM notifications WHERE id = ? LIMIT 1');
$stmt->execute([$id]);

if (!$stmt->fetch()) {
    redirect('notification.php?error=notfound');
}

try {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$id]);
    redirect('notification.php?success=read');
} catch (PDOException $e) {
    redirect('notification.php?error=database');
}

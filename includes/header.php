<?php
require_once __DIR__ . '/icons.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';

$displayName = $_SESSION['full_name'] ?? 'Admin User';
$displayRole = $_SESSION['role'] ?? 'User';


/*
|--------------------------------------------------------------------------
| Profile Initials
|--------------------------------------------------------------------------
*/

$nameParts = preg_split(
    '/\s+/',
    trim($displayName)
);

$initials = '';

foreach (
    array_slice($nameParts, 0, 2)
    as $part
) {
    if ($part !== '') {
        $initials .= strtoupper(
            substr($part, 0, 1)
        );
    }
}

if ($initials === '') {
    $initials = 'AU';
}


/*
|--------------------------------------------------------------------------
| Notification Count
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/notification_data.php';

$headerUnreadCount =
    getUnreadNotificationCount();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= htmlspecialchars($pageTitle) ?> | AgriHub
    </title>

    <link rel="icon" type="image/png" href="assets/images/agrihub-logo.png">

    <link rel="stylesheet" href="assets/css/fonts.css?v=1">
    <link rel="stylesheet" href="assets/css/products.css?v=4">
    <link
        rel="stylesheet"
        href="assets/css/style.css?v=7"
    >

    <?php if (!empty($pageHasMap)): ?>
        <link rel="stylesheet" href="assets/map/agri-map.css?v=4">
        <script src="assets/map/agri-map.js?v=4" defer></script>
    <?php endif; ?>

</head>


<body class="app-body">
<script>if (localStorage.getItem("agrihub_theme") === "dark") document.body.classList.add("theme-dark");</script>

<div class="app-layout">


    <?php
    include __DIR__ . '/sidebar.php';
    ?>


    <main class="main-area">


        <!-- ==============================================
             TOP BAR
        =============================================== -->

        <header class="topbar">


            <!-- MOBILE MENU -->

            <div class="mobile-menu-area">

                <button
                    type="button"
                    class="mobile-menu-btn"
                    id="mobileMenuButton"
                    aria-label="Open menu"
                >
                    <?= icon('menu', 18) ?>
                </button>

            </div>


            <!-- GLOBAL SEARCH -->

            <div class="topbar-search">

                <span class="search-icon">
                    <?= icon('search', 16) ?>
                </span>

                <input
                    type="text"
                    id="globalSearch"
                    placeholder="Search farmers, crops, orders..."
                    autocomplete="off"
                >

            </div>


            <!-- TOP BAR ACTIONS -->

            <div class="topbar-actions">


                <!-- BLACK OR WHITE THEME -->

                <button type="button" class="topbar-theme" id="themeToggle" aria-label="Change between white and black" title="Change theme">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path class="fill" d="M12 4a8 8 0 0 1 0 16z"/></svg>
                </button>


                <!-- NOTIFICATIONS -->

                <a
                    href="notification.php"
                    class="topbar-notification"
                    title="Notifications"
                    aria-label="Notifications"
                >

                    <span class="topbar-bell">
                        <?= icon('bell', 18) ?>
                    </span>


                    <?php if ($headerUnreadCount > 0): ?>

                        <span class="topbar-notification-count">

                            <?= $headerUnreadCount > 9
                                ? '9+'
                                : (int) $headerUnreadCount ?>

                        </span>

                    <?php endif; ?>

                </a>


                <!-- PROFILE MENU -->

                <div class="profile-menu">

                    <button
                        type="button"
                        class="profile-button"
                        id="profileMenuButton"
                        aria-label="Open profile menu"
                    >

                        <span class="profile-avatar">

                            <?= htmlspecialchars($initials) ?>

                        </span>


                        <span class="profile-text">

                            <strong>

                                <?= htmlspecialchars(
                                    $displayName
                                ) ?>

                            </strong>

                            <small>

                                <?= htmlspecialchars(
                                    $displayRole
                                ) ?>

                            </small>

                        </span>


                        <span class="profile-chevron">
                            <?= icon('chevron', 14) ?>
                        </span>

                    </button>


                    <!-- PROFILE DROPDOWN -->

                    <div
                        class="profile-dropdown"
                        id="profileDropdown"
                    >

                        <a href="profile.php">
                            Profile / Settings
                        </a>

                        <a href="notification.php">
                            Notifications
                        </a>


                        <div class="dropdown-divider"></div>


                        <a
                            href="auth/logout.php"
                            class="dropdown-logout"
                        >
                            Logout
                        </a>

                    </div>

                </div>

            </div>

        </header>


        <!-- ==============================================
             PAGE CONTENT
        =============================================== -->

        <section class="page-content">


            <!-- PAGE HEADING -->

            <div class="page-heading">

                <div>

                    <h1>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>


                    <?php if ($pageSubtitle !== ''): ?>

                        <p>

                            <?= htmlspecialchars(
                                $pageSubtitle
                            ) ?>

                        </p>

                    <?php endif; ?>

                </div>

            </div>
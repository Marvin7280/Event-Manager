<?php
/**
 * header.php - opens the HTML page and prints the navigation bar.
 * Before including it, a page sets $pageTitle (and loads the session).
 * This file only OUTPUTS html. It must never redirect (see auth.php for that).
 */
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Event Manager';
$loggedIn  = !empty($_SESSION['user_id']);
$current   = basename($_SERVER['SCRIPT_NAME']);

// Unread total for the Messages badge (only when logged in and a connection exists)
$navUnread = ($loggedIn && isset($conn)) ? count_unread($conn, (int)$_SESSION['user_id']) : 0;

$navLinks = [
    'dashboard.php'    => 'Dashboard',
    'create_event.php' => 'Create Event',
    'search.php'       => 'Search',
    'messages.php'     => 'Messages',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Event Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="nav-inner">
        <div class="nav-left">
            <a class="brand" href="<?= $loggedIn ? 'dashboard.php' : 'login.php' ?>">Event Manager</a>

            <?php if ($loggedIn): ?>
                <nav aria-label="Main">
                    <?php foreach ($navLinks as $file => $label): ?>
                        <a href="<?= $file ?>"<?= $current === $file ? ' aria-current="page"' : '' ?>>
                            <?= $label ?>
                            <?php if ($file === 'messages.php' && $navUnread > 0): ?>
                                <span class="badge"><?= $navUnread ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>

        <div class="nav-right">
            <?php if ($loggedIn): ?>
                <a class="nav-user" href="profile.php"<?= $current === 'profile.php' ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($_SESSION['full_name'] ?? 'My Profile') ?></a>
                <a class="btn btn-secondary btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-secondary btn-sm" href="login.php">Login</a>
                <a class="btn btn-sm" href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
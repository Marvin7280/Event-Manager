<?php
/**
 * index.php - entry point of the site.
 * Sends visitors to the dashboard if logged in, otherwise to the login page.
 */
require_once 'includes/session.php';

header('Location: ' . (empty($_SESSION['user_id']) ? 'login.php' : 'dashboard.php'));
exit;
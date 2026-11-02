<?php
/**
 * delete_event.php - Deletes one of the logged-in user's own events.
 * Accepts POST only and requires a valid CSRF token. The owner is checked
 * inside the DELETE itself, so another user's id matches nothing.
 */
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// 1. Only accept POST. Opening this address in the browser (GET) does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// 2. Check the CSRF token
if (!csrf_valid()) {
    $_SESSION['flash_error'] = "Invalid request. Please try again.";
    header("Location: dashboard.php");
    exit();
}

// 3. Validate the event id
$eventId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$eventId) {
    $_SESSION['flash_error'] = "Access denied.";
    header("Location: dashboard.php");
    exit();
}

// 4. Delete the event, but only if it belongs to the logged-in user
$stmt = $conn->prepare("DELETE FROM events WHERE id = ? AND user_id = ?");
$stmt->execute([$eventId, $_SESSION['user_id']]);

// 5. rowCount() tells us whether a row was really deleted
if ($stmt->rowCount() === 1) {
    $_SESSION['flash'] = "Event deleted successfully!";
} else {
    $_SESSION['flash_error'] = "Access denied.";
}

header("Location: dashboard.php");
exit();
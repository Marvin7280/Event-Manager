<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$errors = [];

$eventid = filter_var($_GET['id'] ?? $_POST['id'], FILTER_VALIDATE_INT); // Get event ID from GET or POST and validate it

if (!$eventid) {
    $_SESSION['flash'] = "Invalid event ID.";
    header("Location: dashboard.php");
    exit();
}

// Check if the event exists and belongs to the logged-in user
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ? AND user_id = ?");
$stmt->execute([$eventid, $_SESSION['user_id']]);
$event = $stmt->fetch();

if (!$event) {
    $_SESSION['flash'] = "Event not found or access denied.";
    header("Location: dashboard.php");
    exit();
}

$title = $event['title'];
$description = $event['description'] ?? '';
$location = $event['location'];
$eventDate = date('Y-m-d\TH:i', strtotime($event['event_date'])); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $eventDate = trim($_POST['event_date']);

if ($title === "") {
        $errors[] = "Event title is required.";
    } elseif (strlen($title) > 150) {
        $errors[] = "Event title must be less than 150 characters.";
    }
    if ($description === "") {
        $errors[] = "Event description is required.";
    }
    if ($location === "") {
        $errors[] = "Event location is required.";
    }

    // Validate the event date format and ensure it's in the future
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $eventDate);
    if (!$dt){
        $errors[] = "Invalid date format. Please use the date picker.";
    } elseif ($dt <= new DateTime()) {
        $errors[] = "Event date must be in the future.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "UPDATE events SET title = ?, description = ?, location = ?, event_date = ? WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$title, $description, $location, $dt->format('Y-m-d H:i:s'), $eventid, $_SESSION['user_id']]);

        $_SESSION['flash_message'] = "Event updated successfully!";
        header("Location: dashboard.php");
        exit();
    }
}
?>

<?php
$pageTitle = 'Edit Event';                                  
require_once 'includes/header.php';
?>
<h2>Edit Event</h2>

<?php foreach ($errors as $error): ?>
    <p class="alert error"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form action="edit_event.php" method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars($eventid) ?>">
        <label for="title">Title:</label>
        <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>" required><br>

        <label for="description">Description:</label>
        <textarea id="description" name="description" required><?= htmlspecialchars($description) ?></textarea><br>

        <label for="location">Location:</label>
        <input type="text" id="location" name="location" value="<?= htmlspecialchars($location) ?>" required><br>

        <label for="event_date">Event Date:</label>
        <input type="datetime-local" id="event_date" name="event_date" value="<?= htmlspecialchars($eventDate) ?>" required><br>
        <?= csrf_field() ?>
        <button type="submit">Save Changes</button>

<?php require_once 'includes/footer.php'; ?>
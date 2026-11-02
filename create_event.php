<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$errors = [];
$title = "";
$description = "";
$location = "";
$eventDate = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $eventDate = trim($_POST['event_date']);

    // Validate inputs
    if ($title === "") {
        $errors[] = "Event title is required.";
    }
    else if (strlen($title) > 150) {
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
            "INSERT INTO events (user_id, title, description, location, event_date)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$_SESSION['user_id'], $title, $description, $location, $dt->format('Y-m-d H:i:s')]);

        $_SESSION['flash_message'] = "Event created successfully!";
        header("Location: dashboard.php");
        exit();
    }

}

//
?>

<?php
$pageTitle = 'Create Event';                                  
require_once 'includes/header.php';
?>
<h2>Create Event</h2>

<?php foreach ($errors as $err): ?>
    <p class="alert error"><?= htmlspecialchars($err) ?></p>
<?php endforeach; ?>

<form action="create_event.php" method="post">
<label for="title">Event Title: </label>
<input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>" required><br><br>
<label for="description">Event Description: </label>
<textarea id="description" name="description" required><?= htmlspecialchars($description) ?></textarea><br><br>
<label for="location">Event Location: </label>
<input type="text" id="location" name="location" value="<?= htmlspecialchars($location) ?>" required><br><br>
<label for="event_date">Event Date: </label>
<input type="datetime-local" id="event_date" name="event_date" value="<?= htmlspecialchars($eventDate) ?>" required><br><br>

<button type="submit">Create Event</button>
<?= csrf_field() ?>
</form>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<?php require_once 'includes/footer.php'; ?>
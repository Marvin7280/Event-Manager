<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';


// Fetch all upcoming events, soonest first (ID breaks ties)
$stmt = $conn->prepare(
    "SELECT e.id, e.user_id, e.title, e.description, e.location,
            e.event_date, e.created_at, e.updated_at, u.full_name
     FROM events e
     JOIN users u ON e.user_id = u.id
     WHERE e.event_date >= NOW()
     ORDER BY e.event_date ASC, e.id ASC"
);
$stmt->execute();
$events = $stmt->fetchAll(); // All events as an array of associative arrays
?>
<?php
$pageTitle = 'Dashboard';                       
$pageScripts = ['js/validation.js'];            
require_once 'includes/header.php';
?>

    <h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2>

    <?php if (isset($_SESSION['flash'])): ?>
        <p class="alert success"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <p class="alert error"><?= htmlspecialchars($_SESSION['flash_error']) ?></p>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

  <p><a class="btn" href="create_event.php">+ Create New Event</a></p>

    <h3>Upcoming Events</h3>
        <?php if (count($events) > 0): ?>
            <ul class="event-list">
                <?php foreach ($events as $event): ?>
                    <li>
                        <strong><?= htmlspecialchars($event['title']) ?></strong><br>
                        Description: <?= nl2br(htmlspecialchars($event['description'] ?? '')) ?><br>
                        Location: <?= htmlspecialchars($event['location']) ?><br>
                        Date: <?= htmlspecialchars(date('Y-m-d H:i', strtotime($event['event_date']))) ?><br>
                        Created by: <a href="<?= $event['user_id'] == $_SESSION['user_id'] ? 'profile.php' : // Link to the creator's profile
                        'view_profile.php?id=' . (int)$event['user_id'] ?>"><?= htmlspecialchars($event['full_name']) ?></a>
                        on <?= htmlspecialchars(date('Y-m-d H:i', strtotime($event['created_at']))) ?><br>
 
                        <?php if (!empty($event['updated_at'])): ?>
                            Last updated: <?= htmlspecialchars(date('Y-m-d H:i', strtotime($event['updated_at']))) ?><br>
                        <?php endif; ?>

                        <?php if ($event['user_id'] == $_SESSION['user_id']): ?>
                            <div class="event-actions">
                                <a class="btn btn-secondary btn-sm" href="edit_event.php?id=<?= (int)$event['id'] ?>">Edit</a>
                                <form class="inline-form" action="delete_event.php" method="post"
                                        onsubmit="return confirm('Delete this event? This cannot be undone.');">
                                    <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No upcoming events found.</p>
        <?php endif; ?>

    <p><a href="logout.php">Logout</a></p>
<?php require_once 'includes/footer.php'; ?>
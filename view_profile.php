<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Validate the id from the address
$userId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!$userId) {
    $_SESSION['flash_error'] = "User not found.";
    header("Location: dashboard.php");
    exit();
}

// Use your normal profile page instead where you can view and edit if profile is yours
if ($userId == $_SESSION['user_id']) {
    header("Location: profile.php");
    exit();
}

// Fetch ONLY the public columns
$stmt = $conn->prepare(
    "SELECT id, full_name, profile_image, created_at FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_error'] = "User not found.";
    header("Location: dashboard.php");
    exit();
}

// How many events they have created
$stmt = $conn->prepare("SELECT COUNT(*) FROM events WHERE user_id = ?");
$stmt->execute([$userId]);
$eventCount = $stmt->fetchColumn();

// Their upcoming events, soonest first
$stmt = $conn->prepare(
    "SELECT title, location, event_date
     FROM events
     WHERE user_id = ? AND event_date >= NOW()
     ORDER BY event_date ASC, id ASC
     LIMIT 20"
);
$stmt->execute([$userId]);
$events = $stmt->fetchAll();

$hasImage = !empty($user['profile_image'])
            && is_file(__DIR__ . '/uploads/' . $user['profile_image']);
?>
<?php
$pageTitle = $user['full_name'];
require_once 'includes/header.php';
?>
    <h2><?= htmlspecialchars($user['full_name']) ?></h2>

    <?php if ($hasImage): ?>
        <img src="uploads/<?= htmlspecialchars($user['profile_image']) ?>"
             alt="Profile picture of <?= htmlspecialchars($user['full_name']) ?>"
             width="150" height="150"
             style="object-fit:cover; border-radius:50%;">
    <?php else: ?>
        <div style="width:150px; height:150px; border-radius:50%; background:#ccc;
                    display:flex; align-items:center; justify-content:center; font-size:60px;">
            <?= htmlspecialchars(strtoupper(mb_substr($user['full_name'], 0, 1))) ?>
        </div>
    <?php endif; ?>

    <p><strong>Member since:</strong> <?= htmlspecialchars(date('d M Y', strtotime($user['created_at']))) ?></p>
    <p><strong>Events created:</strong> <?= (int)$eventCount ?></p>

    <h3>Upcoming events</h3>
    <?php if (empty($events)): ?>
        <p>No upcoming events.</p>
    <?php else: ?>
        <ul class="event-list">
            <?php foreach ($events as $event): ?>
                <li>
                    <strong><?= htmlspecialchars($event['title']) ?></strong><br>
                    Location: <?= htmlspecialchars($event['location']) ?><br>
                    Date: <?= htmlspecialchars(date('Y-m-d H:i', strtotime($event['event_date']))) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p><a href="conversation.php?user=<?= (int)$user['id'] ?>">Send message</a></p>

    <p>
        <a href="search.php">Back to Search</a> |
        <a href="dashboard.php">Dashboard</a>
    </p>
</body>
</html>
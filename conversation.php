<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$me = (int)$_SESSION['user_id'];

// The OTHER person's id comes from the address
$otherId = filter_var($_GET['user'] ?? '', FILTER_VALIDATE_INT);


if (!$otherId or $otherId === $me) {
    $_SESSION['flash_error'] = "User not found.";
    header("Location: dashboard.php");
    exit();
}

// Verify that the other person exists, using the public columns
$stmt = $conn->prepare("SELECT id, full_name, profile_image FROM users WHERE id = ?");
$stmt->execute([$otherId]);
$other = $stmt->fetch();

if (!$other) {
    $_SESSION['flash_error'] = "User not found.";
    header("Location: dashboard.php");
    exit();
}

$errors = [];
$body   = "";

// Sending a message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $body = trim($_POST['body'] ?? '');
    if ($body === '') {
        $errors[] = "Please type a message.";
    } elseif (mb_strlen($body) > 1000) {
        $errors[] = "Message must be 1000 characters or fewer.";
    }

    if (empty($errors)) {
        // The sender is ALWAYS the logged-in user, never a form field
        $stmt = $conn->prepare(
            "INSERT INTO messages (sender_id, receiver_id, body) VALUES (?, ?, ?)"
        );
        $stmt->execute([$me, $otherId, $body]);

        $_SESSION['flash'] = "Message sent.";
        header("Location: conversation.php?user=" . $otherId);
        exit();
    }
}

// Mark messages FROM them TO me as read
$stmt = $conn->prepare(
    "UPDATE messages SET read_at = NOW()
     WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL"
);
$stmt->execute([$otherId, $me]);

// Load the thread: the 200 most recent messages between the two of us, oldest first
$stmt = $conn->prepare(
    "SELECT * FROM (
         SELECT id, sender_id, body, created_at
         FROM messages
         WHERE (sender_id = ? AND receiver_id = ?)
            OR (sender_id = ? AND receiver_id = ?)
         ORDER BY created_at DESC, id DESC
         LIMIT 200
     ) AS recent
     ORDER BY created_at ASC, id ASC"
);
$stmt->execute([$me, $otherId, $otherId, $me]);
$messages = $stmt->fetchAll();

$hasImage = !empty($other['profile_image'])
            && is_file(__DIR__ . '/uploads/' . $other['profile_image']);
?>
<?php
$pageTitle = 'Chat with ' . $other['full_name'];
$pageScripts = ['js/conversation.js'];                              
require_once 'includes/header.php';
?>
    <h2>
        <?php if ($hasImage): ?>
            <img src="uploads/<?= htmlspecialchars($other['profile_image']) ?>" alt=""
                 width="40" height="40" style="object-fit:cover; border-radius:50%; vertical-align:middle;">
        <?php endif; ?>
        Chat with <a href="view_profile.php?id=<?= (int)$other['id'] ?>"><?= htmlspecialchars($other['full_name']) ?></a>
    </h2>

    <?php if (isset($_SESSION['flash'])): ?>
        <p class="alert success"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php foreach ($errors as $err): ?>
        <p class="alert error"><?= htmlspecialchars($err) ?></p>
    <?php endforeach; ?>

    <div id="thread">
        <?php if (empty($messages)): ?>
            <p>No messages yet.</p>
        <?php endif; ?>

        <?php foreach ($messages as $m): ?>
            <div class="msg <?= $m['sender_id'] == $me ? 'mine' : 'theirs' ?>">
                <?= nl2br(htmlspecialchars($m['body'])) ?>
                <span class="time"><?= htmlspecialchars(date('d M Y, H:i', strtotime($m['created_at']))) ?></span>
            </div>
            <div class="clear"></div>
        <?php endforeach; ?>
    </div>

    <form action="conversation.php?user=<?= (int)$otherId ?>" method="post" >
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <textarea name="body" rows="3" maxlength="1000" style="width:100%;" placeholder="Type a message..." required><?= htmlspecialchars($body) ?></textarea>
        <button type="submit">Send</button>
        <?= csrf_field() ?>
    </form>


<?php require_once 'includes/footer.php'; ?>
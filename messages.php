<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$me = (int)$_SESSION['user_id'];

// One row per conversation partner, with the latest message and an unread count.
// "$me" is bound to every ? below, so only MY conversations can ever appear.
$stmt = $conn->prepare(
    "SELECT u.id, u.full_name, u.profile_image,
            m.body, m.created_at, m.sender_id,
            (SELECT COUNT(*) FROM messages x
              WHERE x.sender_id = u.id AND x.receiver_id = ? AND x.read_at IS NULL) AS unread
     FROM messages m
     JOIN (
         SELECT MAX(id) AS last_id
         FROM messages
         WHERE sender_id = ? OR receiver_id = ?
         GROUP BY IF(sender_id = ?, receiver_id, sender_id)
     ) latest ON latest.last_id = m.id
     JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
     ORDER BY m.id DESC"
);
$stmt->execute([$me, $me, $me, $me, $me]);
$conversations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<?php
$pageTitle = 'Messages';                                  
require_once 'includes/header.php';
?>

    <p><a href="dashboard.php">Dashboard</a> | <a href="search.php">Search users</a></p>

    <h2>Messages</h2>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <p class="alert error"><?= htmlspecialchars($_SESSION['flash_error']) ?></p>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (empty($conversations)): ?>
        <p>You have no conversations yet. <a href="search.php">Find someone to message.</a></p>
    <?php endif; ?>

    <?php foreach ($conversations as $c): ?>
        <?php
            $hasImage = !empty($c['profile_image'])
                        && is_file(__DIR__ . '/uploads/' . $c['profile_image']);

            // One-line preview: collapse line breaks and shorten long messages
            $preview = preg_replace('/\s+/', ' ', $c['body']);
            $preview = mb_strimwidth($preview, 0, 60, '…');
            if ($c['sender_id'] == $me) {
                $preview = 'You: ' . $preview;
            }

            // Today: show the time. Earlier: show the date.
            $ts   = strtotime($c['created_at']);
            $when = (date('Y-m-d', $ts) === date('Y-m-d')) ? date('H:i', $ts) : date('d M', $ts);
        ?>
        <a class="conv <?= $c['unread'] > 0 ? 'unread-row' : '' ?>"
           href="conversation.php?user=<?= (int)$c['id'] ?>">

            <?php if ($hasImage): ?>
                <img class="avatar" src="uploads/<?= htmlspecialchars($c['profile_image']) ?>" alt="">
            <?php else: ?>
                <span class="avatar"><?= htmlspecialchars(strtoupper(mb_substr($c['full_name'], 0, 1))) ?></span>
            <?php endif; ?>

            <span class="info">
                <span class="name"><?= htmlspecialchars($c['full_name']) ?></span><br>
                <span class="conv-preview"><?= htmlspecialchars($preview) ?></span>
            </span>

            <span>
                <span class="when"><?= htmlspecialchars($when) ?></span><br>
                <?php if ($c['unread'] > 0): ?>
                    <span class="badge"><?= (int)$c['unread'] ?></span>
                <?php endif; ?>
            </span>
        </a>
    <?php endforeach; ?>
<?php require_once 'includes/footer.php'; ?>
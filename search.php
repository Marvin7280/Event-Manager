<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$q        = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$users    = [];
$events   = [];
$errors   = [];
$searched = ($q !== '');

if ($searched) {
    if (mb_strlen($q) > 100) {
        $errors[]  = "Search text must be 100 characters or fewer.";
        $searched  = false;
    } else {
        $users  = search_users($conn, $q);
        $events = search_events($conn, $q);
    }
}
?>
<?php
$pageTitle = 'Search';
$pageScripts = ['js/live-seaarch.js'];                                  
require_once 'includes/header.php';
?>
    <h2>Search</h2>

    <?php foreach ($errors as $err): ?>
        <p class="alert error"><?= htmlspecialchars($err) ?></p>
    <?php endforeach; ?>

    <form id="searchForm" action="search.php" method="get">
        <label for="q">Search users and events: </label>
        <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>" maxlength="100" autocomplete="off">
        <button type="submit">Search</button>
    </form>

    <p id="search-status" class="status" aria-live="polite"></p>

    <div id="results">
    <?php if ($searched): ?>

        <h3>Users (<?= count($users) ?>)</h3>
        <?php if (empty($users)): ?>
            <p>No users found.</p>
        <?php else: ?>
            <ul class="user-list">
                <?php foreach ($users as $u): ?>
                    <?php $img = profile_image_url($u['profile_image']); ?>
                    <li class="user-row">
                        <?php if ($img): ?>
                            <img class="avatar-sm" src="<?= htmlspecialchars($img) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar-sm"><?= htmlspecialchars(strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span>
                        <?php endif; ?>

                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span><a href="profile.php"><?= htmlspecialchars($u['full_name']) ?></a> (you)</span>
                        <?php else: ?>
                            <a href="view_profile.php?id=<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3>Events (<?= count($events) ?>)</h3>
        <?php if (empty($events)): ?>
            <p>No events found.</p>
        <?php else: ?>
            <ul class="event-list">
                <?php foreach ($events as $e): ?>
                    <li>
                        <strong><?= htmlspecialchars($e['title']) ?></strong><br>
                        Location: <?= htmlspecialchars($e['location']) ?><br>
                        Date: <?= htmlspecialchars(date('Y-m-d H:i', strtotime($e['event_date']))) ?>
                        <?php if (strtotime($e['event_date']) < time()): ?><em>(past event)</em><?php endif; ?><br>
                        Created by: <?= htmlspecialchars($e['full_name']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

    <?php else: ?>
        <p>Type a name, event title, or location to search.</p>
    <?php endif; ?>
    </div>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <script src="js/live-search.js"></script>
</body>
</html>
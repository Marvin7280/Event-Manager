<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$token   = $_GET['token'] ?? $_POST['token'] ?? '';
$errors  = [];
$success = false;

// Find a token that is unused and not expired
$stmt = $conn->prepare(
    "SELECT id, user_id FROM password_resets
     WHERE token_hash = ? AND used = 0 AND expires_at > NOW()"
);
$stmt->execute([hash('sha256', $token)]);
$reset = $stmt->fetch();

if (!$reset) {
    $errors[] = "This reset link is invalid or has expired.";

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    if (strlen($password) > 72) {
        $errors[] = "Password must be 72 characters or fewer.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$newHash, $reset['user_id']]);

        $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
        $stmt->execute([$reset['id']]);

        // Log the user in straight away
        $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE id = ?");
        $stmt->execute([$reset['user_id']]);
        $user = $stmt->fetch();

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];

        $success = true;
    }
}
?>
<?php
$pageTitle = 'Reset Password';                                  
require_once 'includes/header.php';
?>
<body>
    <h2>Reset Password</h2>

    <?php foreach ($errors as $err): ?>
        <p class="alert error"><?= htmlspecialchars($err) ?></p>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <p class="alert success">Password reset successful!</p>
        <p><a href="dashboard.php">Go to Dashboard</a></p>

    <?php elseif ($reset): ?>
        <form action="reset_password.php" method="post">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <label for="password">New Password: </label>
            <input type="password" id="password" name="password" minlength="8" required><br><br>

            <label for="confirm">Confirm New Password: </label>
            <input type="password" id="confirm" name="confirm" minlength="8" required><br><br>

            <button type="submit">Reset Password</button>

        <?= csrf_field() ?>
        </form>

    <?php else: ?>
        <p><a href="forgotpassword.php">Request a new link</a></p>
    <?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
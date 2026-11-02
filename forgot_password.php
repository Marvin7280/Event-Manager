<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$errors = [];
$message   = "";
$resetLink = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {

    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token     = bin2hex(random_bytes(32));
        $tokenhash = hash('sha256', $token);

        $stmt = $conn->prepare(
            "INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))"
        );
        $stmt->execute([$user['id'], $tokenhash]);

        $resetLink = "reset_password.php?token=" . $token;
    }

    // Same message whether or not the email exists
    $message = "If an account with that email exists, a password reset link has been generated.";
}
?>

<?php
$pageTitle = 'Forgot Password';                                  
require_once 'includes/header.php';
?>
    <h2>Forgot Password</h2>

    <?php if ($message): ?>
        <p class="alert success"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($resetLink): ?>
        <p>No mail server on localhost, so here is your link: <a href="<?= htmlspecialchars($resetLink) ?>">Click here to reset your password</a></p>
    <?php endif; ?>

    <form action="forgot_password.php" method="POST">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required>
        <button type="submit">Send Reset Link</button>
        <?= csrf_field() ?>
    </form>

    <p><a href="login.php">Back to Login</a></p>
<?php require_once 'includes/footer.php'; ?>
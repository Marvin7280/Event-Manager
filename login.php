<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';


if (isset($_SESSION['user_id'])) { // Check if the user is already logged in
    header("Location: dashboard.php");
    exit();
}

$errors = [];
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) { 
        $errors[] = "Email and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(); // Fetch the user record from the database

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            header("Location: dashboard.php");
            exit();
        } else {
            $errors[] = "Invalid email or password.";
        }
    }
}

?>

<?php
$pageTitle = 'Login';
require_once 'includes/header.php';
?>
    <h2>Login</h2>

    <?php foreach ($errors as $err): ?>
        <p class="alert error"><?= htmlspecialchars($err) ?></p>
    <?php endforeach; ?>

    <form action="login.php" method="post">
        <?= csrf_field() ?>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars($email) ?>" required>

        <label for="password">Password</label>
        <input type="password" name="password" id="password" required>

        <button type="submit" name="Login">Login</button>
    </form>

    <p>
        No account? <a href="register.php">Register</a><br>
        <a href="forgot_password.php">Forgot Password</a>
    </p>
<?php require_once 'includes/footer.php'; ?>

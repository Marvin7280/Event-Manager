<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$errors = [];
$success = "";
$fname = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') { 

    if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

$fname = trim($_POST['fname']);
$email = trim($_POST['email']);
$password = $_POST['password'];

if ($fname === ""){
    $errors[] = "Full name is required.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid format.";
}

    if (strlen($password) < 8) { // Check password length
        $errors[] = "Password must be at least 8 characters long.";
    }

    if (mb_strlen($fname) > 100) {
        $errors[] = "Full name must be 100 characters or fewer.";
    }
    if (strlen($email) > 150) {
        $errors[] = "Email must be 150 characters or fewer.";
    }
    if (strlen($password) > 72) {
        $errors[] = "Password must be 72 characters or fewer.";
    }

    $imageName = null;

    if (empty($errors)) {
        try {
            $imageName = save_profile_image($_FILES['profile'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
        if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, profile_image) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $fname,
                $email,
                $hashedPassword,
                $imageName
            ]);

            $success = "Registration successful!";
            $fname = "";
            $email = "";

        } catch (PDOException $e) {
            // Remove the picture we already saved, since no user was created
            if ($imageName !== null) {
                unlink(__DIR__ . '/uploads/' . $imageName);
            }

            if ($e->errorInfo[1] == 1062) {          // 1062 = duplicate entry
                $errors[] = "That email address is already registered.";
            } else {
                $errors[] = "Something went wrong. Please try again.";
            }
        }
        }
}
    ?>

<?php
$pageTitle = 'Register';                       
$pageScripts = ['js/validation.js', 'js/image-preview.js'];            
require_once 'includes/header.php';
?>
    <h2> Registration Form</h2>
    <?php foreach ($errors as $err): ?>
    <p class="alert error"><?= htmlspecialchars($err) ?></p>
<?php endforeach; ?>

<?php if ($success): ?>
    <p class="alert success"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>
    <form id="registerForm" action="register.php" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <label for="fname">Full Name: </label>
        <input type="text" id="fname" name="fname" value="<?= htmlspecialchars($fname) ?>" required>
        <span class="field-error" id="fname-error"></span>

        <label for="email">Email: </label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        <span class="field-error" id="email-error"></span>

        <label for="password">Password: </label>
        <input type="password" id="password" name="password" required>
        <span class="field-error" id="password-error"></span>

        <label for="profile">Profile Picture: </label>
        <input type="file" id="profile" name="profile" accept="image/jpeg, image/png, image/gif" data-preview="profile-preview">
        <span class="field-error" id="profile-error"></span>
        <img id="profile-preview" class="preview" alt="Preview of the chosen profile picture" hidden>

        <button type="submit" name="submit">Register</button>
    </form>

    <p>
        If you already have an account, please <a href="login.php">Login</a><br>
    </p>
    <script src="js/validation.js"></script>
    <script src="js/image-preview.js"></script>
<?php require_once 'includes/footer.php'; ?>
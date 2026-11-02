<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$errors = [];

// Load the current details
$stmt = $conn->prepare("SELECT full_name, email, profile_image FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: logout.php");
    exit();
}

$fname = $user['full_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_valid()) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    // CSRF check
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = "Invalid request. Please try again.";
    }

    // Validate the name
    $fname = trim($_POST['fname'] ?? '');
    if ($fname === "") {
        $errors[] = "Full name is required.";
    } elseif (mb_strlen($fname) > 100) {
        $errors[] = "Full name must be 100 characters or fewer.";
    }

// Save a new picture only if one was selected
    $newImage = null;
    $uploadError = $_FILES['profile']['error'] ?? UPLOAD_ERR_NO_FILE;

    if (empty($errors) && $uploadError !== UPLOAD_ERR_NO_FILE) {
        try {
            $newImage = save_profile_image($_FILES['profile']);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    // Update the database
    if (empty($errors)) {
        $imageToStore = $newImage ?? $user['profile_image'];   // keep the old one if no new file

        try {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, profile_image = ? WHERE id = ?");
            $stmt->execute([$fname, $imageToStore, $_SESSION['user_id']]);

            // Success: now it is safe to remove the OLD picture file
            if ($newImage !== null && !empty($user['profile_image'])) {
                $oldFile = __DIR__ . '/uploads/' . basename($user['profile_image']);
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }

            $_SESSION['full_name'] = $fname;                   // keep the session name up to date
            $_SESSION['flash']     = "Profile updated successfully!";
            header("Location: profile.php");
            exit();

        } catch (PDOException $e) {
            // The update failed: remove the NEW file we just saved
            if ($newImage !== null) {
                unlink(__DIR__ . '/uploads/' . $newImage);
            }
            $errors[] = "Something went wrong. Please try again.";
        }
    }
}

$hasImage = !empty($user['profile_image'])
            && is_file(__DIR__ . '/uploads/' . $user['profile_image']);
?>

<?php
$pageTitle = 'Edit Profile';
$pageScripts = ['js/image-preview.js'];                                
require_once 'includes/header.php';
?>

<body>
    <h2>Edit Profile</h2>

    <?php foreach ($errors as $err): ?>
        <p class="alert error"><?= htmlspecialchars($err) ?></p>
    <?php endforeach; ?>

    <?php if ($hasImage): ?>
        <p>Current picture:</p>
        <img src="uploads/<?= htmlspecialchars($user['profile_image']) ?>" alt="Current profile picture"
             width="100" height="100" style="object-fit:cover; border-radius:50%;">
    <?php endif; ?>

    <form action="edit_profile.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

        <label for="fname">Full Name: </label>
        <input type="text" id="fname" name="fname" value="<?= htmlspecialchars($fname) ?>" required><br><br>

        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?> (cannot be changed)</p>

        <label for="profile">New Profile Picture: </label>
        <input type="file" id="profile" name="profile" accept="image/jpeg, image/png, image/gif" data-preview="profile-preview"><br>
        <img id="profile-preview" class="preview" alt="Preview of the new profile picture" hidden>
        <small>Leave empty to keep your current picture.</small><br><br>

        <button type="submit">Save Changes</button>

        <?= csrf_field() ?>
    </form>

    <p><a href="profile.php">Cancel</a></p>
    <script src="js/image-preview.js"></script>
<?php require_once 'includes/footer.php'; ?>
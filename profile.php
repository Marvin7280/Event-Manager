<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$stmt = $conn->prepare("SELECT full_name, email, profile_image, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['flash_error'] = "User not found.";
    header("Location: dashboard.php");
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM events WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$eventCount = $stmt->fetchColumn();

$hasImage = !empty($user['profile_image'])
        && file_exists( __DIR__ . '/uploads/' . $user['profile_image']);


?>

<?php
$pageTitle = 'My Profile';                                  
require_once 'includes/header.php';
?>
    <?php if ($hasImage): ?>
        <img src="uploads/<?php echo htmlspecialchars($user['profile_image']); ?>
        " alt="Profile Picture" width="150" style=" object-fit: cover;border-radius: 50%;">
    <?php else: ?>
        <div style="width: 150px; height: 150px; background-color: #ccc; 
        border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size:60px;">
        <?=  htmlspecialchars(strtoupper(mb_substr($user['full_name'], 0, 1))) ?>
        </div>
    <?php endif; ?>

    <h2>My Profile</h2>

    <?php if (isset($_SESSION['flash'])): ?>
        <p class="alert success"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
    <p><strong>Profile Picture:</strong> <?php echo htmlspecialchars($user['profile_image']); ?></p>
    <p><strong>Member Since:</strong> <?php echo htmlspecialchars($user['created_at']); ?></p>

    <p>
    <a href="edit_profile.php">Edit Profile</a> |
    <a href="dashboard.php">Back to Dashboard</a> |
    <a href="logout.php">Logout</a>
    </p>
<?php require_once 'includes/footer.php'; ?>
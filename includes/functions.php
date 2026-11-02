<?php


require_once('db.php');

function save_profile_image(array $file): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error: ' . $file['error']);
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        throw new RuntimeException('File size exceeds the limit of 4MB.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        // Second, independent check: the file must have a readable image header
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException("The uploaded file is not a valid image.");
    }
    $mime = $fileInfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];

    if (!isset($allowed[$mime])){
        throw new RuntimeException('Invalid file format. Only JPEG, PNG, and GIF are allowed.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) { 
        throw new RuntimeException("Failed to save profile picture.");
    }
    return $name;
    
    }

    function count_unread(PDO $conn, int $userId): int
{
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL"
    );
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// Returns this session's CSRF token, creating it on first use.

function csrf_token(): string
{
    require_once __DIR__ . '/session.php';

    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Returns the hidden input to place inside every POST form.
 
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}

// True only if the submitted token matches this session's token.

function csrf_valid(): bool
{
    return isset($_SESSION['csrf'], $_POST['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/**
 * Builds a LIKE pattern from user text. The user's own % and _ are escaped
 * so they search as plain characters instead of acting as wildcards.
 */
function like_pattern(string $text): string
{
    return '%' . addcslashes($text, '\\%_') . '%';
}

/**
 * Finds users by name (never by email). Returns id, full_name, profile_image.
 */
function search_users(PDO $conn, string $q): array
{
    $stmt = $conn->prepare(
        "SELECT id, full_name, profile_image
         FROM users
         WHERE full_name LIKE ?
         ORDER BY full_name ASC
         LIMIT 50"
    );
    $stmt->execute([like_pattern($q)]);
    return $stmt->fetchAll();
}

/**
 * Finds events by title, location or description.
 */
function search_events(PDO $conn, string $q): array
{
    $like = like_pattern($q);
    $stmt = $conn->prepare(
        "SELECT e.id, e.title, e.location, e.event_date, u.full_name
         FROM events e
         JOIN users u ON u.id = e.user_id
         WHERE e.title LIKE ? OR e.location LIKE ? OR e.description LIKE ?
         ORDER BY e.event_date ASC, e.id ASC
         LIMIT 50"
    );
    $stmt->execute([$like, $like, $like]);
    return $stmt->fetchAll();
}

/**
 * Returns the web path of a profile picture, or null if there is none
 * (no file name stored, or the file is missing from uploads/).
 */
function profile_image_url(?string $file): ?string
{
    if (empty($file)) {
        return null;
    }
    $file = basename($file);                               // strip any folder parts
    if (!is_file(__DIR__ . '/../uploads/' . $file)) {
        return null;
    }
    return 'uploads/' . rawurlencode($file);
}

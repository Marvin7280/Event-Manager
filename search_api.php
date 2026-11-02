<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// we do NOT use auth.php here, because it would redirect to an HTML page
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

$q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';

if (mb_strlen($q) > 100) {
    http_response_code(400);
    echo json_encode(['error' => 'query_too_long']);
    exit;
}

if ($q === '') {
    echo json_encode(['users' => [], 'events' => []]);
    exit;
}

$users = [];
foreach (search_users($conn, $q) as $u) {
    $users[] = [
        'id'    => (int)$u['id'],
        'name'  => $u['full_name'],
        'image' => profile_image_url($u['profile_image']),
        'me'    => ((int)$u['id'] === (int)$_SESSION['user_id']),
    ];
}

$events = [];
foreach (search_events($conn, $q) as $e) {
    $ts = strtotime($e['event_date']);
    $events[] = [
        'title'    => $e['title'],
        'location' => $e['location'],
        'date'     => date('Y-m-d H:i', $ts),
        'past'     => ($ts < time()),
        'creator'  => $e['full_name'],
    ];
}

echo json_encode(['users' => $users, 'events' => $events]);
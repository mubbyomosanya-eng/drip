<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'videos';

if (empty($query)) {
    echo json_encode(['results' => []]);
    exit;
}

$search_term = "%$query%";
$results = [];

if ($type === 'videos') {
    // Search videos
    $stmt = $conn->prepare("
        SELECT v.*, u.username 
        FROM videos v
        JOIN users u ON v.user_id = u.id
        WHERE v.title LIKE ? OR v.description LIKE ?
        ORDER BY v.created_at DESC
        LIMIT 50
    ");
    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();
    $videos = $stmt->get_result();
    
    while ($video = $videos->fetch_assoc()) {
        $results[] = [
            'type' => 'video',
            'id' => $video['id'],
            'title' => $video['title'],
            'username' => $video['username'],
            'video_path' => $video['video_path'],
            'drip_count' => getVideoDripCount($video['id'])
        ];
    }
} else {
    // Search users
    $stmt = $conn->prepare("
        SELECT id, username, avatar, total_drip_points, bio
        FROM users
        WHERE username LIKE ?
        ORDER BY total_drip_points DESC
        LIMIT 50
    ");
    $stmt->bind_param("s", $search_term);
    $stmt->execute();
    $users = $stmt->get_result();
    
    while ($user = $users->fetch_assoc()) {
        $results[] = [
            'type' => 'user',
            'id' => $user['id'],
            'username' => $user['username'],
            'avatar' => $user['avatar'],
            'drip_points' => $user['total_drip_points'],
            'bio' => $user['bio']
        ];
    }
}

echo json_encode(['results' => $results]);
?>
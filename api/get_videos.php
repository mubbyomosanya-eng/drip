<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('error' => 'Not authenticated'));
    exit;
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$user_id = $_SESSION['user_id'];
$videos = array();

$stmt = $conn->prepare("
    SELECT v.id, v.user_id, v.title, v.description, v.video_path, v.created_at,
           u.username, u.avatar
    FROM videos v
    JOIN users u ON v.user_id = u.id
    ORDER BY v.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();

$stmt->bind_result($id, $vid_user_id, $title, $description, $video_path, $created_at, $username, $avatar);

while ($stmt->fetch()) {
    $drip_count = getVideoDripCount($id);
    $user_dripped = hasUserDripped($user_id, $id);
    
    $videos[] = array(
        'id' => $id,
        'video_path' => $video_path,
        'title' => $title,
        'description' => $description,
        'username' => $username,
        'avatar' => $avatar,
        'drip_count' => formatNumber($drip_count),
        'comment_count' => '0',
        'user_dripped' => $user_dripped,
        'created_at' => timeAgo($created_at)
    );
}

echo json_encode(array(
    'videos' => $videos,
    'has_more' => count($videos) === $limit
));
?>
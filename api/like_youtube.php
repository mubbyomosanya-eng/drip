<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('error' => 'Not authenticated'));
    exit;
}

$user_id = $_SESSION['user_id'];
$youtube_id = isset($_POST['youtube_id']) ? $_POST['youtube_id'] : '';

if (empty($youtube_id)) {
    echo json_encode(array('error' => 'Invalid YouTube ID'));
    exit;
}

// Get creator ID
$result = $conn->query("SELECT setting_value FROM app_settings WHERE setting_key = 'creator_user_id'");
$row = $result->fetch_assoc();
$creator_id = $row['setting_value'];

// Check if already liked
$check = $conn->prepare("SELECT id FROM youtube_likes WHERE user_id = ? AND youtube_id = ?");
$check->bind_param("is", $user_id, $youtube_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // Unlike
    $delete = $conn->prepare("DELETE FROM youtube_likes WHERE user_id = ? AND youtube_id = ?");
    $delete->bind_param("is", $user_id, $youtube_id);
    $delete->execute();
    $delete->close();
    
    // Remove point from creator
    $conn->query("UPDATE users SET total_drip_points = total_drip_points - 1 WHERE id = $creator_id");
    
    $action = 'unliked';
} else {
    // Like
    $insert = $conn->prepare("INSERT INTO youtube_likes (user_id, youtube_id) VALUES (?, ?)");
    $insert->bind_param("is", $user_id, $youtube_id);
    $insert->execute();
    $insert->close();
    
    // Add point to creator
    $conn->query("UPDATE users SET total_drip_points = total_drip_points + 1 WHERE id = $creator_id");
    
    $action = 'liked';
}
$check->close();

// Get new like count
$count = $conn->prepare("SELECT COUNT(*) as count FROM youtube_likes WHERE youtube_id = ?");
$count->bind_param("s", $youtube_id);
$count->execute();
$count->bind_result($like_count);
$count->fetch();
$count->close();

echo json_encode(array(
    'success' => true,
    'action' => $action,
    'new_count' => formatNumber($like_count)
));
?>
<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('error' => 'Not authenticated'));
    exit;
}

$user_id = $_SESSION['user_id'];
$video_id = isset($_POST['video_id']) ? (int)$_POST['video_id'] : 0;

if (!$video_id) {
    echo json_encode(array('error' => 'Invalid video ID'));
    exit;
}

// Check if user already dripped
$stmt = $conn->prepare("SELECT id FROM drips WHERE user_id = ? AND video_id = ?");
$stmt->bind_param("ii", $user_id, $video_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Unlike - DELETE
    $stmt = $conn->prepare("DELETE FROM drips WHERE user_id = ? AND video_id = ?");
    $stmt->bind_param("ii", $user_id, $video_id);
    $stmt->execute();
    $action = 'undripped';
} else {
    // Like - INSERT
    $stmt = $conn->prepare("INSERT INTO drips (user_id, video_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $video_id);
    $stmt->execute();
    $action = 'dripped';
}

// Get new drip count using function from functions.php
$new_count = getVideoDripCount($video_id);

echo json_encode(array(
    'success' => true,
    'action' => $action,
    'new_count' => formatNumber($new_count),
    'raw_count' => $new_count
));

// After successful DRIP
if ($action == 'dripped') {
    // Get video owner
    $stmt = $conn->prepare("SELECT user_id FROM videos WHERE id = ?");
    $stmt->bind_param("i", $video_id);
    $stmt->execute();
    $stmt->bind_result($video_owner);
    $stmt->fetch();
    $stmt->close();
    
    if ($video_owner != $user_id) {
        // Get current user's username
        $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($username);
        $stmt->fetch();
        $stmt->close();
        
        // Send notification
        require_once '../includes/notifications.php';
        sendPushNotification(
            $video_owner,
            'New DRIP!',
            '@' . $username . ' dripped your video',
            array('video_id' => $video_id, 'type' => 'drip')
        );
    }
}
?>
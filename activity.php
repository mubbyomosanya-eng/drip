<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user's videos that received drips - FIXED: No get_result()
$stmt = $conn->prepare("
    SELECT d.*, v.title, v.video_path, u.username, u.id as uploader_id, u.avatar
    FROM drips d
    JOIN videos v ON d.video_id = v.id
    JOIN users u ON d.user_id = u.id
    WHERE v.user_id = ?
    ORDER BY d.created_at DESC
    LIMIT 50
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Bind results for drips
$stmt->bind_result($drip_id, $drip_user_id, $drip_video_id, $drip_created_at, 
                   $video_title, $video_path, $drip_username, $uploader_id, $avatar);

// Fetch all drips into array
$drips_activity = array();
while ($stmt->fetch()) {
    $drips_activity[] = array(
        'id' => $drip_id,
        'user_id' => $drip_user_id,
        'video_id' => $drip_video_id,
        'created_at' => $drip_created_at,
        'title' => $video_title,
        'video_path' => $video_path,
        'username' => $drip_username,
        'uploader_id' => $uploader_id,
        'avatar' => $avatar
    );
}

// Get comments on user's videos - FIXED: No get_result()
$stmt2 = $conn->prepare("
    SELECT c.*, v.title, v.video_path, u.username, u.id as commenter_id, u.avatar
    FROM comments c
    JOIN videos v ON c.video_id = v.id
    JOIN users u ON c.user_id = u.id
    WHERE v.user_id = ?
    ORDER BY c.created_at DESC
    LIMIT 50
");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();

// Bind results for comments
$stmt2->bind_result($comment_id, $comment_user_id, $comment_video_id, $comment_text, $comment_created_at,
                    $video_title2, $video_path2, $comment_username, $commenter_id, $comment_avatar);

// Fetch all comments into array
$comments_activity = array();
while ($stmt2->fetch()) {
    $comments_activity[] = array(
        'id' => $comment_id,
        'user_id' => $comment_user_id,
        'video_id' => $comment_video_id,
        'comment' => $comment_text,
        'created_at' => $comment_created_at,
        'title' => $video_title2,
        'video_path' => $video_path2,
        'username' => $comment_username,
        'commenter_id' => $commenter_id,
        'avatar' => $comment_avatar
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - Activity</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- OneSignal SDK -->
<!-- OneSignal SDK for Push Notifications -->
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(function(OneSignal) {
        OneSignal.init({
            appId: "712682ee-3b87-4097-aea1-2aca9e83f864", // Replace with your actual ID
            notifyButton: {
                enable: true,
                position: 'bottom-right',
                theme: 'default',
                size: 'medium',
                showCredit: false,
                text: {
                    'tip.state.unsubscribed': 'Get notifications from DRIP',
                    'tip.state.subscribed': 'You\'re subscribed to notifications',
                    'tip.state.blocked': 'You\'ve blocked notifications',
                    'message.prenotify': 'Click to subscribe to notifications',
                    'message.action.subscribed': 'Thanks for subscribing!',
                    'message.action.resubscribed': 'You\'re subscribed again',
                    'message.action.unsubscribed': 'You won\'t receive notifications again',
                    'dialog.main.title': 'Manage Notifications',
                    'dialog.main.button.subscribe': 'SUBSCRIBE',
                    'dialog.main.button.unsubscribe': 'UNSUBSCRIBE',
                    'dialog.blocked.title': 'Unblock Notifications',
                    'dialog.blocked.message': 'Follow these instructions to allow notifications:'
                }
            },
        });
        
        // Get user ID and register device
        OneSignal.User.pushSubscription.getUserIdAsync().then(function(userId) {
            if (userId) {
                // Send to your server
                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'api/register_device.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.send('device_id=' + userId);
            }
        });
    });
</script>
</head>
<body>
    <div class="app-container">
        <!-- Header -->
        <header class="page-header">
            <h1>Activity</h1>
        </header>
        
        <!-- Activity Feed -->
        <div class="activity-feed">
            <!-- Drips Activity -->
            <div class="activity-section">
                <h2>Recent DRIPs</h2>
                <?php if (count($drips_activity) > 0): ?>
                    <?php foreach($drips_activity as $activity): ?>
                        <div class="activity-item" onclick="window.location.href='video.php?id=<?php echo $activity['video_id']; ?>'">
                            <div class="activity-icon drip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                            </div>
                            <div class="activity-content">
                                <p>
                                    <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                    gave your video a DRIP
                                </p>
                                <small><?php echo timeAgo($activity['created_at']); ?></small>
                            </div>
                            <video src="<?php echo $activity['video_path']; ?>" class="activity-thumbnail" preload="metadata"></video>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-activity">No DRIP activity yet</p>
                <?php endif; ?>
            </div>
            
            <!-- Comments Activity -->
            <div class="activity-section">
                <h2>Recent Comments</h2>
                <?php if (count($comments_activity) > 0): ?>
                    <?php foreach($comments_activity as $activity): ?>
                        <div class="activity-item" onclick="window.location.href='video.php?id=<?php echo $activity['video_id']; ?>'">
                            <div class="activity-icon comment">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                            </div>
                            <div class="activity-content">
                                <p>
                                    <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                    commented: "<?php echo htmlspecialchars(substr($activity['comment'], 0, 50)) . (strlen($activity['comment']) > 50 ? '...' : ''); ?>"
                                </p>
                                <small><?php echo timeAgo($activity['created_at']); ?></small>
                            </div>
                            <video src="<?php echo $activity['video_path']; ?>" class="activity-thumbnail" preload="metadata"></video>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-activity">No comments yet</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Bottom Navigation -->
               <nav class="bottom-nav">
            <a href="feed.php" class="nav-item active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                <span>Home</span>
            </a>
            <a href="search.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <span>Search</span>
            </a>
            <a href="upload.php" class="nav-item upload-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
            </a>
            <a href="activity.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <span>Activity</span>
            </a>
            <a href="profile.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Profile</span>
            </a>
        </nav>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
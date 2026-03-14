<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$video_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$video = getVideoById($video_id);

if (!$video) {
    header('Location: feed.php');
    exit;
}

// Update view count
$stmt = $conn->prepare("UPDATE videos SET views = views + 1 WHERE id = ?");
$stmt->bind_param("i", $video_id);
$stmt->execute();

$user_id = $_SESSION['user_id'];
$has_dripped = hasUserDripped($user_id, $video_id);
$drip_count = getVideoDripCount($video_id);

// Handle new comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $conn->prepare("INSERT INTO comments (user_id, video_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $video_id, $comment);
        if ($stmt->execute()) {
            header("Location: video.php?id=" . $video_id . "#comments");
            exit;
        }
    }
}

// Get comments
$stmt = $conn->prepare("
    SELECT c.id, c.comment, c.created_at, u.username, u.avatar, u.id as user_id
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.video_id = ? 
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $video_id);
$stmt->execute();

$stmt->bind_result($comment_id, $comment_text, $comment_created, $comment_username, $comment_avatar, $comment_user_id);

$comments = array();
while ($stmt->fetch()) {
    $comments[] = array(
        'id' => $comment_id,
        'comment' => $comment_text,
        'created_at' => $comment_created,
        'username' => $comment_username,
        'avatar' => $comment_avatar,
        'user_id' => $comment_user_id
    );
}

$comment_count = count($comments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>DRIP - Video</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #000;
            color: white;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            height: 100vh;
            overflow: hidden;
        }
        
        .video-page {
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: #000;
        }
        
        .video-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            padding: 15px;
            z-index: 100;
            background: linear-gradient(to bottom, rgba(0,0,0,0.8), transparent);
        }
        
        .back-btn {
            color: white;
            text-decoration: none;
            font-size: 18px;
            padding: 10px 20px;
            background: rgba(139, 92, 246, 0.3);
            border-radius: 25px;
            border: 1px solid #8B5CF6;
            display: inline-block;
        }
        
        .back-btn:hover {
            background: #8B5CF6;
        }
        
        .video-container {
            height: 45vh;
            background: #000;
            display: flex;
            justify-content: center;
            align-items: center;
            border-bottom: 2px solid #8B5CF6;
        }
        
        .video-player {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #000;
        }
        
        .content-container {
            flex: 1;
            overflow-y: auto;
            background: #111;
            padding: 20px;
            padding-bottom: 30px;
        }
        
        .video-user {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            cursor: pointer;
            padding: 10px;
            background: #1a1a1a;
            border-radius: 10px;
        }
        
        .video-user img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-right: 15px;
            border: 3px solid #8B5CF6;
        }
        
        .video-user h3 {
            color: #8B5CF6;
            margin-bottom: 5px;
            font-size: 18px;
        }
        
        .video-user p {
            color: #ccc;
            font-size: 14px;
        }
        
        .video-title {
            margin-bottom: 15px;
        }
        
        .video-title h2 {
            color: white;
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .video-title p {
            color: #999;
            font-size: 14px;
        }
        
        .video-stats {
            display: flex;
            gap: 30px;
            margin: 20px 0;
            padding: 15px 0;
            border-top: 1px solid #333;
            border-bottom: 1px solid #333;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #8B5CF6;
            font-size: 16px;
        }
        
        .stat-item svg {
            width: 24px;
            height: 24px;
            stroke: #8B5CF6;
        }
        
        .action-buttons {
            margin: 20px 0;
        }
        
        #dripBtn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        #dripBtn:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.4);
        }
        
        #dripBtn.active {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }
        
        .comments-section {
            margin-top: 25px;
            background: #1a1a1a;
            border-radius: 15px;
            padding: 20px;
        }
        
        .comments-section h4 {
            color: #8B5CF6;
            margin-bottom: 20px;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .comment-count {
            background: #8B5CF6;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .comment-form-section {
            margin-bottom: 25px;
        }
        
        #commentForm {
            display: flex;
            gap: 10px;
        }
        
        #commentInput {
            flex: 1;
            padding: 15px;
            border: 2px solid #333;
            border-radius: 25px;
            background: #222;
            color: white;
            font-size: 15px;
            transition: border-color 0.2s;
        }
        
        #commentInput:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        #commentForm button {
            padding: 15px 25px;
            background: #8B5CF6;
            border: none;
            border-radius: 25px;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        
        #commentForm button:hover {
            background: #6D28D9;
        }
        
        .comments-list {
            max-height: 350px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .comment {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: #222;
            border-radius: 12px;
            border-left: 4px solid #8B5CF6;
            transition: transform 0.2s;
        }
        
        .comment:hover {
            transform: translateX(5px);
            background: #2a2a2a;
        }
        
        .comment img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: 2px solid #8B5CF6;
        }
        
        .comment-content {
            flex: 1;
        }
        
        .comment-content strong {
            color: #8B5CF6;
            display: block;
            margin-bottom: 5px;
            font-size: 15px;
        }
        
        .comment-content p {
            color: #fff;
            margin-bottom: 8px;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .comment-content small {
            color: #666;
            font-size: 11px;
        }
        
        .no-comments {
            text-align: center;
            color: #666;
            padding: 40px 20px;
            font-style: italic;
            background: #222;
            border-radius: 10px;
        }
        
        .comments-list::-webkit-scrollbar,
        .content-container::-webkit-scrollbar {
            width: 8px;
        }
        
        .comments-list::-webkit-scrollbar-track,
        .content-container::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        
        .comments-list::-webkit-scrollbar-thumb,
        .content-container::-webkit-scrollbar-thumb {
            background: #8B5CF6;
            border-radius: 4px;
        }
        
        @media (max-width: 768px) {
            .video-container {
                height: 40vh;
            }
            
            .video-user img {
                width: 50px;
                height: 50px;
            }
            
            #commentForm {
                flex-direction: column;
            }
            
            #commentForm button {
                width: 100%;
            }
            
            .comments-list {
                max-height: 250px;
            }
        }
    </style>
    <!-- OneSignal SDK -->
<!-- OneSignal SDK for Push Notifications -->
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(function(OneSignal) {
        OneSignal.init({
            appId: "YOUR_ONESIGNAL_APP_ID", // Replace with your actual ID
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
    <div class="video-page">
        <div class="video-header">
            <a href="feed.php" class="back-btn">← Back to Feed</a>
        </div>
        
        <div class="video-container">
            <video class="video-player" src="<?php echo $video['video_path']; ?>" controls autoplay></video>
        </div>
        
        <div class="content-container">
            <div class="video-user" onclick="window.location.href='profile.php?id=<?php echo $video['user_id']; ?>'">
                <img src="assets/uploads/avatars/<?php echo isset($video['avatar']) ? $video['avatar'] : 'default-avatar.png'; ?>" alt="<?php echo $video['username']; ?>">
                <div>
                    <h3>@<?php echo htmlspecialchars($video['username']); ?></h3>
                    <p><?php echo isset($video['title']) ? htmlspecialchars($video['title']) : 'Untitled'; ?></p>
                </div>
            </div>
            
            <div class="video-stats">
                <div class="stat-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span id="viewCount"><?php echo isset($video['views']) ? formatNumber($video['views']) : '0'; ?></span>
                </div>
                
                <div class="stat-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    <span id="dripCount"><?php echo $drip_count; ?></span>
                </div>
            </div>
            
            <div class="action-buttons">
                <button class="<?php echo $has_dripped ? 'active' : ''; ?>" id="dripBtn" data-video-id="<?php echo $video_id; ?>">
                    <?php echo $has_dripped ? '✓ DRIPped' : '♡ DRIP'; ?>
                </button>
            </div>
            <?php
$share_links = getShareLinks($video_id, $video['title'], 'http://localhost/DRIP/video.php?id=' . $video_id);
?>
<div class="share-buttons">
    <h4>Share</h4>
    <a href="<?php echo $share_links['whatsapp']; ?>" target="_blank" class="share-btn whatsapp">WhatsApp</a>
    <a href="<?php echo $share_links['facebook']; ?>" target="_blank" class="share-btn facebook">Facebook</a>
    <a href="<?php echo $share_links['twitter']; ?>" target="_blank" class="share-btn twitter">Twitter</a>
    <a href="<?php echo $share_links['telegram']; ?>" target="_blank" class="share-btn telegram">Telegram</a>
    <a href="<?php echo $share_links['email']; ?>" class="share-btn email">Email</a>
</div>
            
            <div class="comments-section" id="comments">
                <h4>
                    Comments
                    <span class="comment-count" id="commentCount"><?php echo $comment_count; ?></span>
                </h4>
                
                <div class="comment-form-section">
                    <form method="POST" id="commentForm">
                        <input type="text" name="comment" id="commentInput" placeholder="Write a comment..." autocomplete="off" required>
                        <button type="submit">Post</button>
                    </form>
                </div>
                
                <div class="comments-list" id="commentsList">
                    <?php if (count($comments) > 0): ?>
                        <?php foreach($comments as $comment): ?>
                            <div class="comment">
                                <img src="assets/uploads/avatars/<?php echo isset($comment['avatar']) ? $comment['avatar'] : 'default-avatar.png'; ?>" alt="<?php echo $comment['username']; ?>">
                                <div class="comment-content">
                                    <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                    <p><?php echo htmlspecialchars($comment['comment']); ?></p>
                                    <small><?php echo timeAgo($comment['created_at']); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-comments">
                            <p>No comments yet. Be the first to comment!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    document.getElementById('dripBtn').addEventListener('click', function(e) {
        e.preventDefault();
        const btn = this;
        const videoId = btn.dataset.videoId;
        
        fetch('api/like_video.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'video_id=' + videoId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.action === 'dripped') {
                    btn.classList.add('active');
                    btn.textContent = '✓ DRIPped';
                } else {
                    btn.classList.remove('active');
                    btn.textContent = '♡ DRIP';
                }
                document.getElementById('dripCount').textContent = data.new_count;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to DRIP. Please try again.');
        });
    });
    
    // Update comment count after posting (without page reload)
    document.getElementById('commentForm').addEventListener('submit', function(e) {
        // Let form submit normally to show new comment
        // The page will reload and show updated count
    });
    </script>
</body>
</html>
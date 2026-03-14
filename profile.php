<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : $user_id;
$profile = getUserById($profile_id);
$is_own_profile = ($profile_id == $user_id);

if (!$profile) {
    header('Location: feed.php');
    exit;
}

// Handle video deletion
if ($is_own_profile && isset($_POST['delete_video'])) {
    $video_id = (int)$_POST['video_id'];
    deleteVideo($video_id, $user_id);
    header('Location: profile.php');
    exit;
}

// Get user's videos
$stmt = $conn->prepare("SELECT id, title, video_path, views, created_at FROM videos WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$stmt->bind_result($video_id, $video_title, $video_path, $views, $created_at);

$videos = array();
while ($stmt->fetch()) {
    $videos[] = array(
        'id' => $video_id,
        'title' => $video_title,
        'video_path' => $video_path,
        'views' => $views,
        'created_at' => $created_at
    );
}
$stmt->close();

$video_count = count($videos);
$total_drips = isset($profile['total_drip_points']) ? $profile['total_drip_points'] : 0;
$connection_count = getConnectionCount($profile_id);

// Get connection status if viewing another profile
$connection_status = 'none';
if (!$is_own_profile) {
    $connection_status = getConnectionStatus($user_id, $profile_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - <?php echo htmlspecialchars($profile['username']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .app-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            background: #111;
            border-bottom: 1px solid #333;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .back-btn {
            color: #8B5CF6;
            text-decoration: none;
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .chat-icon {
            color: #8B5CF6;
            text-decoration: none;
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(139, 92, 246, 0.1);
        }
        
        .chat-icon:hover {
            background: #8B5CF6;
            color: white;
        }
        
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 80px;
        }
        
        .profile-header {
            padding: 20px;
            background: #111;
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 20px;
            border: 3px solid #8B5CF6;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-stats {
            display: flex;
            gap: 30px;
        }
        
        .stat {
            text-align: center;
            cursor: pointer;
        }
        
        .stat:hover .stat-value {
            color: #8B5CF6;
        }
        
        .stat.highlight .stat-value {
            color: #8B5CF6;
            font-weight: bold;
        }
        
        .stat-value {
            display: block;
            font-size: 20px;
            font-weight: bold;
            color: white;
        }
        
        .stat-label {
            font-size: 12px;
            color: #999;
        }
        
        .profile-details {
            margin-bottom: 20px;
        }
        
        .profile-details h2 {
            font-size: 20px;
            margin-bottom: 5px;
            color: white;
        }
        
        .bio {
            color: #ccc;
            font-size: 14px;
            line-height: 1.4;
        }
        
        .profile-actions {
            display: flex;
            gap: 10px;
        }
        
        .edit-profile-btn, .connect-profile-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }
        
        .edit-profile-btn {
            background: #8B5CF6;
            color: white;
        }
        
        .connect-profile-btn {
            background: transparent;
            border: 1px solid #8B5CF6;
            color: #8B5CF6;
        }
        
        .connect-profile-btn.connected {
            background: #4CAF50;
            border-color: #4CAF50;
            color: white;
        }
        
        .connect-profile-btn.pending {
            background: #FF9800;
            border-color: #FF9800;
            color: white;
        }
        
        .video-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
            padding: 2px;
        }
        
        .grid-item {
            position: relative;
            aspect-ratio: 9/16;
            overflow: hidden;
            cursor: pointer;
        }
        
        .grid-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .video-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            opacity: 0;
            transition: opacity 0.2s;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 10px;
        }
        
        .grid-item:hover .video-overlay {
            opacity: 1;
        }
        
        .video-stats {
            display: flex;
            gap: 15px;
            color: white;
            font-size: 12px;
            position: absolute;
            bottom: 10px;
            left: 10px;
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: 3px;
        }
        
        .stat svg {
            width: 14px;
            height: 14px;
            stroke: white;
        }
        
        .delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
        }
        
        .delete-btn:hover {
            background: #ff0000;
        }
        
        .no-content {
            grid-column: span 3;
            text-align: center;
            padding: 50px;
            color: #999;
        }
        
        /* Modal styles for connections list */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: #111;
            border-radius: 20px;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            overflow: hidden;
            border: 1px solid #333;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            color: #8B5CF6;
        }
        
        .close-modal {
            color: #999;
            font-size: 24px;
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .modal-body {
            padding: 20px;
            overflow-y: auto;
            max-height: 60vh;
        }
        
        .connection-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #222;
            cursor: pointer;
        }
        
        .connection-item:hover {
            background: #1a1a1a;
        }
        
        .connection-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            border: 2px solid #8B5CF6;
        }
        
        .connection-info {
            flex: 1;
        }
        
        .connection-info h4 {
            color: white;
            margin-bottom: 5px;
        }
        
        .connection-status {
            font-size: 12px;
            color: #8B5CF6;
        }
        
        .connect-back-btn {
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 12px;
        }
    </style>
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
        <div class="page-header">
            <div class="header-left">
                <a href="feed.php" class="back-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                </a>
                <span class="video-username">
    @<?php echo $video['username']; ?>
    <?php if (isset($video['verified']) && $video['verified']): ?>
        <span class="verified-badge">✓</span>
    <?php endif; ?>
</span>

            </div>
            <?php if (!$is_own_profile): ?>
    <div class="report-block-menu">
        <button onclick="showReportModal(<?php echo $profile_id; ?>, 'user')">Report User</button>
        <?php if (isUserBlocked($user_id, $profile_id)): ?>
            <button onclick="unblockUser(<?php echo $profile_id; ?>)">Unblock User</button>
        <?php else: ?>
            <button onclick="blockUser(<?php echo $profile_id; ?>)">Block User</button>
        <?php endif; ?>
    </div>
<?php endif; ?>
            
            <?php if ($is_own_profile): ?>
                <div class="header-right">
                    <a href="chat.php" class="chat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </a>
                      <a href="stories.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="8"></circle>
                    <path d="M12 8v4l3 3"></path>
                </svg>
                <span>Stories</span>
            </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Scrollable Content -->
        <div class="scrollable-content">
            <!-- Profile Info -->
            <div class="profile-header">
                <div class="profile-info">
                    <div class="profile-avatar">
                        <img src="assets/uploads/avatars/<?php echo isset($profile['avatar']) ? $profile['avatar'] : 'default-avatar.png'; ?>" alt="Avatar">
                    </div>
                    <div class="profile-stats">
                        <div class="stat">
                            <span class="stat-value"><?php echo formatNumber($video_count); ?></span>
                            <span class="stat-label">Videos</span>
                        </div>
                        <div class="stat highlight">
                            <span class="stat-value"><?php echo formatNumber($total_drips); ?></span>
                            <span class="stat-label">DRIP</span>
                        </div>
                        <div class="stat" onclick="showConnections()">
                            <span class="stat-value"><?php echo formatNumber($connection_count); ?></span>
                            <span class="stat-label">Connects</span>
                        </div>
                    </div>
                </div>
                
                <div class="profile-details">
                    <h2><?php echo htmlspecialchars($profile['username']); ?></h2>
                    <p class="bio"><?php echo isset($profile['bio']) ? htmlspecialchars($profile['bio']) : 'No bio yet'; ?></p>
                </div>
                
                <div class="profile-actions">
                    <?php if ($is_own_profile): ?>
                        <a href="edit_profile.php" class="edit-profile-btn">Edit Profile</a>
                    <?php else: ?>
                        <button class="connect-profile-btn 
                            <?php 
                            if ($connection_status == 'connected') echo 'connected';
                            elseif ($connection_status == 'pending_sent' || $connection_status == 'pending_received') echo 'pending';
                            ?>" 
                            onclick="handleProfileConnection(<?php echo $profile_id; ?>)"
                            id="profile-connect-<?php echo $profile_id; ?>">
                            <?php
                            if ($connection_status == 'connected') echo 'Connected';
                            elseif ($connection_status == 'pending_sent') echo 'Pending';
                            elseif ($connection_status == 'pending_received') echo 'Accept';
                            else echo 'Connect';
                            ?>
                        </button>
                        <a href="chat.php?user=<?php echo $profile_id; ?>" class="chat-icon" style="display: inline-flex;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Video Grid -->
            <div class="video-grid">
                <?php if ($video_count > 0): ?>
                    <?php foreach($videos as $video): ?>
                        <?php 
                        $drip_count = getVideoDripCount($video['id']);
                        $comment_count = getCommentCount($video['id']);
                        ?>
                        <div class="grid-item">
                            <video src="<?php echo $video['video_path']; ?>" preload="metadata"></video>
                            <div class="video-overlay">
                                <div class="video-stats">
                                    <div class="stat">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                        </svg>
                                        <span><?php echo $drip_count; ?></span>
                                    </div>
                                    <div class="stat">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span><?php echo $video['views']; ?></span>
                                    </div>
                                    <div class="stat">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                        <span><?php echo $comment_count; ?></span>
                                    </div>
                                </div>
                                <?php if ($is_own_profile): ?>
                                    <form method="POST" onsubmit="return confirm('Delete this video?');">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <button type="submit" name="delete_video" class="delete-btn">✕</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-content">
                        <p>No videos yet</p>
                        <?php if ($is_own_profile): ?>
                            <a href="upload.php" style="color: #8B5CF6; text-decoration: none;">Upload your first video</a>
                        <?php endif; ?>
                    </div>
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
    
    <!-- Connections Modal -->
    <div class="modal" id="connectionsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Your Connections</h3>
                <button class="close-modal" onclick="closeModal()">✕</button>
            </div>
            <div class="modal-body" id="connectionsList">
                <!-- Connections will be loaded here -->
            </div>
        </div>
    </div>
    
    <script>
    function showConnections() {
        var modal = document.getElementById('connectionsModal');
        var list = document.getElementById('connectionsList');
        
        // Load connections via AJAX
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'api/get_connections.php', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                list.innerHTML = xhr.responseText;
            }
        };
        xhr.send();
        
        modal.classList.add('active');
    }
    
    function closeModal() {
        document.getElementById('connectionsModal').classList.remove('active');
    }
    
    function handleProfileConnection(otherUserId) {
        var btn = document.getElementById('profile-connect-' + otherUserId);
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/connect.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                var data = JSON.parse(xhr.responseText);
                if (data.success) {
                    if (data.status === 'connected') {
                        btn.classList.remove('pending');
                        btn.classList.add('connected');
                        btn.textContent = 'Connected';
                    } else if (data.status === 'pending') {
                        btn.classList.add('pending');
                        btn.textContent = 'Pending';
                    } else if (data.status === 'accepted') {
                        btn.classList.remove('pending');
                        btn.classList.add('connected');
                        btn.textContent = 'Connected';
                    } else if (data.status === 'removed') {
                        btn.classList.remove('connected', 'pending');
                        btn.textContent = 'Connect';
                    }
                    
                    // Update connection count
                    location.reload();
                }
            }
        };
        xhr.send('user_id=' + otherUserId);
    }
    
    function connectBack(userId) {
        handleProfileConnection(userId);
        setTimeout(showConnections, 500);
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        var modal = document.getElementById('connectionsModal');
        if (event.target == modal) {
            modal.classList.remove('active');
        }
    };
    </script>
</body>
</html>
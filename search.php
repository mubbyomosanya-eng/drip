<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_type = isset($_GET['type']) ? $_GET['type'] : 'videos';

// Get leaderboard data
$leaderboard_result = $conn->query("SELECT id, username, avatar, total_drip_points FROM users ORDER BY total_drip_points DESC LIMIT 20");
$leaderboard = array();
if ($leaderboard_result) {
    while ($row = $leaderboard_result->fetch_assoc()) {
        $leaderboard[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - Search</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Search page specific styles */
        .search-header {
            position: relative;
            padding: 15px 20px;
            background: #111;
            border-bottom: 1px solid #333;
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
            background: rgba(139, 92, 246, 0.1);
            border-radius: 50%;
            transition: all 0.2s;
        }
        
        .back-btn:hover {
            background: #8B5CF6;
            color: white;
        }
        
        .back-btn svg {
            width: 24px;
            height: 24px;
        }
        
        .search-form {
            flex: 1;
            position: relative;
            margin: 0;
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            stroke: #666;
        }
        
        .search-form input {
            width: 100%;
            padding: 12px 45px;
            background: #222;
            border: 1px solid #333;
            border-radius: 30px;
            color: white;
            font-size: 16px;
        }
        
        .search-form input:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .clear-search {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            text-decoration: none;
            font-size: 18px;
        }
        
        .search-tabs {
            display: flex;
            background: #111;
            border-bottom: 1px solid #333;
        }
        
        .tab {
            flex: 1;
            text-align: center;
            padding: 15px;
            color: #999;
            text-decoration: none;
            transition: all 0.2s;
            font-weight: 500;
        }
        
        .tab.active {
            color: #8B5CF6;
            border-bottom: 2px solid #8B5CF6;
        }
        
        .search-results {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            padding-bottom: 90px;
            background: #0a0a0a;
        }
        
        /* Leaderboard styles */
        .leaderboard {
            background: #111;
            border-radius: 15px;
            padding: 20px;
        }
        
        .leaderboard-title {
            color: #8B5CF6;
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #222;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .leaderboard-item:hover {
            background: #1a1a1a;
        }
        
        .rank {
            width: 40px;
            font-weight: bold;
            color: #8B5CF6;
            font-size: 18px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            border: 2px solid #8B5CF6;
        }
        
        .username {
            flex: 1;
            font-weight: bold;
            color: white;
        }
        
        .drip-points {
            color: #8B5CF6;
            font-weight: bold;
            background: rgba(139, 92, 246, 0.1);
            padding: 5px 12px;
            border-radius: 20px;
        }
        
        /* Search result items */
        .search-result {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #111;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .search-result:hover {
            transform: translateX(5px);
            background: #1a1a1a;
        }
        
        .result-thumbnail {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid #8B5CF6;
        }
        
        .result-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            border: 2px solid #8B5CF6;
        }
        
        .result-info {
            flex: 1;
        }
        
        .result-info h3 {
            color: white;
            margin-bottom: 5px;
        }
        
        .result-info p {
            color: #999;
            font-size: 13px;
        }
        
        .no-results {
            text-align: center;
            color: #666;
            padding: 50px;
            font-style: italic;
        }
        
        /* Loading indicator */
        .loading {
            text-align: center;
            padding: 30px;
        }
        
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #333;
            border-top-color: #8B5CF6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
    <!-- OneSignal SDK -->
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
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
        <!-- Search Header with Back Arrow -->
        <header class="search-header">
            <a href="feed.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            
            <form action="search.php" method="GET" class="search-form">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="q" placeholder="Search users or videos" value="<?php echo htmlspecialchars($search_query); ?>" autocomplete="off">
                <?php if ($search_query): ?>
                    <a href="search.php" class="clear-search">✕</a>
                <?php endif; ?>
            </form>
        </header>
        
        <!-- Search Tabs -->
        <div class="search-tabs">
            <a href="?type=videos<?php echo $search_query ? '&q='.urlencode($search_query) : ''; ?>" class="tab <?php echo $search_type === 'videos' ? 'active' : ''; ?>">Videos</a>
            <a href="?type=users<?php echo $search_query ? '&q='.urlencode($search_query) : ''; ?>" class="tab <?php echo $search_type === 'users' ? 'active' : ''; ?>">Users</a>
            <a href="?type=leaderboard" class="tab <?php echo $search_type === 'leaderboard' ? 'active' : ''; ?>">Leaderboard</a>
        </div>
        
        <!-- Search Results -->
        <div class="search-results">
            <?php if ($search_type === 'leaderboard'): ?>
                <!-- Leaderboard -->
                <div class="leaderboard">
                    <h2 class="leaderboard-title">🏆 Top Creators</h2>
                    <?php if (count($leaderboard) > 0): ?>
                        <?php $rank = 1; ?>
                        <?php foreach($leaderboard as $user): ?>
                            <div class="leaderboard-item" onclick="window.location.href='profile.php?id=<?php echo $user['id']; ?>'">
                                <span class="rank">#<?php echo $rank++; ?></span>
                                <img src="assets/uploads/avatars/<?php echo isset($user['avatar']) ? $user['avatar'] : 'default-avatar.png'; ?>" alt="Avatar" class="user-avatar">
                                <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                                <span class="drip-points"><?php echo formatNumber(isset($user['total_drip_points']) ? $user['total_drip_points'] : 0); ?> DRIP</span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results">No users found</div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Search results will be loaded via JavaScript -->
                <div id="searchResults"></div>
            <?php endif; ?>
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
    <?php if ($search_query): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            searchContent('<?php echo $search_query; ?>', '<?php echo $search_type; ?>');
        });
    </script>
    <?php endif; ?>
</body>
</html>
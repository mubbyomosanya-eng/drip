<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/youtube_rss.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

// Get real user videos
$stmt = $conn->prepare("
    SELECT v.id, v.user_id, v.title, v.description, v.video_path, v.views, v.created_at,
           u.username, u.avatar
    FROM videos v
    JOIN users u ON v.user_id = u.id
    ORDER BY v.created_at DESC
");
$stmt->execute();
$stmt->bind_result($id, $vid_user_id, $title, $description, $video_path, $views, $created_at, $username, $avatar);

$real_videos = array();
while ($stmt->fetch()) {
    $real_videos[] = array(
        'id' => $id,
        'user_id' => $vid_user_id,
        'title' => $title,
        'description' => $description,
        'video_path' => $video_path,
        'views' => $views,
        'created_at' => $created_at,
        'username' => $username,
        'avatar' => $avatar,
        'type' => 'user'
    );
}
$stmt->close();

// Get YouTube videos
$trending_videos = getTrendingYouTubeVideos(20);

$youtube_videos = array();
foreach ($trending_videos as $yt) {
    // Check if user liked this YouTube video
    $check = $conn->prepare("SELECT id FROM youtube_likes WHERE user_id = ? AND youtube_id = ?");
    $check->bind_param("is", $user_id, $yt['id']);
    $check->execute();
    $check->store_result();
    $liked = $check->num_rows > 0;
    $check->close();
    
    // Get like count
    $like_count = $conn->prepare("SELECT COUNT(*) as count FROM youtube_likes WHERE youtube_id = ?");
    $like_count->bind_param("s", $yt['id']);
    $like_count->execute();
    $like_count->bind_result($youtube_likes);
    $like_count->fetch();
    $like_count->close();
    
    $youtube_videos[] = array(
        'id' => 'yt_' . $yt['id'],
        'youtube_id' => $yt['id'],
        'title' => $yt['title'],
        'channel' => $yt['channel'],
        'username' => 'YouTube Trending',
        'avatar' => 'youtube_icon.png',
        'liked' => $liked,
        'like_count' => $youtube_likes ? $youtube_likes : 0,
        'type' => 'youtube'
    );
}

// Get active ads
$ads = array();
$ads_result = $conn->query("SELECT * FROM ads WHERE status = 'active'");
if ($ads_result) {
    while ($row = $ads_result->fetch_assoc()) {
        $ads[] = $row;
    }
}

// Build feed items
$feed_items = array();

// Add all real videos
foreach ($real_videos as $video) {
    $feed_items[] = array(
        'type' => 'user_video',
        'data' => $video
    );
}

// Add YouTube videos
foreach ($youtube_videos as $yt) {
    $feed_items[] = array(
        'type' => 'youtube',
        'data' => $yt
    );
}

// Add ads
foreach ($ads as $ad) {
    $feed_items[] = array(
        'type' => 'ad',
        'data' => $ad
    );
}

// Shuffle everything
$shuffled = array();
$count = count($feed_items);
$indices = range(0, $count - 1);
shuffle($indices);
for ($i = 0; $i < $count; $i++) {
    $shuffled[] = $feed_items[$indices[$i]];
}
$feed_items = $shuffled;

// Get user count
$count_result = $conn->query("SELECT COUNT(*) as total FROM users");
$count_row = $count_result->fetch_assoc();
$total_users = $count_row['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>DRIP - Feed</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* YOUR ORIGINAL FEED STYLES */
        .feed-container {
            height: 100vh;
            overflow-y: scroll;
            scroll-snap-type: y mandatory;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 70px; /* Space for bottom nav */
        }
        
        .video-item {
            position: relative;
            height: 100vh;
            scroll-snap-align: start;
            background: #000;
        }
        
        .video-player {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .video-info {
            position: absolute;
            bottom: 100px;
            left: 20px;
            right: 20px;
            color: white;
            z-index: 10;
        }
        
        .video-user {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            cursor: pointer;
        }
        
        .video-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            border: 2px solid #8B5CF6;
        }
        
        .video-actions {
            position: absolute;
            right: 20px;
            bottom: 150px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            z-index: 10;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: white;
            background: rgba(0,0,0,0.5);
            border-radius: 30px;
            padding: 8px;
            min-width: 60px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }
        
        .action-btn svg {
            width: 28px;
            height: 28px;
            margin-bottom: 4px;
            fill: none;
            stroke: currentColor;
        }
        
        .action-btn.active svg {
            fill: #8B5CF6;
            stroke: #8B5CF6;
        }
        
        /* YouTube Container */
        .youtube-container {
            width: 100%;
            height: 100%;
            position: relative;
            background: #000;
        }
        
        .youtube-player {
            width: 100%;
            height: 100%;
            border: none;
        }
        
        /* Sound control */
        .sound-control {
            position: absolute;
            bottom: 80px;
            right: 20px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 12px;
            z-index: 30;
            border: 1px solid #8B5CF6;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .sound-control.muted {
            background: rgba(255,0,0,0.7);
        }
        
        .sound-control.active {
            background: #8B5CF6;
        }
        
        /* Ad Styles */
        .ad-item {
            background: linear-gradient(135deg, #1a1a1a, #2a1a3a);
        }
        
        .ad-content {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }
        
        .ad-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #8B5CF6;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            z-index: 15;
        }
        
        .youtube-badge {
            background: #FF0000;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 5px;
        }
        
        .user-count {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.7);
            color: #8B5CF6;
            padding: 8px 15px;
            border-radius: 20px;
            z-index: 1000;
            border: 1px solid #8B5CF6;
            font-size: 14px;
        }
        
        /* BOTTOM NAVIGATION - RESTORED */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(17, 17, 17, 0.95);
            backdrop-filter: blur(10px);
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            border-top: 1px solid #333;
            z-index: 1000;
        }
        
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #666;
            text-decoration: none;
            font-size: 11px;
            transition: color 0.2s;
        }
        
        .nav-item svg {
            width: 24px;
            height: 24px;
            margin-bottom: 4px;
            stroke: currentColor;
            fill: none;
        }
        
        .nav-item.active {
            color: #8B5CF6;
        }
        
        .nav-item.active svg {
            stroke: #8B5CF6;
        }
        
        .upload-btn svg {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            border-radius: 50%;
            padding: 6px;
            width: 36px;
            height: 36px;
            margin-top: -10px;
        }
        
        .upload-btn {
            color: #8B5CF6;
        }
    </style>
</head>
<body>
    <!-- User Count Badge -->
    <div class="user-count">
        👥 <?php echo $total_users; ?> users
        <?php if (count($real_videos) < 10): ?>
            <span style="color: #FF9800;"> (Trending YouTube)</span>
        <?php endif; ?>
    </div>
    
    <!-- Feed Container -->
    <div class="feed-container" id="feedContainer">
        <?php foreach ($feed_items as $item): ?>
            
            <?php if ($item['type'] == 'user_video'): ?>
                <!-- USER VIDEO -->
                <div class="video-item" data-video-id="<?php echo $item['data']['id']; ?>">
                    <video class="video-player" src="<?php echo $item['data']['video_path']; ?>" loop playsinline></video>
                    
                    <div class="video-info">
                        <div class="video-user" onclick="window.location.href='profile.php?id=<?php echo $item['data']['user_id']; ?>'">
                            <img src="assets/uploads/avatars/<?php echo $item['data']['avatar']; ?>">
                            <span>@<?php echo $item['data']['username']; ?></span>
                        </div>
                        <p><?php echo htmlspecialchars($item['data']['title']); ?></p>
                    </div>
                    
                    <div class="video-actions">
                        <button class="action-btn <?php echo $item['data']['id'] ? 'active' : ''; ?>" 
                                onclick="handleDrip(<?php echo $item['data']['id']; ?>, this)">
                            <svg viewBox="0 0 24 24">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.32 0z"/>
                            </svg>
                            <span><?php echo getVideoDripCount($item['data']['id']); ?></span>
                        </button>
                    </div>
                </div>
                
            <?php elseif ($item['type'] == 'youtube'): ?>
                <!-- YOUTUBE VIDEO -->
                <div class="video-item" data-youtube-id="<?php echo $item['data']['youtube_id']; ?>">
                    <div class="youtube-container">
                        <iframe class="youtube-player" 
                                id="yt-<?php echo $item['data']['youtube_id']; ?>"
                                src="https://www.youtube.com/embed/<?php echo $item['data']['youtube_id']; ?>?autoplay=0&mute=1&controls=0&showinfo=0&rel=0&modestbranding=1&enablejsapi=1" 
                                frameborder="0">
                        </iframe>
                    </div>
                    
                    <!-- Sound control -->
                    <div class="sound-control muted" id="sound-<?php echo $item['data']['youtube_id']; ?>" 
                         onclick="toggleSound('<?php echo $item['data']['youtube_id']; ?>', this)">
                        <span>🔇</span>
                        <span>Tap for sound</span>
                    </div>
                    
                    <div class="video-info">
                        <div class="video-user">
                            <img src="assets/uploads/avatars/youtube_icon.png">
                            <span>
                                <?php echo $item['data']['channel']; ?>
                                <span class="youtube-badge">Trending</span>
                            </span>
                        </div>
                        <p><?php echo htmlspecialchars($item['data']['title']); ?></p>
                    </div>
                    
                    <div class="video-actions">
                        <button class="action-btn <?php echo $item['data']['liked'] ? 'active' : ''; ?>" 
                                onclick="handleYouTubeDrip('<?php echo $item['data']['youtube_id']; ?>', this)">
                            <svg viewBox="0 0 24 24">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.32 0z"/>
                            </svg>
                            <span><?php echo $item['data']['like_count']; ?></span>
                        </button>
                    </div>
                </div>
                
            <?php elseif ($item['type'] == 'ad'): ?>
                <!-- AD -->
                <div class="video-item ad-item">
                    <div class="ad-badge">Sponsored</div>
                    <div class="ad-content">
                        <?php echo $item['data']['code']; ?>
                    </div>
                    <div class="video-actions">
                        <button class="action-btn" onclick="trackAdClick(<?php echo $item['data']['id']; ?>)">
                            <svg viewBox="0 0 24 24">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.32 0z"/>
                            </svg>
                            <span><?php echo $item['data']['clicks']; ?></span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php endforeach; ?>
    </div>
    
    <!-- BOTTOM NAVIGATION - RESTORED -->
    <nav class="bottom-nav">
        <a href="feed.php" class="nav-item active">
            <svg viewBox="0 0 24 24">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            </svg>
            <span>Home</span>
        </a>
        <a href="search.php" class="nav-item">
            <svg viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <span>Search</span>
        </a>
        <a href="upload.php" class="nav-item upload-btn">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                <line x1="12" y1="8" x2="12" y2="16"/>
                <line x1="8" y1="12" x2="16" y2="12"/>
            </svg>
        </a>
        <a href="activity.php" class="nav-item">
            <svg viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span>Activity</span>
        </a>
        <a href="profile.php" class="nav-item">
            <svg viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            <span>Profile</span>
        </a>
        <!-- Add this somewhere in your footer/bottom nav area -->
        <div style="position: fixed; bottom: 70px; right: 10px; z-index: 1000; background: rgba(0,0,0,0.7); padding: 5px 10px; border-radius: 5px; font-size: 10px;">
    <a href="copyright.php" style="color: #8B5CF6; margin-right: 10px;">Copyright</a>
    <a href="dmca.php" style="color: #8B5CF6; margin-right: 10px;">DMCA</a>
    <a href="dmca_contact.php" style="color: #8B5CF6;">Contact</a>
     </div>
    </nav>
    

    
    <script>
    // Sound control
    var currentVideo = null;
    
    function toggleSound(videoId, btn) {
        var iframe = document.getElementById('yt-' + videoId);
        
        if (!iframe) return;
        
        // Mute previous video if exists
        if (currentVideo && currentVideo !== videoId) {
            var prevIframe = document.getElementById('yt-' + currentVideo);
            var prevBtn = document.getElementById('sound-' + currentVideo);
            
            if (prevIframe) {
                prevIframe.src = prevIframe.src.replace('mute=0', 'mute=1');
            }
            if (prevBtn) {
                prevBtn.innerHTML = '<span>🔇</span><span>Tap for sound</span>';
                prevBtn.classList.add('muted');
                prevBtn.classList.remove('active');
            }
        }
        
        // Toggle current
        if (iframe.src.includes('mute=1')) {
            iframe.src = iframe.src.replace('mute=1', 'mute=0');
            btn.innerHTML = '<span>🔊</span><span>Sound on</span>';
            btn.classList.remove('muted');
            btn.classList.add('active');
            currentVideo = videoId;
        } else {
            iframe.src = iframe.src.replace('mute=0', 'mute=1');
            btn.innerHTML = '<span>🔇</span><span>Tap for sound</span>';
            btn.classList.add('muted');
            btn.classList.remove('active');
            
            if (currentVideo === videoId) {
                currentVideo = null;
            }
        }
    }
    
    // Handle DRIP for regular videos
    function handleDrip(videoId, btn) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/like_video.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            var data = JSON.parse(xhr.responseText);
            if (data.success) {
                btn.querySelector('span').textContent = data.new_count;
                if (data.action === 'dripped') {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            }
        };
        xhr.send('video_id=' + videoId);
    }
    
    // Handle DRIP for YouTube
    function handleYouTubeDrip(youtubeId, btn) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/like_youtube.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            var data = JSON.parse(xhr.responseText);
            if (data.success) {
                btn.querySelector('span').textContent = data.new_count;
                if (data.action === 'liked') {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            }
        };
        xhr.send('youtube_id=' + youtubeId);
    }
    
    function trackAdClick(adId) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/track_ad_click.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.send('ad_id=' + adId);
    }
    
    // Autoplay on scroll
    var feedContainer = document.getElementById('feedContainer');
    var allIframes = document.querySelectorAll('.youtube-player');
    var allVideos = document.querySelectorAll('.video-player');
    
    feedContainer.addEventListener('scroll', function() {
        var scrollTop = feedContainer.scrollTop;
        var windowHeight = window.innerHeight;
        var currentIndex = Math.round(scrollTop / windowHeight);
        
        // Pause all
        for (var i = 0; i < allIframes.length; i++) {
            allIframes[i].src = allIframes[i].src.replace('autoplay=1', 'autoplay=0');
        }
        for (var i = 0; i < allVideos.length; i++) {
            allVideos[i].pause();
        }
        
        // Play current
        var items = document.querySelectorAll('.video-item');
        if (items.length > currentIndex) {
            var currentItem = items[currentIndex];
            var currentVideo_elem = currentItem.querySelector('.video-player');
            var currentIframe = currentItem.querySelector('.youtube-player');
            
            if (currentVideo_elem) {
                currentVideo_elem.play();
            }
            if (currentIframe) {
                var src = currentIframe.src;
                currentIframe.src = src.replace('autoplay=0', 'autoplay=1');
            }
        }
    });
    </script>
</body>
</html>
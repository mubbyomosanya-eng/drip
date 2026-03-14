<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Delete expired stories
deleteExpiredStories();

// Get all active stories
$all_stories = getActiveStories();

// Group stories by user
$users_with_stories = array();
foreach ($all_stories as $story) {
    if (!isset($users_with_stories[$story['user_id']])) {
        $users_with_stories[$story['user_id']] = array(
            'user_id' => $story['user_id'],
            'username' => $story['username'],
            'avatar' => $story['avatar'],
            'verified' => $story['verified'],
            'stories' => array()
        );
    }
    $users_with_stories[$story['user_id']]['stories'][] = $story;
}

// Handle story upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['story_file'])) {
    $target_dir = 'assets/uploads/stories/';
    
    // Create directory if not exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['story_file']['name'], PATHINFO_EXTENSION));
    $file_name = 'story_' . $user_id . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $file_name;
    
    $allowed_images = array('jpg', 'jpeg', 'png', 'gif');
    $allowed_videos = array('mp4', 'mov', 'avi');
    
    if (in_array($file_extension, $allowed_images)) {
        $media_type = 'image';
        if (move_uploaded_file($_FILES['story_file']['tmp_name'], $target_file)) {
            createStory($user_id, $target_file, $media_type);
            header('Location: stories.php');
            exit;
        }
    } else if (in_array($file_extension, $allowed_videos)) {
        $media_type = 'video';
        if (move_uploaded_file($_FILES['story_file']['tmp_name'], $target_file)) {
            createStory($user_id, $target_file, $media_type);
            header('Location: stories.php');
            exit;
        }
    }
    
    $error = 'Invalid file type. Please upload images or videos.';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>DRIP - Stories</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #0a0a0a;
            color: white;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            height: 100vh;
            overflow: hidden;
        }
        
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
        }
        
        .header-left {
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
        
        .page-header h1 {
            font-size: 22px;
            color: white;
        }
        
        .add-story-btn {
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }
        
        .stories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .story-circle {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }
        
        .story-avatar-container {
            position: relative;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(45deg, #8B5CF6, #6D28D9);
            padding: 3px;
        }
        
        .story-avatar-container.viewed {
            background: #333;
        }
        
        .story-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid #111;
            object-fit: cover;
        }
        
        .verified-badge {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #8B5CF6;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #111;
        }
        
        .verified-badge svg {
            width: 12px;
            height: 12px;
            fill: white;
        }
        
        .story-username {
            font-size: 12px;
            color: white;
        }
        
        .story-viewer {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #000;
            z-index: 1000;
            display: none;
            flex-direction: column;
        }
        
        .story-viewer.active {
            display: flex;
        }
        
        .story-viewer-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: linear-gradient(to bottom, rgba(0,0,0,0.8), transparent);
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 10;
        }
        
        .story-viewer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #8B5CF6;
        }
        
        .story-viewer-username {
            color: white;
            font-weight: bold;
        }
        
        .story-viewer-time {
            color: #999;
            font-size: 12px;
            margin-left: auto;
        }
        
        .close-viewer {
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 10px;
        }
        
        .story-progress-container {
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            display: flex;
            gap: 5px;
            z-index: 20;
        }
        
        .progress-bar {
            height: 3px;
            background: rgba(255,255,255,0.3);
            flex: 1;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: #8B5CF6;
            width: 0%;
            transition: width 0.1s linear;
        }
        
        .story-media-container {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .story-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .story-video {
            max-width: 100%;
            max-height: 100%;
        }
        
        .story-nav {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 40%;
            cursor: pointer;
        }
        
        .story-nav.left {
            left: 0;
        }
        
        .story-nav.right {
            right: 0;
        }
        
        .upload-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .upload-modal.active {
            display: flex;
        }
        
        .upload-modal-content {
            background: #111;
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 400px;
        }
        
        .upload-modal h3 {
            color: #8B5CF6;
            margin-bottom: 20px;
        }
        
        .upload-area {
            border: 2px dashed #333;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .upload-area:hover {
            border-color: #8B5CF6;
        }
        
        .upload-area svg {
            width: 50px;
            height: 50px;
            stroke: #8B5CF6;
            margin-bottom: 10px;
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
        }
        
        .cancel-btn {
            flex: 1;
            padding: 12px;
            background: transparent;
            border: 1px solid #333;
            border-radius: 5px;
            color: white;
            cursor: pointer;
        }
        
        .story-preview {
            max-width: 100%;
            max-height: 200px;
            margin: 10px 0;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="page-header">
            <div class="header-left">
                <a href="feed.php" class="back-btn">←</a>
                <h1>Stories</h1>
            </div>
            <button class="add-story-btn" onclick="openUploadModal()">Add Story</button>
        </div>
        
        <div class="scrollable-content">
            <?php if (empty($users_with_stories)): ?>
                <div style="text-align: center; padding: 50px; color: #666;">
                    <p>No stories yet</p>
                    <p style="font-size: 12px; margin-top: 10px;">Add a story that disappears in 24 hours</p>
                </div>
            <?php else: ?>
                <div class="stories-grid">
                    <?php foreach ($users_with_stories as $user): ?>
                        <div class="story-circle" onclick="viewStories(<?php echo $user['user_id']; ?>)">
                            <div class="story-avatar-container <?php echo hasUserViewedStory($user['stories'][0]['id'], $user_id) ? 'viewed' : ''; ?>">
                                <img src="<?php echo $user['avatar']; ?>" class="story-avatar">
                                <?php if ($user['verified']): ?>
                                    <div class="verified-badge">
                                        <svg viewBox="0 0 24 24">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span class="story-username"><?php echo $user['username']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Story Viewer -->
    <div class="story-viewer" id="storyViewer">
        <div class="story-viewer-header">
            <img src="" id="viewerAvatar" class="story-viewer-avatar">
            <span id="viewerUsername" class="story-viewer-username"></span>
            <span id="viewerTime" class="story-viewer-time"></span>
            <span class="close-viewer" onclick="closeViewer()">✕</span>
        </div>
        
        <div class="story-progress-container" id="storyProgress"></div>
        
        <div class="story-nav left" onclick="prevStory()"></div>
        <div class="story-nav right" onclick="nextStory()"></div>
        
        <div class="story-media-container" id="storyMediaContainer"></div>
    </div>
    
    <!-- Upload Modal -->
    <div class="upload-modal" id="uploadModal">
        <div class="upload-modal-content">
            <h3>Add to Your Story</h3>
            
            <form method="POST" enctype="multipart/form-data" id="storyForm">
                <div class="upload-area" id="storyUploadArea">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="12" y1="8" x2="12" y2="16"></line>
                        <line x1="8" y1="12" x2="16" y2="12"></line>
                    </svg>
                    <p>Click to select image or video</p>
                    <input type="file" name="story_file" id="storyFile" accept="image/*,video/*" style="display: none;" required>
                </div>
                
                <div id="storyPreview" style="display: none; text-align: center;">
                    <img id="previewImage" class="story-preview" style="display: none;">
                    <video id="previewVideo" class="story-preview" controls style="display: none;"></video>
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="cancel-btn" onclick="closeUploadModal()">Cancel</button>
                    <button type="submit" class="add-story-btn" style="flex: 1;">Post to Story</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    var allStories = <?php echo json_encode($all_stories); ?>;
    var currentUserStories = [];
    var currentIndex = 0;
    var timer;
    var currentUserId = <?php echo $user_id; ?>;
    
    function viewStories(userId) {
        currentUserStories = allStories.filter(function(s) { 
            return s.user_id == userId; 
        });
        
        if (currentUserStories.length > 0) {
            currentIndex = 0;
            document.getElementById('storyViewer').classList.add('active');
            showStory(currentIndex);
            
            // Mark first story as viewed
            markAsViewed(currentUserStories[0].id);
        }
    }
    
    function showStory(index) {
        if (timer) clearInterval(timer);
        
        var story = currentUserStories[index];
        
        // Update header
        document.getElementById('viewerAvatar').src = story.avatar;
        document.getElementById('viewerUsername').innerHTML = story.username + (story.verified ? ' ✓' : '');
        document.getElementById('viewerTime').innerHTML = timeAgo(story.created_at);
        
        // Create progress bars
        var progressContainer = document.getElementById('storyProgress');
        progressContainer.innerHTML = '';
        
        for (var i = 0; i < currentUserStories.length; i++) {
            var bar = document.createElement('div');
            bar.className = 'progress-bar';
            var fill = document.createElement('div');
            fill.className = 'progress-fill';
            fill.id = 'progress-' + i;
            bar.appendChild(fill);
            progressContainer.appendChild(bar);
        }
        
        var container = document.getElementById('storyMediaContainer');
        container.innerHTML = '';
        
        if (story.media_type == 'image') {
            var img = document.createElement('img');
            img.src = story.media_path;
            img.className = 'story-image';
            container.appendChild(img);
            
            var width = 0;
            timer = setInterval(function() {
                width += 0.2;
                if (width <= 100) {
                    document.getElementById('progress-' + index).style.width = width + '%';
                } else {
                    nextStory();
                }
            }, 10);
            
        } else {
            var video = document.createElement('video');
            video.src = story.media_path;
            video.className = 'story-video';
            video.controls = true;
            video.autoplay = true;
            container.appendChild(video);
            
            video.ontimeupdate = function() {
                var percent = (this.currentTime / this.duration) * 100;
                document.getElementById('progress-' + index).style.width = percent + '%';
            };
            
            video.onended = function() {
                nextStory();
            };
        }
    }
    
    function nextStory() {
        if (currentIndex < currentUserStories.length - 1) {
            currentIndex++;
            showStory(currentIndex);
            markAsViewed(currentUserStories[currentIndex].id);
        } else {
            closeViewer();
        }
    }
    
    function prevStory() {
        if (currentIndex > 0) {
            currentIndex--;
            showStory(currentIndex);
            markAsViewed(currentUserStories[currentIndex].id);
        }
    }
    
    function closeViewer() {
        document.getElementById('storyViewer').classList.remove('active');
        if (timer) clearInterval(timer);
    }
    
    function markAsViewed(storyId) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/view_story.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.send('story_id=' + storyId);
    }
    
    function openUploadModal() {
        document.getElementById('uploadModal').classList.add('active');
    }
    
    function closeUploadModal() {
        document.getElementById('uploadModal').classList.remove('active');
        document.getElementById('storyFile').value = '';
        document.getElementById('storyPreview').style.display = 'none';
    }
    
    function timeAgo(timestamp) {
        var date = new Date(timestamp);
        var now = new Date();
        var seconds = Math.floor((now - date) / 1000);
        
        if (seconds < 60) return 'Just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
        return Math.floor(seconds / 86400) + ' days ago';
    }
    
    // Upload area click
    document.getElementById('storyUploadArea').addEventListener('click', function() {
        document.getElementById('storyFile').click();
    });
    
    // File preview
    document.getElementById('storyFile').addEventListener('change', function(e) {
        var file = e.target.files[0];
        if (file) {
            var url = URL.createObjectURL(file);
            var preview = document.getElementById('storyPreview');
            var previewImage = document.getElementById('previewImage');
            var previewVideo = document.getElementById('previewVideo');
            
            if (file.type.startsWith('image/')) {
                previewImage.src = url;
                previewImage.style.display = 'block';
                previewVideo.style.display = 'none';
            } else {
                previewVideo.src = url;
                previewVideo.style.display = 'block';
                previewImage.style.display = 'none';
            }
            
            preview.style.display = 'block';
        }
    });
    </script>
</body>
</html>
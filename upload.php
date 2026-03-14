<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$title = isset($_POST['title']) ? $_POST['title'] : '';
$description = isset($_POST['description']) ? $_POST['description'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - Upload Large Video</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            overflow: hidden;
            background: #0a0a0a;
            color: white;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        /* App Container - Flex column for proper layout */
        .app-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }
        
        /* Fixed Header */
        .page-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 15px 20px;
            background: #111;
            border-bottom: 1px solid #333;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-shrink: 0;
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
        
        .page-header h1 {
            font-size: 22px;
            color: white;
            margin: 0;
        }
        
        /* Scrollable Content Area */
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
            padding: 20px;
            padding-bottom: 100px; /* Space for bottom nav */
        }
        
        /* Custom Scrollbar */
        .scrollable-content::-webkit-scrollbar {
            width: 6px;
        }
        
        .scrollable-content::-webkit-scrollbar-track {
            background: #1a1a1a;
            border-radius: 3px;
        }
        
        .scrollable-content::-webkit-scrollbar-thumb {
            background: #8B5CF6;
            border-radius: 3px;
        }
        
        .scrollable-content::-webkit-scrollbar-thumb:hover {
            background: #6D28D9;
        }
        
        /* Firefox scrollbar */
        .scrollable-content {
            scrollbar-width: thin;
            scrollbar-color: #8B5CF6 #1a1a1a;
        }
        
        .upload-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .upload-card {
            background: #111;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            border: 1px solid #333;
        }
        
        .upload-area {
            border: 3px dashed #333;
            border-radius: 15px;
            padding: 50px 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #1a1a1a;
            margin-bottom: 20px;
        }
        
        .upload-area:hover {
            border-color: #8B5CF6;
            background: rgba(139, 92, 246, 0.1);
        }
        
        .upload-area.dragover {
            border-color: #8B5CF6;
            background: rgba(139, 92, 246, 0.2);
            transform: scale(1.02);
        }
        
        .upload-area svg {
            width: 80px;
            height: 80px;
            stroke: #8B5CF6;
            margin-bottom: 20px;
        }
        
        .upload-area h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: white;
        }
        
        .upload-area p {
            color: #999;
            margin-bottom: 15px;
        }
        
        .file-info {
            display: inline-block;
            background: #222;
            padding: 8px 20px;
            border-radius: 25px;
            color: #8B5CF6;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .file-info strong {
            color: white;
            margin-right: 5px;
        }
        
        .format-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin: 15px 0;
        }
        
        .format-badge {
            background: #222;
            color: #999;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            border: 1px solid #333;
        }
        
        .format-badge.highlight {
            background: #8B5CF6;
            color: white;
            border-color: #8B5CF6;
        }
        
        .video-preview {
            margin-bottom: 20px;
            position: relative;
        }
        
        .video-preview video {
            width: 100%;
            max-height: 400px;
            border-radius: 10px;
            background: #000;
        }
        
        .change-video-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .file-details {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            display: none;
        }
        
        .file-details.show {
            display: block;
        }
        
        .file-detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #999;
            font-size: 14px;
        }
        
        .file-detail-value {
            color: #8B5CF6;
            font-weight: bold;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #999;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            background: #222;
            border: 1px solid #333;
            border-radius: 10px;
            color: white;
            font-size: 16px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .upload-progress {
            margin: 20px 0;
        }
        
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #222;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 10px;
            position: relative;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #8B5CF6, #6D28D9);
            width: 0%;
            transition: width 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .progress-text {
            text-align: center;
            color: #999;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .progress-stats {
            display: flex;
            justify-content: space-between;
            color: #666;
            font-size: 12px;
        }
        
        .upload-submit {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .upload-submit:hover:not(:disabled) {
            transform: scale(1.02);
            box-shadow: 0 5px 20px rgba(139, 92, 246, 0.4);
        }
        
        .upload-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .upload-submit.uploading {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }
        
        .info-card {
            background: #1a1a1a;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #8B5CF6;
        }
        
        .info-card h4 {
            color: #8B5CF6;
            margin-bottom: 15px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-card h4 svg {
            width: 20px;
            height: 20px;
            stroke: #8B5CF6;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            background: #222;
            padding: 10px;
            border-radius: 5px;
        }
        
        .info-label {
            color: #999;
            font-size: 12px;
            display: block;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #8B5CF6;
            font-weight: bold;
            font-size: 16px;
        }
        
        .error-message {
            background: rgba(244, 67, 54, 0.2);
            border: 1px solid #F44336;
            color: #F44336;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .success-message {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid #4CAF50;
            color: #4CAF50;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .chunk-info {
            font-size: 12px;
            color: #8B5CF6;
            margin-top: 5px;
            text-align: center;
        }
        
        .tips-list {
            color: #999;
            line-height: 1.8;
            margin-left: 20px;
        }
        
        .tips-list li {
            margin-bottom: 8px;
        }
        
        .tips-list li::marker {
            color: #8B5CF6;
        }
        
        /* Bottom Navigation - Fixed */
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
            flex-shrink: 0;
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
        }
        
        .nav-item.active {
            color: #8B5CF6;
        }
        
        .nav-item.upload-btn svg {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            border-radius: 50%;
            padding: 6px;
            width: 36px;
            height: 36px;
            margin-top: -10px;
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
        <!-- Fixed Header -->
        <div class="page-header">
            <a href="feed.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1>Upload Large Video</h1>
        </div>
        
        <!-- Scrollable Content -->
        <div class="scrollable-content">
            <div class="upload-container">
                <!-- Info Card -->
                <div class="info-card">
                    <h4>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <circle cx="12" cy="8" r="1"></circle>
                        </svg>
                        Upload Information
                    </h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Max File Size</span>
                            <span class="info-value">1GB</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Upload Method</span>
                            <span class="info-value">Chunked (1MB chunks)</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Supported Formats</span>
                            <span class="info-value">MP4, MOV, AVI, MKV</span>
                        </div>
                    </div>
                </div>
                
                <!-- Messages -->
                <div id="messages"></div>
                
                <!-- Upload Card -->
                <div class="upload-card">
                    <form id="uploadForm">
                        <!-- Upload Area -->
                        <div class="upload-area" id="uploadArea">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="12" y1="8" x2="12" y2="16"></line>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                            </svg>
                            <h3>Drop your video here</h3>
                            <p>or click to browse</p>
                            <div class="file-info">
                                <strong>Up to:</strong> 1GB
                            </div>
                            <div class="format-badges">
                                <span class="format-badge highlight">MP4</span>
                                <span class="format-badge">MOV</span>
                                <span class="format-badge">AVI</span>
                                <span class="format-badge">MKV</span>
                            </div>
                            <input type="file" name="video" id="videoInput" accept="video/*" style="display: none;">
                        </div>
                        
                        <!-- Video Preview -->
                        <div class="video-preview" id="videoPreview" style="display: none;">
                            <video controls id="previewVideo"></video>
                            <button type="button" class="change-video-btn" id="changeVideoBtn">Change Video</button>
                        </div>
                        
                        <!-- File Details -->
                        <div class="file-details" id="fileDetails">
                            <div class="file-detail-row">
                                <span>File Name:</span>
                                <span class="file-detail-value" id="fileName"></span>
                            </div>
                            <div class="file-detail-row">
                                <span>File Size:</span>
                                <span class="file-detail-value" id="fileSize"></span>
                            </div>
                            <div class="file-detail-row">
                                <span>Duration:</span>
                                <span class="file-detail-value" id="fileDuration">Calculating...</span>
                            </div>
                            <div class="file-detail-row">
                                <span>Chunks to upload:</span>
                                <span class="file-detail-value" id="totalChunks"></span>
                            </div>
                        </div>
                        
                        <!-- Video Details -->
                        <div class="form-group">
                            <label>Video Title</label>
                            <input type="text" name="title" id="videoTitle" placeholder="e.g., My Amazing Video" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" id="videoDescription" placeholder="Tell viewers about your video..." rows="4"></textarea>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="upload-progress" id="uploadProgress" style="display: none;">
                            <div class="progress-text" id="progressStatus">Preparing upload...</div>
                            <div class="progress-bar">
                                <div class="progress-fill" id="progressFill">0%</div>
                            </div>
                            <div class="progress-stats">
                                <span id="uploadedSize">0 MB</span>
                                <span id="uploadSpeed">0 MB/s</span>
                                <span id="timeRemaining">--:--</span>
                            </div>
                            <div class="chunk-info" id="chunkInfo"></div>
                        </div>
                        
                        <button type="submit" class="upload-submit" id="submitBtn">Upload Video</button>
                    </form>
                </div>
                
                <!-- Tips Card -->
                <div class="info-card">
                    <h4>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2v4M12 22v-4M4 12H2h2M20 12h2-2M5.64 5.64l-1.41 1.41 1.41-1.41M18.36 5.64l1.41 1.41-1.41-1.41M5.64 18.36l-1.41-1.41 1.41 1.41M18.36 18.36l1.41-1.41-1.41 1.41"></path>
                        </svg>
                        Tips for Large Uploads
                    </h4>
                    <ul class="tips-list">
                        <li>✅ Files are split into 1MB chunks - works on any server</li>
                        <li>✅ Upload will resume if interrupted (refresh the page)</li>
                        <li>✅ 1GB file takes about 10-30 minutes on good connection</li>
                        <li>✅ Don't close browser during upload</li>
                        <li>✅ MP4 format works best for playback</li>
                    </ul>
                </div>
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
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // DOM Elements
        var uploadArea = document.getElementById('uploadArea');
        var videoInput = document.getElementById('videoInput');
        var videoPreview = document.getElementById('videoPreview');
        var previewVideo = document.getElementById('previewVideo');
        var changeVideoBtn = document.getElementById('changeVideoBtn');
        var fileDetails = document.getElementById('fileDetails');
        var fileName = document.getElementById('fileName');
        var fileSize = document.getElementById('fileSize');
        var fileDuration = document.getElementById('fileDuration');
        var totalChunks = document.getElementById('totalChunks');
        var uploadProgress = document.getElementById('uploadProgress');
        var progressFill = document.getElementById('progressFill');
        var progressStatus = document.getElementById('progressStatus');
        var uploadedSize = document.getElementById('uploadedSize');
        var uploadSpeed = document.getElementById('uploadSpeed');
        var timeRemaining = document.getElementById('timeRemaining');
        var chunkInfo = document.getElementById('chunkInfo');
        var submitBtn = document.getElementById('submitBtn');
        var messages = document.getElementById('messages');
        var videoTitle = document.getElementById('videoTitle');
        var videoDescription = document.getElementById('videoDescription');
        
        var selectedFile = null;
        var chunkSize = 1024 * 1024; // 1MB chunks
        var totalChunksCount = 0;
        var uploading = false;
        var startTime = 0;
        var uploadedBytes = 0;
        
        // Drag and drop
        uploadArea.addEventListener('click', function() {
            videoInput.click();
        });
        
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            var file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('video/')) {
                handleFileSelect(file);
            } else {
                showMessage('Please drop a video file', 'error');
            }
        });
        
        // File selection
        videoInput.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                handleFileSelect(this.files[0]);
            }
        });
        
        function handleFileSelect(file) {
            selectedFile = file;
            
            // Check file size (1GB limit)
            if (file.size > 1073741824) {
                showMessage('File is too large. Maximum size is 1GB', 'error');
                videoInput.value = '';
                return;
            }
            
            // Show preview
            var url = URL.createObjectURL(file);
            previewVideo.src = url;
            videoPreview.style.display = 'block';
            uploadArea.style.display = 'none';
            
            // Show file details
            fileDetails.classList.add('show');
            fileName.textContent = file.name;
            
            // Format file size
            var size = file.size;
            var sizeText = '';
            if (size > 1073741824) {
                sizeText = (size / 1073741824).toFixed(2) + ' GB';
            } else if (size > 1048576) {
                sizeText = (size / 1048576).toFixed(2) + ' MB';
            } else {
                sizeText = (size / 1024).toFixed(2) + ' KB';
            }
            fileSize.textContent = sizeText;
            
            // Calculate chunks
            totalChunksCount = Math.ceil(file.size / chunkSize);
            totalChunks.textContent = totalChunksCount + ' chunks';
            
            // Get video duration
            previewVideo.onloadedmetadata = function() {
                var minutes = Math.floor(previewVideo.duration / 60);
                var seconds = Math.floor(previewVideo.duration % 60);
                fileDuration.textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            };
            
            // Enable submit button
            submitBtn.disabled = false;
        }
        
        // Change video button
        changeVideoBtn.addEventListener('click', function() {
            videoInput.value = '';
            videoPreview.style.display = 'none';
            uploadArea.style.display = 'block';
            fileDetails.classList.remove('show');
            submitBtn.disabled = true;
            selectedFile = null;
        });
        
        // Form submission
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!selectedFile) {
                showMessage('Please select a video', 'error');
                return;
            }
            
            if (!videoTitle.value.trim()) {
                showMessage('Please enter a video title', 'error');
                return;
            }
            
            startUpload();
        });
        
        function startUpload() {
            uploading = true;
            startTime = Date.now();
            uploadedBytes = 0;
            
            // Hide form elements
            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading...';
            submitBtn.classList.add('uploading');
            changeVideoBtn.disabled = true;
            
            // Show progress
            uploadProgress.style.display = 'block';
            
            // Start uploading chunks
            uploadChunk(0);
        }
        
        function uploadChunk(chunkIndex) {
            if (!uploading) return;
            
            var start = chunkIndex * chunkSize;
            var end = Math.min(start + chunkSize, selectedFile.size);
            var chunk = selectedFile.slice(start, end);
            
            var formData = new FormData();
            formData.append('chunk', chunk);
            formData.append('fileName', selectedFile.name);
            formData.append('chunkIndex', chunkIndex);
            formData.append('totalChunks', totalChunksCount);
            formData.append('fileSize', selectedFile.size);
            formData.append('title', videoTitle.value.trim());
            formData.append('description', videoDescription.value.trim());
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/upload_chunk.php', true);
            
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    // Update progress for this chunk
                }
            });
            
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        
                        if (response.error) {
                            showMessage('Error: ' + response.error, 'error');
                            resetUpload();
                            return;
                        }
                        
                        if (response.success) {
                            // Update progress
                            uploadedBytes += (end - start);
                            var percent = (uploadedBytes / selectedFile.size) * 100;
                            progressFill.style.width = percent + '%';
                            progressFill.textContent = Math.round(percent) + '%';
                            
                            // Update stats
                            var elapsed = (Date.now() - startTime) / 1000; // seconds
                            var speed = uploadedBytes / elapsed / 1024; // KB/s
                            var remainingBytes = selectedFile.size - uploadedBytes;
                            var remainingSeconds = remainingBytes / (speed * 1024);
                            
                            uploadedSize.textContent = formatBytes(uploadedBytes);
                            uploadSpeed.textContent = formatSpeed(speed * 1024);
                            
                            if (remainingSeconds > 0 && remainingSeconds < 86400) {
                                var mins = Math.floor(remainingSeconds / 60);
                                var secs = Math.floor(remainingSeconds % 60);
                                timeRemaining.textContent = mins + ':' + (secs < 10 ? '0' : '') + secs;
                            }
                            
                            chunkInfo.textContent = 'Uploading chunk ' + (chunkIndex + 1) + ' of ' + totalChunksCount;
                            
                            if (response.completed) {
                                // Upload complete
                                progressStatus.textContent = 'Upload complete!';
                                chunkInfo.textContent = '';
                                showMessage('Video uploaded successfully!', 'success');
                                
                                setTimeout(function() {
                                    window.location.href = 'feed.php';
                                }, 2000);
                                
                            } else {
                                // Upload next chunk
                                uploadChunk(chunkIndex + 1);
                            }
                        }
                    } catch (e) {
                        showMessage('Error processing response', 'error');
                        resetUpload();
                    }
                } else {
                    showMessage('Upload failed. Please try again.', 'error');
                    resetUpload();
                }
            };
            
            xhr.onerror = function() {
                showMessage('Network error. Please check your connection.', 'error');
                resetUpload();
            };
            
            xhr.send(formData);
        }
        
        function resetUpload() {
            uploading = false;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Upload Video';
            submitBtn.classList.remove('uploading');
            changeVideoBtn.disabled = false;
        }
        
        function showMessage(text, type) {
            var div = document.createElement('div');
            div.className = type === 'error' ? 'error-message' : 'success-message';
            div.textContent = text;
            messages.innerHTML = '';
            messages.appendChild(div);
            
            setTimeout(function() {
                if (div.parentNode) {
                    div.remove();
                }
            }, 5000);
        }
        
        function formatBytes(bytes) {
            if (bytes > 1073741824) {
                return (bytes / 1073741824).toFixed(2) + ' GB';
            } else if (bytes > 1048576) {
                return (bytes / 1048576).toFixed(2) + ' MB';
            } else if (bytes > 1024) {
                return (bytes / 1024).toFixed(2) + ' KB';
            } else {
                return bytes + ' B';
            }
        }
        
        function formatSpeed(bytesPerSec) {
            if (bytesPerSec > 1048576) {
                return (bytesPerSec / 1048576).toFixed(2) + ' MB/s';
            } else if (bytesPerSec > 1024) {
                return (bytesPerSec / 1024).toFixed(2) + ' KB/s';
            } else {
                return bytesPerSec.toFixed(2) + ' B/s';
            }
        }
    });
    </script>
</body>
</html>
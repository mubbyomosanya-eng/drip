<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $bio = trim($_POST['bio']);
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Update username
    if (!empty($username) && $username !== $user['username']) {
        // Check if username already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $user_id);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $error = "Username already taken";
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $username, $user_id);
            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                $success = "Username updated successfully!";
                // Refresh user data
                $user = getUserById($user_id);
            }
        }
    }
    
    // Update bio
    if ($bio !== $user['bio']) {
        $stmt = $conn->prepare("UPDATE users SET bio = ? WHERE id = ?");
        $stmt->bind_param("si", $bio, $user_id);
        if ($stmt->execute()) {
            $success = $success ? $success . " Bio updated!" : "Bio updated successfully!";
            // Refresh user data
            $user = getUserById($user_id);
        }
    }
    
    // Change password
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required to change password";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match";
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters";
        } else {
            // Verify current password
            if (md5($current_password) === $user['password']) {
                $new_hashed = md5($new_password);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $new_hashed, $user_id);
                if ($stmt->execute()) {
                    $success = "Password changed successfully!";
                }
            } else {
                $error = "Current password is incorrect";
            }
        }
    }
}

// Handle avatar upload
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif');
    $file_type = $_FILES['avatar']['type'];
    
    if (in_array($file_type, $allowed_types)) {
        $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
        $upload_path = 'assets/uploads/avatars/' . $filename;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
            // Update database
            $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $filename, $user_id);
            if ($stmt->execute()) {
                $success = "Avatar updated successfully!";
                // Refresh user data
                $user = getUserById($user_id);
            }
        } else {
            $error = "Failed to upload avatar";
        }
    } else {
        $error = "Only JPG, PNG, and GIF files are allowed";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>DRIP - Edit Profile</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Global scroll fixes */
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
        
        /* App container */
        .app-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }
        
        /* Fixed header - stays at top */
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
        
        /* Scrollable content area */
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
            padding: 20px;
            padding-bottom: 100px; /* Extra space at bottom */
        }
        
        /* Custom scrollbar */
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
        
        /* Profile sections */
        .profile-section {
            background: #111;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border: 1px solid #222;
        }
        
        .section-title {
            color: #8B5CF6;
            margin-bottom: 20px;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title svg {
            width: 24px;
            height: 24px;
            stroke: #8B5CF6;
        }
        
        /* Avatar section */
        .avatar-section {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .current-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid #8B5CF6;
            margin-bottom: 15px;
            object-fit: cover;
        }
        
        .avatar-upload {
            position: relative;
            display: inline-block;
        }
        
        .avatar-upload input {
            display: none;
        }
        
        .avatar-upload label {
            background: #8B5CF6;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            cursor: pointer;
            display: inline-block;
            transition: background 0.2s;
            font-size: 14px;
        }
        
        .avatar-upload label:hover {
            background: #6D28D9;
        }
        
        /* Form groups */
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
            padding: 12px 15px;
            background: #222;
            border: 1px solid #333;
            border-radius: 10px;
            color: white;
            font-size: 15px;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        /* Password hint */
        .password-hint {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }
        
        /* Save button */
        .btn-save {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        
        .btn-save:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
        }
        
        /* Message boxes */
        .success-message {
            background: rgba(76, 175, 80, 0.15);
            border: 1px solid #4CAF50;
            color: #4CAF50;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .error-message {
            background: rgba(244, 67, 54, 0.15);
            border: 1px solid #F44336;
            color: #F44336;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        /* Divider */
        .divider {
            height: 1px;
            background: #333;
            margin: 30px 0;
        }
        
        /* Bottom navigation - fixed */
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
        
        /* Info text */
        .info-text {
            color: #666;
            font-size: 13px;
            margin-top: 10px;
            text-align: center;
        }
        
        /* Loading indicator */
        .loading-spinner {
            width: 30px;
            height: 30px;
            border: 2px solid #333;
            border-top-color: #8B5CF6;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 20px auto;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Fixed Header -->
        <div class="page-header">
            <a href="profile.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1>Edit Profile</h1>
        </div>
        
        <!-- Scrollable Content -->
        <div class="scrollable-content">
            <!-- Success/Error Messages -->
            <?php if ($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Avatar Upload Section -->
            <div class="profile-section">
                <div class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Profile Picture
                </div>
                
                <div class="avatar-section">
                    <img src="assets/uploads/avatars/<?php echo $user['avatar']; ?>" alt="Avatar" class="current-avatar" id="avatarPreview">
                    
                    <form method="POST" enctype="multipart/form-data" id="avatarForm">
                        <div class="avatar-upload">
                            <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/gif">
                            <label for="avatarInput">Choose New Picture</label>
                        </div>
                    </form>
                    <div class="info-text">Recommended: Square image, at least 200x200 pixels</div>
                </div>
            </div>
            
            <!-- Profile Information Section -->
            <div class="profile-section">
                <div class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Profile Information
                </div>
                
                <form method="POST" id="profileForm">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Bio</label>
                        <?php 
                        $bio_value = isset($user['bio']) ? $user['bio'] : '';
                        ?>
                        <textarea name="bio" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($bio_value); ?></textarea>
                    </div>
            </div>
            
            <!-- Password Change Section -->
            <div class="profile-section">
                <div class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    Change Password
                </div>
                
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" placeholder="Enter current password">
                </div>
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Enter new password">
                    <div class="password-hint">Minimum 6 characters</div>
                </div>
                
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password">
                </div>
                
                <button type="submit" class="btn-save">Save Changes</button>
                </form>
            </div>
            
            <!-- Extra padding at bottom for smooth scrolling -->
            <div style="height: 30px;"></div>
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
            <a href="stories.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="8"></circle>
                    <path d="M12 8v4l3 3"></path>
                </svg>
                <span>Stories</span>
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
    // Preview avatar before upload
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            
            reader.readAsDataURL(this.files[0]);
            
            // Auto-submit avatar form
            document.getElementById('avatarForm').submit();
        }
    });
    
    // Smooth scroll to top after form submission
    window.onload = function() {
        if (window.location.hash) {
            setTimeout(function() {
                document.querySelector('.scrollable-content').scrollTop = 0;
            }, 100);
        }
    };
    </script>
</body>
</html>
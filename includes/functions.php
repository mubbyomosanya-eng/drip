<?php
// Set default timezone
date_default_timezone_set('Africa/Lagos');

require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ============= USER FUNCTIONS =============
function getUserById($id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id, username, email, password, bio, avatar, total_drip_points, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    $stmt->bind_result($id, $username, $email, $password, $bio, $avatar, $total_drip_points, $created_at);
    
    if ($stmt->fetch()) {
        return array(
            'id' => $id,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'bio' => $bio,
            'avatar' => $avatar,
            'total_drip_points' => $total_drip_points,
            'created_at' => $created_at
        );
    }
    return null;
}

// ============= VIDEO FUNCTIONS =============
function getVideoById($id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT v.id, v.user_id, v.title, v.description, v.video_path, v.thumbnail_path, v.views, v.created_at,
               u.username, u.avatar 
        FROM videos v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    $stmt->bind_result($id, $user_id, $title, $description, $video_path, $thumbnail_path, $views, $created_at, $username, $avatar);
    
    if ($stmt->fetch()) {
        return array(
            'id' => $id,
            'user_id' => $user_id,
            'title' => $title,
            'description' => $description,
            'video_path' => $video_path,
            'thumbnail_path' => $thumbnail_path,
            'views' => $views,
            'created_at' => $created_at,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    return null;
}

function getVideoDripCount($video_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM drips WHERE video_id = ?");
    $stmt->bind_param("i", $video_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return $count ? $count : 0;
}

function hasUserDripped($user_id, $video_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM drips WHERE user_id = ? AND video_id = ?");
    $stmt->bind_param("ii", $user_id, $video_id);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

function getCommentCount($video_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM comments WHERE video_id = ?");
    $stmt->bind_param("i", $video_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return $count ? $count : 0;
}

function getFeedVideos($page = 1, $limit = 10) {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    $videos = array();
    
    $stmt = $conn->prepare("
        SELECT v.id, v.user_id, v.title, v.video_path, v.views, v.created_at,
               u.username, u.avatar
        FROM videos v
        JOIN users u ON v.user_id = u.id
        ORDER BY v.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    
    $stmt->bind_result($id, $user_id, $title, $video_path, $views, $created_at, $username, $avatar);
    
    while ($stmt->fetch()) {
        $videos[] = array(
            'id' => $id,
            'user_id' => $user_id,
            'title' => $title,
            'video_path' => $video_path,
            'views' => $views,
            'created_at' => $created_at,
            'username' => $username,
            'avatar' => $avatar,
            'drip_count' => getVideoDripCount($id),
            'comment_count' => getCommentCount($id)
        );
    }
    
    return $videos;
}

function deleteVideo($video_id, $user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT video_path FROM videos WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $video_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($video_path);
    
    if ($stmt->fetch()) {
        $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM videos WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $video_id, $user_id);
        
        if ($stmt->execute()) {
            $full_path = $_SERVER['DOCUMENT_ROOT'] . '/DRIP/' . $video_path;
            if (file_exists($full_path)) {
                unlink($full_path);
            }
            return true;
        }
    }
    $stmt->close();
    return false;
}

// ============= CONNECTION FUNCTIONS =============
function areConnected($user_id, $other_user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'connected'");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->store_result();
    $result1 = $stmt->num_rows > 0;
    $stmt->close();
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'connected'");
    $stmt->bind_param("ii", $other_user_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $result2 = $stmt->num_rows > 0;
    $stmt->close();
    
    return $result1 && $result2;
}

function getConnectionStatus($user_id, $other_user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'connected'");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->store_result();
    $connected1 = $stmt->num_rows > 0;
    $stmt->close();
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'connected'");
    $stmt->bind_param("ii", $other_user_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $connected2 = $stmt->num_rows > 0;
    $stmt->close();
    
    if ($connected1 && $connected2) {
        return 'connected';
    }
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->store_result();
    $pending_sent = $stmt->num_rows > 0;
    $stmt->close();
    
    if ($pending_sent) {
        return 'pending_sent';
    }
    
    $stmt = $conn->prepare("SELECT id FROM connections WHERE user_id = ? AND connected_user_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $other_user_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $pending_received = $stmt->num_rows > 0;
    $stmt->close();
    
    if ($pending_received) {
        return 'pending_received';
    }
    
    return 'none';
}

function getConnectionCount($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count FROM connections c1 
        JOIN connections c2 ON c1.user_id = c2.connected_user_id AND c1.connected_user_id = c2.user_id
        WHERE c1.user_id = ? AND c1.status = 'connected' AND c2.status = 'connected'
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return $count ? $count : 0;
}

function getConnections($user_id) {
    global $conn;
    
    $connections = array();
    
    $stmt = $conn->prepare("
        SELECT u.id, u.username, u.avatar 
        FROM connections c1
        JOIN connections c2 ON c1.user_id = c2.connected_user_id AND c1.connected_user_id = c2.user_id
        JOIN users u ON u.id = c1.connected_user_id
        WHERE c1.user_id = ? AND c1.status = 'connected' AND c2.status = 'connected'
        ORDER BY u.username ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username, $avatar);
    
    while ($stmt->fetch()) {
        $connections[] = array(
            'id' => $id,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    $stmt->close();
    
    return $connections;
}

function getPendingRequests($user_id) {
    global $conn;
    
    $requests = array();
    
    $stmt = $conn->prepare("
        SELECT u.id, u.username, u.avatar 
        FROM connections c
        JOIN users u ON u.id = c.user_id
        WHERE c.connected_user_id = ? AND c.status = 'pending'
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username, $avatar);
    
    while ($stmt->fetch()) {
        $requests[] = array(
            'id' => $id,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    $stmt->close();
    
    return $requests;
}

// ============= MESSAGE FUNCTIONS =============
function getMessages($user_id, $other_user_id) {
    global $conn;
    
    $messages = array();
    
    $stmt = $conn->prepare("
        SELECT m.*, u.username, u.avatar 
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("iiii", $user_id, $other_user_id, $other_user_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $sender_id, $receiver_id, $message, $is_read, $created_at, $username, $avatar);
    
    while ($stmt->fetch()) {
        $messages[] = array(
            'id' => $id,
            'sender_id' => $sender_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
            'is_read' => $is_read,
            'created_at' => $created_at,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    $stmt->close();
    
    return $messages;
}

function getUnreadMessageCount($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return $count ? $count : 0;
}

function getChatContacts($user_id) {
    global $conn;
    
    $contacts = array();
    
    $stmt = $conn->prepare("
        SELECT DISTINCT 
            u.id, u.username, u.avatar,
            (SELECT message FROM messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_time,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = u.id AND is_read = 0) as unread
        FROM messages m
        JOIN users u ON (u.id = m.sender_id OR u.id = m.receiver_id)
        WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.id != ?
        GROUP BY u.id
        ORDER BY last_time DESC
    ");
    $stmt->bind_param("iiiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username, $avatar, $last_message, $last_time, $unread);
    
    while ($stmt->fetch()) {
        $contacts[] = array(
            'id' => $id,
            'username' => $username,
            'avatar' => $avatar,
            'last_message' => $last_message,
            'last_time' => $last_time,
            'unread' => $unread
        );
    }
    $stmt->close();
    
    return $contacts;
}

// ============= UTILITY FUNCTIONS =============
function formatNumber($num) {
    if ($num > 1000000) {
        return round($num / 1000000, 1) . 'M';
    } elseif ($num > 1000) {
        return round($num / 1000, 1) . 'K';
    } else {
        return $num;
    }
}

function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    if ($time_ago === false) {
        return 'Just Now';
    }
    
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

// ============= AD FUNCTIONS =============
function getActiveAds() {
    global $conn;
    
    $ads = array();
    
    $result = $conn->query("SELECT * FROM ads WHERE status = 'active' ORDER BY RAND() LIMIT 5");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $ads[] = $row;
        }
    }
    
    return $ads;
}

function trackAdView($ad_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE ads SET views = views + 1 WHERE id = ?");
    $stmt->bind_param("i", $ad_id);
    $stmt->execute();
    $stmt->close();
}

function trackAdClick($ad_id, $user_id = null) {
    global $conn;
    
    $ip = $_SERVER['REMOTE_ADDR'];
    
    $stmt = $conn->prepare("UPDATE ads SET clicks = clicks + 1 WHERE id = ?");
    $stmt->bind_param("i", $ad_id);
    $stmt->execute();
    $stmt->close();
    
    $stmt = $conn->prepare("INSERT INTO ad_clicks (ad_id, user_id, ip_address) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $ad_id, $user_id, $ip);
    $stmt->execute();
    $stmt->close();
}

// ============================================
// 1. PUSH NOTIFICATIONS FUNCTIONS
// ============================================

// OneSignal configuration (sign up free at onesignal.com)
$onesignal_app_id = '712682ee-3b87-4097-aea1-2aca9e83f864'; // Replace with your actual ID
$onesignal_api_key = 'zmcw2cjwaenaesnazuhnppsvi'; // Replace with your actual key

function registerDevice($user_id, $device_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM user_devices WHERE user_id = ? AND device_id = ?");
    $stmt->bind_param("is", $user_id, $device_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows == 0) {
        $stmt->close();
        $stmt = $conn->prepare("INSERT INTO user_devices (user_id, device_id) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $device_id);
        $stmt->execute();
    }
    $stmt->close();
}

function unregisterDevice($user_id, $device_id) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM user_devices WHERE user_id = ? AND device_id = ?");
    $stmt->bind_param("is", $user_id, $device_id);
    $stmt->execute();
    $stmt->close();
}

function createNotification($user_id, $type, $title, $message, $data = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, data) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $type, $title, $message, $data);
    $stmt->execute();
    $notification_id = $stmt->insert_id;
    $stmt->close();
    
    // Also send push notification
    sendPushNotification($user_id, $title, $message, $data);
    
    return $notification_id;
}

function sendPushNotification($user_id, $title, $message, $data = '') {
    global $conn, $onesignal_app_id, $onesignal_api_key;
    
    // Get user's device IDs
    $stmt = $conn->prepare("SELECT device_id FROM user_devices WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($device_id);
    
    $device_ids = array();
    while ($stmt->fetch()) {
        $device_ids[] = $device_id;
    }
    $stmt->close();
    
    if (empty($device_ids)) {
        return false;
    }
    
    // Parse data if it's JSON string
    $data_array = array();
    if (!empty($data)) {
        $data_array = json_decode($data, true);
        if (!is_array($data_array)) {
            $data_array = array('data' => $data);
        }
    }
    
    // Prepare notification content
    $fields = array(
        'app_id' => $onesignal_app_id,
        'include_player_ids' => $device_ids,
        'data' => $data_array,
        'contents' => array('en' => $message),
        'headings' => array('en' => $title),
        'android_sound' => 'notification',
        'ios_sound' => 'notification.caf'
    );
    
    // Send via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Basic ' . $onesignal_api_key
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_POST, TRUE);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response;
}

function getUnreadNotificationsCount($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return $count ? $count : 0;
}

function markNotificationsAsRead($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// ============================================
// 2. STORIES FUNCTIONS
// ============================================

function createStory($user_id, $media_path, $media_type) {
    global $conn;
    
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $stmt = $conn->prepare("INSERT INTO stories (user_id, media_path, media_type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $media_path, $media_type, $expires_at);
    $stmt->execute();
    $story_id = $stmt->insert_id;
    $stmt->close();
    
    return $story_id;
}

function getActiveStories($user_id = null) {
    global $conn;
    
    $stories = array();
    
    $sql = "
        SELECT s.*, u.username, u.avatar, u.verified 
        FROM stories s
        JOIN users u ON s.user_id = u.id
        WHERE s.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ";
    
    if ($user_id) {
        $sql .= " AND s.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $stmt->bind_result($id, $story_user_id, $media_path, $media_type, $created_at, $expires_at, $views, $username, $avatar, $verified);
    
    while ($stmt->fetch()) {
        $stories[] = array(
            'id' => $id,
            'user_id' => $story_user_id,
            'media_path' => $media_path,
            'media_type' => $media_type,
            'created_at' => $created_at,
            'expires_at' => $expires_at,
            'views' => $views,
            'username' => $username,
            'avatar' => $avatar,
            'verified' => $verified
        );
    }
    $stmt->close();
    
    return $stories;
}

function hasUserViewedStory($story_id, $user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM story_views WHERE story_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $story_id, $user_id);
    $stmt->execute();
    $stmt->store_result();
    $viewed = $stmt->num_rows > 0;
    $stmt->close();
    
    return $viewed;
}

function markStoryAsViewed($story_id, $user_id) {
    global $conn;
    
    // Check if already viewed
    if (hasUserViewedStory($story_id, $user_id)) {
        return false;
    }
    
    // Add view record
    $stmt = $conn->prepare("INSERT INTO story_views (story_id, user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $story_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Increment view count
    $stmt = $conn->prepare("UPDATE stories SET views = views + 1 WHERE id = ?");
    $stmt->bind_param("i", $story_id);
    $stmt->execute();
    $stmt->close();
    
    return true;
}

function deleteExpiredStories() {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM stories WHERE expires_at < NOW()");
    $stmt->execute();
    $stmt->close();
}

// ============================================
// 3. VERIFIED BADGES FUNCTIONS
// ============================================

function isUserVerified($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT verified FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($verified);
    $stmt->fetch();
    
    return $verified == 1;
}

function verifyUser($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE users SET verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

function unverifyUser($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE users SET verified = 0 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// ============================================
// 4. REPORT/BLOCK FUNCTIONS
// ============================================

function reportUser($reporter_id, $reported_user_id, $reason, $details = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_user_id, reason, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $reporter_id, $reported_user_id, $reason, $details);
    $stmt->execute();
    $report_id = $stmt->insert_id;
    $stmt->close();
    
    return $report_id;
}

function reportVideo($reporter_id, $reported_video_id, $reason, $details = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_video_id, reason, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $reporter_id, $reported_video_id, $reason, $details);
    $stmt->execute();
    $report_id = $stmt->insert_id;
    $stmt->close();
    
    return $report_id;
}

function reportComment($reporter_id, $reported_comment_id, $reason, $details = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_comment_id, reason, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $reporter_id, $reported_comment_id, $reason, $details);
    $stmt->execute();
    $report_id = $stmt->insert_id;
    $stmt->close();
    
    return $report_id;
}

function blockUser($user_id, $blocked_user_id) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO blocks (user_id, blocked_user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $blocked_user_id);
    $stmt->execute();
    $stmt->close();
    
    // Also remove any connections
    $stmt = $conn->prepare("DELETE FROM connections WHERE (user_id = ? AND connected_user_id = ?) OR (user_id = ? AND connected_user_id = ?)");
    $stmt->bind_param("iiii", $user_id, $blocked_user_id, $blocked_user_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

function unblockUser($user_id, $blocked_user_id) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM blocks WHERE user_id = ? AND blocked_user_id = ?");
    $stmt->bind_param("ii", $user_id, $blocked_user_id);
    $stmt->execute();
    $stmt->close();
}

function isUserBlocked($user_id, $other_user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id FROM blocks WHERE user_id = ? AND blocked_user_id = ?");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->store_result();
    $blocked = $stmt->num_rows > 0;
    $stmt->close();
    
    return $blocked;
}

// ============================================
// 5. SHARE FUNCTIONS
// ============================================

function getShareLinks($video_id, $video_title, $video_url) {
    $encoded_url = urlencode($video_url);
    $encoded_title = urlencode($video_title);
    
    $links = array(
        'whatsapp' => 'https://api.whatsapp.com/send?text=' . $encoded_title . '%20-%20' . $encoded_url,
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url,
        'twitter' => 'https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url,
        'telegram' => 'https://t.me/share/url?url=' . $encoded_url . '&text=' . $encoded_title,
        'email' => 'mailto:?subject=' . $encoded_title . '&body=Check%20this%20video:%20' . $encoded_url
    );
    
    return $links;
}
?>
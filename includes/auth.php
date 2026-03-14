<?php
require_once 'config.php';
require_once 'functions.php';

function registerUser($username, $email, $password) {
    global $conn;
    
    // Simple MD5 hashing for compatibility
    $hashed_password = md5($password);
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $hashed_password);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return false;
    }
}

function loginUser($username, $password) {
    global $conn;
    
    // Use bind_result instead of get_result
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    
    // Bind variables to result columns
    $stmt->bind_result($id, $db_username, $db_password);
    
    // Fetch the result
    if ($stmt->fetch()) {
        // Compare MD5 hashes
        if (md5($password) === $db_password) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $db_username;
            return true;
        }
    }
    return false;
}

function logoutUser() {
    session_destroy();
    return true;
}

// Fix: Use array() instead of [] for older PHP
function getUserVideos($user_id) {
    global $conn;
    
    $videos = array(); // Changed from []
    
    $stmt = $conn->prepare("SELECT id, title, video_path, created_at FROM videos WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $title, $path, $created);
    
    while ($stmt->fetch()) {
        $videos[] = array( // Changed from []
            'id' => $id,
            'title' => $title,
            'video_path' => $path,
            'created_at' => $created
        );
    }
    
    return $videos;
}
?>
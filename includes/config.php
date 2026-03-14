<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'drip_app');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Site configuration
define('SITE_URL', 'http://localhost/DRIP/');
define('UPLOAD_DIR', $_SERVER['DOCUMENT_ROOT'] . '/DRIP/assets/uploads/');
define('VIDEO_UPLOAD_DIR', UPLOAD_DIR . 'videos/');

// Create upload directories if they don't exist
if (!file_exists(VIDEO_UPLOAD_DIR)) {
    mkdir(VIDEO_UPLOAD_DIR, 0777, true);
}

// Color scheme
define('PRIMARY_PURPLE', '#8B5CF6');
define('SECONDARY_PURPLE', '#6D28D9');
?>
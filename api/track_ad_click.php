<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

session_start();
$user_id = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
}

$ad_id = 0;
if (isset($_POST['ad_id'])) {
    $ad_id = (int)$_POST['ad_id'];
}

$ip = $_SERVER['REMOTE_ADDR'];

if ($ad_id > 0) {
    // Update clicks count
    $conn->query("UPDATE ads SET clicks = clicks + 1 WHERE id = $ad_id");
    
    // Record click
    $stmt = $conn->prepare("INSERT INTO ad_clicks (ad_id, user_id, ip_address) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $ad_id, $user_id, $ip);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode(array('success' => true));
} else {
    echo json_encode(array('success' => false));
}
?>
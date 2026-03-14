<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('success' => false, 'error' => 'Not authenticated'));
    exit;
}

$user_id = $_SESSION['user_id'];
$device_id = isset($_POST['device_id']) ? $_POST['device_id'] : '';

if (!empty($device_id)) {
    registerDevice($user_id, $device_id);
    echo json_encode(array('success' => true));
} else {
    echo json_encode(array('success' => false, 'error' => 'No device ID'));
}
?>
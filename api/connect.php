<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('error' => 'Not authenticated'));
    exit;
}

$user_id = $_SESSION['user_id'];
$other_user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

if (!$other_user_id || $other_user_id == $user_id) {
    echo json_encode(array('error' => 'Invalid user ID'));
    exit;
}

// Check current connection status
$status = getConnectionStatus($user_id, $other_user_id);
$response = array('success' => true);

if ($status == 'none') {
    // Send connection request
    $stmt = $conn->prepare("INSERT INTO connections (user_id, connected_user_id, status) VALUES (?, ?, 'pending')");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    
    if ($stmt->execute()) {
        $response['status'] = 'pending';
        $response['message'] = 'Connection request sent';
    } else {
        $response['success'] = false;
        $response['error'] = 'Failed to send request';
    }
    $stmt->close();
    
} elseif ($status == 'pending_sent') {
    // Cancel request
    $stmt = $conn->prepare("DELETE FROM connections WHERE user_id = ? AND connected_user_id = ?");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->close();
    
    $response['status'] = 'removed';
    $response['message'] = 'Request cancelled';
    
} elseif ($status == 'pending_received') {
    // Accept request
    $stmt = $conn->prepare("UPDATE connections SET status = 'connected' WHERE user_id = ? AND connected_user_id = ?");
    $stmt->bind_param("ii", $other_user_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Also create reverse connection
    $stmt = $conn->prepare("INSERT INTO connections (user_id, connected_user_id, status) VALUES (?, ?, 'connected')");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    $stmt->close();
    
    $response['status'] = 'accepted';
    $response['message'] = 'Connection accepted';
    
} elseif ($status == 'connected') {
    // Disconnect
    $stmt = $conn->prepare("DELETE FROM connections WHERE (user_id = ? AND connected_user_id = ?) OR (user_id = ? AND connected_user_id = ?)");
    $stmt->bind_param("iiii", $user_id, $other_user_id, $other_user_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    $response['status'] = 'removed';
    $response['message'] = 'Disconnected';
}

echo json_encode($response);
?>
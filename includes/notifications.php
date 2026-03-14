<?php
// OneSignal configuration
$onesignal_app_id = 'YOUR_APP_ID_HERE'; // Get from OneSignal dashboard
$onesignal_api_key = 'YOUR_API_KEY_HERE'; // Get from OneSignal dashboard

function sendPushNotification($user_id, $title, $message, $data = array()) {
    global $conn, $onesignal_app_id, $onesignal_api_key;
    
    // Get user's device IDs from database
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
    
    // Prepare notification content
    $content = array(
        "en" => $message
    );
    
    $heading = array(
        "en" => $title
    );
    
    // Build notification
    $fields = array(
        'app_id' => $onesignal_app_id,
        'include_player_ids' => $device_ids,
        'data' => $data,
        'contents' => $content,
        'headings' => $heading,
        'android_sound' => 'notification',
        'ios_sound' => 'notification.caf',
        'small_icon' => 'ic_stat_onesignal_default',
        'large_icon' => 'ic_stat_onesignal_default'
    );
    
    // Send via OneSignal API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Basic ' . $onesignal_api_key
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_HEADER, FALSE);
    curl_setopt($ch, CURLOPT_POST, TRUE);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response;
}

function registerDevice($user_id, $device_id) {
    global $conn;
    
    // Check if device already registered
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
?>
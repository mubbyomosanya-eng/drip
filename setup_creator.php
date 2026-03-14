<?php
require_once 'includes/config.php';

// Check if creator account exists
$check = $conn->query("SELECT id FROM users WHERE username = 'DRIP_Official'");
if ($check->num_rows == 0) {
    // Create creator account
    $username = 'DRIP_Official';
    $email = 'creator@dripapp.com';
    $password = md5('DRIP_Creator_2024!');
    $bio = 'Official DRIP Creator Account - All YouTube reel points go here!';
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, bio, avatar, verified) VALUES (?, ?, ?, ?, 'creator_avatar.png', 1)");
    $stmt->bind_param("ssss", $username, $email, $password, $bio);
    
    if ($stmt->execute()) {
        $creator_id = $stmt->insert_id;
        
        // Update settings
        $conn->query("UPDATE app_settings SET setting_value = '$creator_id' WHERE setting_key = 'creator_user_id'");
        
        echo "Creator account created with ID: $creator_id<br>";
    } else {
        echo "Error creating creator account: " . $conn->error;
    }
    $stmt->close();
} else {
    $row = $check->fetch_assoc();
    echo "Creator account already exists with ID: " . $row['id'];
}

// Update user count
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
$conn->query("UPDATE app_settings SET setting_value = '" . $row['count'] . "' WHERE setting_key = 'total_users'");

echo "<br>Total users: " . $row['count'];
?>
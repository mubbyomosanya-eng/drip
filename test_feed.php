<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
echo "<h1>Feed Debug</h1>";
echo "<p>Your User ID: " . $user_id . "</p>";

// Get all videos with user info
$result = $conn->query("
    SELECT v.id, v.user_id, u.username 
    FROM videos v 
    JOIN users u ON v.user_id = u.id 
    ORDER BY v.created_at DESC 
    LIMIT 10
");

echo "<h2>Videos in Feed:</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Video ID</th><th>User ID</th><th>Username</th><th>Is Your Video?</th><th>Show Connect?</th></tr>";

while ($row = $result->fetch_assoc()) {
    $is_yours = ($row['user_id'] == $user_id) ? 'YES' : 'NO';
    $show_connect = ($row['user_id'] != $user_id) ? 'YES' : 'NO';
    
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td>" . $row['username'] . "</td>";
    echo "<td style='color:" . ($is_yours == 'YES' ? 'red' : 'green') . ";'>" . $is_yours . "</td>";
    echo "<td style='color:" . ($show_connect == 'YES' ? 'green' : 'red') . ";'>" . $show_connect . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Testing Connection Status:</h2>";
// Test with another user if exists
$other_user = $conn->query("SELECT id FROM users WHERE id != $user_id LIMIT 1");
if ($other_user->num_rows > 0) {
    $other = $other_user->fetch_assoc();
    $status = getConnectionStatus($user_id, $other['id']);
    echo "<p>Connection status with user " . $other['id'] . ": <strong>" . $status . "</strong></p>";
} else {
    echo "<p>No other users found. Create another account to test connections.</p>";
}
?>
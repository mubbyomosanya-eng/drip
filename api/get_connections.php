<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    echo '<p style="color: #999; text-align: center;">Please login to see connections</p>';
    exit;
}

$user_id = $_SESSION['user_id'];
$connections = getConnections($user_id);
$pending = getPendingRequests($user_id);

if (count($pending) > 0) {
    echo '<h4 style="color: #8B5CF6; margin-bottom: 15px;">Pending Requests</h4>';
    
    foreach ($pending as $user) {
        ?>
        <div class="connection-item">
            <img src="../assets/uploads/avatars/<?php echo $user['avatar']; ?>" class="connection-avatar">
            <div class="connection-info">
                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                <span class="connection-status">Wants to connect</span>
            </div>
            <button class="connect-back-btn" onclick="connectBack(<?php echo $user['id']; ?>)">Accept</button>
        </div>
        <?php
    }
}

if (count($connections) > 0) {
    if (count($pending) > 0) {
        echo '<h4 style="color: #8B5CF6; margin: 20px 0 15px;">Your Connections</h4>';
    } else {
        echo '<h4 style="color: #8B5CF6; margin-bottom: 15px;">Your Connections</h4>';
    }
    
    foreach ($connections as $user) {
        ?>
        <div class="connection-item" onclick="window.location.href='../profile.php?id=<?php echo $user['id']; ?>'">
            <img src="../assets/uploads/avatars/<?php echo $user['avatar']; ?>" class="connection-avatar">
            <div class="connection-info">
                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                <span class="connection-status">Connected</span>
            </div>
        </div>
        <?php
    }
}

if (count($pending) == 0 && count($connections) == 0) {
    echo '<p style="color: #999; text-align: center;">No connections yet</p>';
}
?>
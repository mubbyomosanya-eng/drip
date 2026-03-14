<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Check if admin (you can set first user as admin)
$user_id = $_SESSION['user_id'];
if ($user_id != 1) { // User ID 1 is admin
    header('Location: ../feed.php');
    exit;
}

if (isset($_POST['verify'])) {
    $verify_user_id = (int)$_POST['user_id'];
    $stmt = $conn->prepare("UPDATE users SET verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $verify_user_id);
    $stmt->execute();
    $stmt->close();
}

if (isset($_POST['unverify'])) {
    $unverify_user_id = (int)$_POST['user_id'];
    $stmt = $conn->prepare("UPDATE users SET verified = 0 WHERE id = ?");
    $stmt->bind_param("i", $unverify_user_id);
    $stmt->execute();
    $stmt->close();
}

// Get all users
$users = $conn->query("SELECT id, username, verified FROM users ORDER BY username");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin - Verify Users</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        
        .user-list {
            background: #111;
            border-radius: 10px;
            padding: 20px;
        }
        
        .user-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border-bottom: 1px solid #333;
        }
        
        .user-item:last-child {
            border-bottom: none;
        }
        
        .verify-btn {
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .verified {
            color: #4CAF50;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Verify Users</h1>
        <div class="user-list">
            <?php while ($user = $users->fetch_assoc()): ?>
                <div class="user-item">
                    <span>@<?php echo $user['username']; ?></span>
                    <?php if ($user['verified']): ?>
                        <span class="verified">✓ Verified</span>
                        <form method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" name="unverify" class="verify-btn">Remove</button>
                        </form>
                    <?php else: ?>
                        <span>Not verified</span>
                        <form method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" name="verify" class="verify-btn">Verify</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
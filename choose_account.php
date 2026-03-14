<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['temp_email']) || !isset($_SESSION['temp_password']) || !isset($_SESSION['temp_users'])) {
    header('Location: login.php');
    exit;
}

$users = $_SESSION['temp_users'];
$email = $_SESSION['temp_email'];
$password = $_SESSION['temp_password'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    
    // Verify password again
    $stmt = $conn->prepare("SELECT username FROM users WHERE id = ? AND password = ?");
    $hashed = md5($password);
    $stmt->bind_param("is", $user_id, $hashed);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $user['username'];
        
        // Clear temp data
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_password']);
        unset($_SESSION['temp_users']);
        
        header('Location: feed.php');
        exit;
    } else {
        $error = "Invalid selection";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Choose Account - DRIP</title>
    <style>
        body {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        
        .container {
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            max-width: 400px;
            width: 90%;
        }
        
        h2 {
            color: #8B5CF6;
            text-align: center;
            margin-bottom: 20px;
        }
        
        p {
            color: #999;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .user-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .user-btn {
            background: #222;
            color: white;
            border: 1px solid #333;
            padding: 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            text-align: left;
            transition: all 0.2s;
        }
        
        .user-btn:hover {
            border-color: #8B5CF6;
            background: #2a2a2a;
        }
        
        .user-btn strong {
            color: #8B5CF6;
        }
        
        .back-btn {
            display: block;
            text-align: center;
            color: #999;
            text-decoration: none;
            margin-top: 20px;
        }
        
        .back-btn:hover {
            color: #8B5CF6;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Multiple Accounts Found</h2>
        <p>This email is associated with multiple accounts.<br>Please choose which one to login:</p>
        
        <form method="POST" class="user-list">
            <?php foreach ($users as $user): ?>
                <button type="submit" name="user_id" value="<?php echo $user['id']; ?>" class="user-btn">
                    <strong>@<?php echo htmlspecialchars($user['username']); ?></strong>
                </button>
            <?php endforeach; ?>
        </form>
        
        <a href="login.php" class="back-btn">← Back to Login</a>
    </div>
</body>
</html>
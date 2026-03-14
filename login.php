<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: feed.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login']; // Can be username OR email
    $password = $_POST['password'];
    
    // Check if login is email or username
    if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
        // It's an email - need to handle multiple accounts with same email
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $login);
    } else {
        // It's a username
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $login);
    }
    
    $stmt->execute();
    
    // Instead of get_result(), use bind_result and fetch
    $stmt->bind_result($id, $db_username, $db_password);
    
    // Store results to check num_rows
    $stmt->store_result();
    $num_rows = $stmt->num_rows;
    
    if ($num_rows === 1) {
        // Only one account - fetch it
        $stmt->fetch();
        
        if (md5($password) === $db_password) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $db_username;
            header('Location: feed.php');
            exit;
        } else {
            $error = 'Invalid password';
        }
    } else if ($num_rows > 1) {
        // Multiple accounts with same email - need to fetch all
        $users = array();
        
        // Re-execute to fetch all rows
        $stmt->execute();
        $stmt->bind_result($id, $db_username, $db_password);
        
        // Fetch all users
        while ($stmt->fetch()) {
            if (md5($password) === $db_password) {
                // Password matches for this account
                $users[] = array(
                    'id' => $id,
                    'username' => $db_username
                );
            }
        }
        
        if (count($users) === 1) {
            // Only one account had correct password
            $_SESSION['user_id'] = $users[0]['id'];
            $_SESSION['username'] = $users[0]['username'];
            header('Location: feed.php');
            exit;
        } else if (count($users) > 1) {
            // Multiple accounts with same email AND same password - let user choose
            $_SESSION['temp_users'] = $users;
            $_SESSION['temp_email'] = $login;
            header('Location: choose_account.php');
            exit;
        } else {
            $error = 'Invalid password for any account';
        }
    } else {
        $error = 'No account found with that username/email';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-page {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .auth-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        
        .auth-card {
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
        }
        
        .logo {
            font-size: 48px;
            font-weight: bold;
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .tagline {
            text-align: center;
            color: #999;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid #333;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .auth-btn {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
            width: 100%;
        }
        
        .auth-btn:hover {
            transform: scale(1.02);
        }
        
        .auth-link {
            text-align: center;
            margin-top: 20px;
            color: #999;
        }
        
        .auth-link a {
            color: #8B5CF6;
            text-decoration: none;
        }
        
        .auth-link a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: rgba(255, 0, 0, 0.2);
            border: 1px solid #ff4444;
            color: #ff4444;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }
        
        .info-text {
            color: #666;
            font-size: 12px;
            text-align: center;
            margin-top: 20px;
            border-top: 1px solid #333;
            padding-top: 20px;
        }
        
        .demo-credentials {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-size: 12px;
            color: #999;
        }
        
        .demo-credentials p {
            margin: 5px 0;
        }
        
        .demo-credentials span {
            color: #8B5CF6;
            font-weight: bold;
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <h1 class="logo">DRIP</h1>
            <p class="tagline">Login to start dripping</p>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <input type="text" name="login" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="auth-btn">Log In</button>
            </form>
            
            <p class="auth-link">Don't have an account? <a href="register.php">Sign up</a></p>
            
            <div class="info-text">
                <p>💡 You can use the same email for multiple accounts</p>
                <p>Just use different usernames</p>
            </div>
            
            <div class="demo-credentials">
                <p><span>📱 Demo Accounts:</span></p>
                <p>user1 / password123</p>
                <p>user2 / password123</p>
                <p>(Both can use same email)</p>
            </div>
        </div>
    </div>
</body>
</html>
<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Simple admin check (user ID 1 is admin)
if ($_SESSION['user_id'] != 1) {
    header('Location: ../feed.php');
    exit;
}

$message = '';

// Handle adding new ad
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_ad'])) {
    $name = $_POST['name'];
    $code = $_POST['code'];
    $type = $_POST['type'];
    
    $stmt = $conn->prepare("INSERT INTO ads (name, code, type, status) VALUES (?, ?, ?, 'active')");
    $stmt->bind_param("sss", $name, $code, $type);
    
    if ($stmt->execute()) {
        $message = "Ad added successfully!";
    } else {
        $message = "Error adding ad: " . $conn->error;
    }
    $stmt->close();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM ads WHERE id = $id");
    $message = "Ad deleted!";
}

// Get all ads
$ads_result = $conn->query("SELECT * FROM ads ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>DRIP - Ad Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .add-form {
            background: #111;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #999;
            margin-bottom: 5px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            background: #222;
            border: 1px solid #333;
            border-radius: 5px;
            color: white;
        }
        
        .form-group textarea {
            height: 150px;
            font-family: monospace;
        }
        
        .btn {
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .btn:hover {
            background: #6D28D9;
        }
        
        .ad-card {
            background: #111;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #333;
        }
        
        .ad-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .ad-name {
            font-size: 18px;
            color: #8B5CF6;
            font-weight: bold;
        }
        
        .ad-status {
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 12px;
        }
        
        .status-active {
            background: #4CAF50;
            color: white;
        }
        
        .ad-preview {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            min-height: 50px;
        }
        
        .ad-stats {
            display: flex;
            gap: 20px;
            color: #999;
            margin: 15px 0;
        }
        
        .delete-btn {
            background: #f44336;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .message {
            background: #4CAF50;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>Ad Manager</h1>
            <a href="../feed.php" style="color: #8B5CF6;">← Back to Feed</a>
        </div>
        
        <?php if ($message != ''): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- Add Ad Form -->
        <div class="add-form">
            <h2>Add New Ad</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Ad Name (for your reference)</label>
                    <input type="text" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>Ad Type</label>
                    <select name="type">
                        <option value="pop">PopAds (Pop-under)</option>
                        <option value="banner">Banner Ad</option>
                        <option value="native">Native Ad</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Ad Code (paste from PopAds)</label>
                    <textarea name="code" required placeholder="Paste your PopAds code here..."></textarea>
                </div>
                
                <button type="submit" name="add_ad" class="btn">Save Ad</button>
            </form>
        </div>
        
        <!-- Existing Ads -->
        <h2>Your Ads</h2>
        <?php 
        if ($ads_result->num_rows > 0) {
            while ($ad = $ads_result->fetch_assoc()) {
        ?>
                <div class="ad-card">
                    <div class="ad-header">
                        <span class="ad-name"><?php echo htmlspecialchars($ad['name']); ?></span>
                        <span class="ad-status status-active"><?php echo $ad['status']; ?></span>
                    </div>
                    
                    <div class="ad-stats">
                        <span>📊 Impressions: <?php echo $ad['impressions']; ?></span>
                        <span>🖱️ Clicks: <?php echo $ad['clicks']; ?></span>
                    </div>
                    
                    <div class="ad-preview">
                        <strong>Preview:</strong>
                        <div style="margin-top: 10px;">
                            <?php echo $ad['code']; ?>
                        </div>
                    </div>
                    
                    <a href="?delete=<?php echo $ad['id']; ?>" class="delete-btn" onclick="return confirm('Delete this ad?')">Delete</a>
                </div>
        <?php 
            }
        } else {
            echo '<p style="color: #666; text-align: center; padding: 50px;">No ads yet. Add your first ad above!</p>';
        }
        ?>
    </div>
</body>
</html>
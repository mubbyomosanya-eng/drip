<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $video_url = $_POST['video_url'];
    $copyright_owner = $_POST['copyright_owner'];
    $description = $_POST['description'];
    
    // Send email to admin
    $to = "mubbyomosanya@gmail.com"; // CHANGE THIS
    $subject = "DMCA Complaint - DRIP";
    
    $body = "DMCA Complaint Received\n\n";
    $body .= "Name: $name\n";
    $body .= "Email: $email\n";
    $body .= "Video URL: $video_url\n";
    $body .= "Copyright Owner: $copyright_owner\n";
    $body .= "Description: $description\n";
    
    mail($to, $subject, $body);
    
    $message = "Your DMCA complaint has been submitted. We will review it within 24-48 hours.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - DMCA Complaint</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            overflow: hidden;
            background: #0a0a0a;
            color: white;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .app-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .page-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 15px 20px;
            background: #111;
            border-bottom: 1px solid #333;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-shrink: 0;
        }
        
        .back-btn {
            color: #8B5CF6;
            text-decoration: none;
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .back-btn:hover {
            background: #8B5CF6;
            color: white;
        }
        
        .back-btn svg {
            width: 24px;
            height: 24px;
        }
        
        .page-header h1 {
            font-size: 22px;
            color: white;
        }
        
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 20px;
        }
        
        .scrollable-content::-webkit-scrollbar {
            width: 6px;
        }
        
        .scrollable-content::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        
        .scrollable-content::-webkit-scrollbar-thumb {
            background: #8B5CF6;
            border-radius: 3px;
        }
        
        .dmca-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 30px;
            background: #111;
            border-radius: 20px;
            color: white;
        }
        
        h1 {
            color: #8B5CF6;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #999;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            color: #ccc;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        input, textarea {
            width: 100%;
            padding: 12px;
            background: #222;
            border: 1px solid #333;
            border-radius: 5px;
            color: white;
            font-size: 14px;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        textarea {
            height: 100px;
            resize: vertical;
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #8B5CF6;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .submit-btn:hover {
            background: #6D28D9;
        }
        
        .message {
            background: #4CAF50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .info-box {
            background: #1a1a1a;
            border-left: 4px solid #8B5CF6;
            padding: 15px;
            margin: 30px 0;
            border-radius: 5px;
        }
        
        .info-box p {
            color: #ccc;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="page-header">
            <a href="feed.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1>DMCA Complaint</h1>
        </div>
        
        <div class="scrollable-content">
            <div class="dmca-container">
                <?php if ($message): ?>
                    <div class="message"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <div class="info-box">
                    <p><strong>DMCA Agent:</strong> Admin</p>
                    <p><strong>Email:</strong> admin@yourdomain.com</p>
                    <p><strong>Response Time:</strong> 24-48 hours</p>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Your Full Name *</label>
                        <input type="text" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Email Address *</label>
                        <input type="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Video URL *</label>
                        <input type="url" name="video_url" placeholder="https://yourdomain.com/video.php?id=123" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Copyright Owner Name *</label>
                        <input type="text" name="copyright_owner" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description of Infringement *</label>
                        <textarea name="description" required></textarea>
                    </div>
                    
                    <p style="color: #999; font-size: 12px; margin: 20px 0;">
                        By submitting this form, you confirm that the information provided is accurate and that you are the copyright owner or authorized to act on their behalf.
                    </p>
                    
                    <button type="submit" class="submit-btn">Submit DMCA Complaint</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
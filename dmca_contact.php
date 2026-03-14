<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - DMCA Contact</title>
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
        
        .contact-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 30px;
            background: #111;
            border-radius: 20px;
            color: white;
        }
        
        h1 {
            color: #8B5CF6;
            margin-bottom: 30px;
        }
        
        .agent-card {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            border-left: 4px solid #8B5CF6;
        }
        
        .agent-name {
            font-size: 20px;
            color: #8B5CF6;
            margin-bottom: 15px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 12px;
            border-bottom: 1px solid #333;
            padding-bottom: 8px;
        }
        
        .info-label {
            width: 100px;
            color: #999;
        }
        
        .info-value {
            flex: 1;
            color: white;
        }
        
        .badge {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #666;
            font-size: 12px;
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
            <h1>DMCA Contact</h1>
        </div>
        
        <div class="scrollable-content">
            <div class="contact-container">
                <div class="badge">📢 Designated DMCA Agent</div>
                
                <div class="agent-card">
                    <div class="agent-name">DRIP DMCA Agent</div>
                    
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value">Admin (Copyright Agent)</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value">mubbyomosanya@gmail.com</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value">+2349022829616</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Hours:</span>
                        <span class="info-value">Monday-Friday, 9am-5pm (EST)</span>
                    </div>
                </div>
                
                <div style="background: #1a1a1a; padding: 20px; border-radius: 10px;">
                    <h3 style="color: #8B5CF6; margin-bottom: 15px;">📋 How to Submit a DMCA Notice</h3>
                    <p style="color: #ccc; margin-bottom: 15px; line-height: 1.6;">
                        To submit a copyright complaint, please email our DMCA agent with:
                    </p>
                    <ul style="color: #ccc; margin-left: 20px; line-height: 1.8;">
                        <li>Your contact information</li>
                        <li>URL of the infringing content</li>
                        <li>Proof of copyright ownership</li>
                        <li>Statement of good faith belief</li>
                    </ul>
                    <p style="color: #8B5CF6; margin-top: 15px;">
                        → Or use our <a href="dmca.php" style="color: #8B5CF6;">DMCA Complaint Form</a>
                    </p>
                </div>
                
                <div class="footer">
                    <p>© <?php echo date('Y'); ?> DRIP. All rights reserved.</p>
                    <p>We respond to all DMCA complaints within 24-48 hours.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
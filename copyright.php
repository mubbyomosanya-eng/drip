<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRIP - Copyright Policy</title>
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
        
        /* Fixed Header */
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
        
        /* Scrollable Content */
        .scrollable-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 20px;
        }
        
        /* Custom Scrollbar */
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
        
        /* Content Styles */
        .policy-container {
            max-width: 800px;
            margin: 0 auto;
            background: #111;
            border-radius: 20px;
            padding: 30px;
            color: white;
        }
        
        h1 {
            color: #8B5CF6;
            margin-bottom: 30px;
        }
        
        h2 {
            color: #8B5CF6;
            margin: 25px 0 15px;
            font-size: 20px;
        }
        
        p {
            color: #ccc;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        ul {
            color: #ccc;
            margin-left: 20px;
            line-height: 1.8;
            margin-bottom: 20px;
        }
        
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #333;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Fixed Header -->
        <div class="page-header">
            <a href="feed.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1>Copyright Policy</h1>
        </div>
        
        <!-- Scrollable Content -->
        <div class="scrollable-content">
            <div class="policy-container">
                <p><strong>Last Updated: <?php echo date('F j, Y'); ?></strong></p>
                
                <h2>1. Respecting Intellectual Property</h2>
                <p>DRIP respects the intellectual property rights of others and expects users to do the same. We comply with the Digital Millennium Copyright Act (DMCA) and respond to notices of alleged infringement promptly.</p>
                
                <h2>2. User-Generated Content</h2>
                <p>DRIP allows users to upload and share videos. By uploading content to DRIP, you represent and warrant that you own the copyright to that content or have received permission from the copyright owner. You retain all ownership rights to your content, but you grant DRIP a license to display and distribute your content on our platform.</p>
                
                <h2>3. Reporting Copyright Infringement</h2>
                <p>If you believe that your copyrighted work has been copied in a way that constitutes copyright infringement and is accessible on DRIP, please notify our copyright agent with the following information:</p>
                
                <ul>
                    <li>Your physical or electronic signature</li>
                    <li>Identification of the copyrighted work you claim has been infringed</li>
                    <li>Identification of the material that is claimed to be infringing and information reasonably sufficient to locate the material (such as the video URL)</li>
                    <li>Your contact information (address, telephone number, email)</li>
                    <li>A statement that you have a good faith belief that use of the material in the manner complained of is not authorized by the copyright owner, its agent, or the law</li>
                    <li>A statement that the information in the notification is accurate, and under penalty of perjury, that you are authorized to act on behalf of the copyright owner</li>
                </ul>
                
                <h2>4. Counter-Notification</h2>
                <p>If you believe that your content was removed in error, you may submit a counter-notification to our copyright agent with the following information:</p>
                
                <ul>
                    <li>Your physical or electronic signature</li>
                    <li>Identification of the material that has been removed and the location where it appeared before removal</li>
                    <li>A statement under penalty of perjury that you have a good faith belief that the material was removed as a result of mistake or misidentification</li>
                    <li>Your name, address, telephone number, and email</li>
                    <li>A statement that you consent to the jurisdiction of the federal court in your district</li>
                </ul>
                
                <h2>5. Repeat Infringers</h2>
                <p>DRIP will terminate the accounts of users who are repeat infringers of copyright.</p>
                
                <div class="footer">
                    <p>DRIP Social Media App • <?php echo date('Y'); ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
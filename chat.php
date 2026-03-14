<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$selected_user_id = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// If a user is selected, check if they are connected
if ($selected_user_id > 0 && $selected_user_id != $user_id) {
    if (!areConnected($user_id, $selected_user_id)) {
        header('Location: chat.php');
        exit;
    }
    $selected_user = getUserById($selected_user_id);
    
    // Mark messages as read
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $selected_user_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && isset($_POST['receiver_id'])) {
    $receiver_id = (int)$_POST['receiver_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message) && areConnected($user_id, $receiver_id)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $receiver_id, $message);
        $stmt->execute();
        $stmt->close();
        
        // Redirect to avoid form resubmission
        header('Location: chat.php?user=' . $receiver_id);
        exit;
    }
}

// Get all connected users for search
function getAllConnectedUsers($user_id) {
    global $conn;
    
    $users = array();
    
    $stmt = $conn->prepare("
        SELECT DISTINCT u.id, u.username, u.avatar
        FROM connections c1
        JOIN connections c2 ON c1.user_id = c2.connected_user_id AND c1.connected_user_id = c2.user_id
        JOIN users u ON u.id = c1.connected_user_id
        WHERE c1.user_id = ? AND c1.status = 'connected' AND c2.status = 'connected'
        ORDER BY u.username ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username, $avatar);
    
    while ($stmt->fetch()) {
        $users[] = array(
            'id' => $id,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    $stmt->close();
    
    return $users;
}

// Get chat contacts (users you've messaged)
$contacts = getChatContacts($user_id);

// Get all connected users for search
$all_connected = getAllConnectedUsers($user_id);

// Filter connected users by search query
$search_results = array();
if (!empty($search_query)) {
    foreach ($all_connected as $user) {
        if (stripos($user['username'], $search_query) !== false) {
            // Check if already in contacts
            $in_contacts = false;
            foreach ($contacts as $contact) {
                if ($contact['id'] == $user['id']) {
                    $in_contacts = true;
                    break;
                }
            }
            if (!$in_contacts) {
                $search_results[] = $user;
            }
        }
    }
}

// Get messages if a user is selected
$messages = array();
if ($selected_user_id > 0 && isset($selected_user)) {
    $stmt = $conn->prepare("
        SELECT m.*, u.username, u.avatar 
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("iiii", $user_id, $selected_user_id, $selected_user_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $sender_id, $receiver_id, $message, $is_read, $created_at, $username, $avatar);
    
    while ($stmt->fetch()) {
        $messages[] = array(
            'id' => $id,
            'sender_id' => $sender_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
            'is_read' => $is_read,
            'created_at' => $created_at,
            'username' => $username,
            'avatar' => $avatar
        );
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>DRIP - Chat</title>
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
        
        .chat-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .chat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            background: #111;
            border-bottom: 1px solid #333;
            position: sticky;
            top: 0;
            z-index: 100;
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
        
        .chat-title {
            font-size: 20px;
            color: white;
        }
        
        /* Desktop: side by side */
        @media (min-width: 768px) {
            .chat-main {
                display: flex;
                flex: 1;
                overflow: hidden;
            }
            
            .contacts-sidebar {
                width: 350px;
                border-right: 1px solid #333;
                background: #111;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            
            .chat-area {
                flex: 1;
                display: flex;
                flex-direction: column;
                background: #0a0a0a;
            }
        }
        
        /* Mobile: stacked */
        @media (max-width: 767px) {
            .chat-main {
                display: flex;
                flex-direction: column;
                flex: 1;
                overflow: hidden;
            }
            
            .contacts-sidebar {
                width: 100%;
                height: 40%;
                border-bottom: 1px solid #333;
                background: #111;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            
            .chat-area {
                flex: 1;
                display: flex;
                flex-direction: column;
                background: #0a0a0a;
            }
        }
        
        /* Search bar */
        .search-container {
            padding: 15px;
            border-bottom: 1px solid #333;
        }
        
        .search-form {
            position: relative;
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            stroke: #666;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 45px;
            background: #222;
            border: 1px solid #333;
            border-radius: 25px;
            color: white;
            font-size: 14px;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .clear-search {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            text-decoration: none;
            font-size: 18px;
        }
        
        .clear-search:hover {
            color: #8B5CF6;
        }
        
        /* Tabs */
        .chat-tabs {
            display: flex;
            border-bottom: 1px solid #333;
        }
        
        .tab {
            flex: 1;
            text-align: center;
            padding: 12px;
            color: #999;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .tab.active {
            color: #8B5CF6;
            border-bottom: 2px solid #8B5CF6;
        }
        
        /* Contacts list */
        .contacts-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 5px;
            cursor: pointer;
            transition: background 0.2s;
            position: relative;
        }
        
        .contact-item:hover {
            background: #1a1a1a;
        }
        
        .contact-item.active {
            background: rgba(139, 92, 246, 0.2);
            border-left: 3px solid #8B5CF6;
        }
        
        .contact-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            border: 2px solid #8B5CF6;
            object-fit: cover;
        }
        
        .contact-info {
            flex: 1;
        }
        
        .contact-name {
            font-weight: bold;
            color: white;
            margin-bottom: 3px;
        }
        
        .contact-last {
            font-size: 12px;
            color: #999;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px;
        }
        
        .contact-time {
            font-size: 10px;
            color: #666;
            margin-top: 2px;
        }
        
        .unread-badge {
            background: #8B5CF6;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        /* Search results */
        .search-results {
            padding: 10px;
            border-top: 1px solid #333;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .search-results-title {
            color: #8B5CF6;
            font-size: 12px;
            padding: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .search-result-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .search-result-item:hover {
            background: #1a1a1a;
        }
        
        .search-result-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
            border: 2px solid #8B5CF6;
            object-fit: cover;
        }
        
        .search-result-info {
            flex: 1;
        }
        
        .search-result-name {
            color: white;
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .search-result-status {
            color: #4CAF50;
            font-size: 11px;
        }
        
        .start-chat-btn {
            background: #8B5CF6;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .start-chat-btn:hover {
            background: #6D28D9;
        }
        
        /* Empty states */
        .empty-contacts {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        
        .empty-contacts p {
            margin-bottom: 10px;
        }
        
        .empty-contacts .hint {
            font-size: 12px;
            color: #444;
        }
        
        /* Chat area */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        
        .message {
            display: flex;
            margin-bottom: 15px;
            max-width: 70%;
        }
        
        .message.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        
        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            margin: 0 10px;
            border: 2px solid #8B5CF6;
            object-fit: cover;
        }
        
        .message-content {
            background: #1a1a1a;
            padding: 12px 15px;
            border-radius: 18px;
            position: relative;
        }
        
        .message.sent .message-content {
            background: #8B5CF6;
            color: white;
        }
        
        .message-text {
            font-size: 14px;
            margin-bottom: 5px;
            word-wrap: break-word;
        }
        
        .message-time {
            font-size: 10px;
            color: #999;
            text-align: right;
        }
        
        .message.sent .message-time {
            color: rgba(255,255,255,0.7);
        }
        
        .chat-input-area {
            padding: 20px;
            background: #111;
            border-top: 1px solid #333;
        }
        
        .chat-form {
            display: flex;
            gap: 10px;
        }
        
        .chat-input {
            flex: 1;
            padding: 15px;
            background: #222;
            border: 1px solid #333;
            border-radius: 25px;
            color: white;
            font-size: 15px;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #8B5CF6;
        }
        
        .chat-send {
            background: #8B5CF6;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 0 25px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .chat-send:hover {
            background: #6D28D9;
        }
        
        .no-chat-selected {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #666;
            font-style: italic;
            flex-direction: column;
            gap: 20px;
        }
        
        .no-chat-selected svg {
            width: 80px;
            height: 80px;
            stroke: #333;
        }
        
        /* Scrollbar */
        .contacts-list::-webkit-scrollbar,
        .search-results::-webkit-scrollbar,
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }
        
        .contacts-list::-webkit-scrollbar-track,
        .search-results::-webkit-scrollbar-track,
        .chat-messages::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        
        .contacts-list::-webkit-scrollbar-thumb,
        .search-results::-webkit-scrollbar-thumb,
        .chat-messages::-webkit-scrollbar-thumb {
            background: #8B5CF6;
            border-radius: 3px;
        }
    </style>
    <!-- OneSignal SDK -->
<!-- OneSignal SDK for Push Notifications -->
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(function(OneSignal) {
        OneSignal.init({
            appId: "YOUR_ONESIGNAL_APP_ID", // Replace with your actual ID
            notifyButton: {
                enable: true,
                position: 'bottom-right',
                theme: 'default',
                size: 'medium',
                showCredit: false,
                text: {
                    'tip.state.unsubscribed': 'Get notifications from DRIP',
                    'tip.state.subscribed': 'You\'re subscribed to notifications',
                    'tip.state.blocked': 'You\'ve blocked notifications',
                    'message.prenotify': 'Click to subscribe to notifications',
                    'message.action.subscribed': 'Thanks for subscribing!',
                    'message.action.resubscribed': 'You\'re subscribed again',
                    'message.action.unsubscribed': 'You won\'t receive notifications again',
                    'dialog.main.title': 'Manage Notifications',
                    'dialog.main.button.subscribe': 'SUBSCRIBE',
                    'dialog.main.button.unsubscribe': 'UNSUBSCRIBE',
                    'dialog.blocked.title': 'Unblock Notifications',
                    'dialog.blocked.message': 'Follow these instructions to allow notifications:'
                }
            },
        });
        
        // Get user ID and register device
        OneSignal.User.pushSubscription.getUserIdAsync().then(function(userId) {
            if (userId) {
                // Send to your server
                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'api/register_device.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.send('device_id=' + userId);
            }
        });
    });
</script>
</head>
<body>
    <div class="chat-container">
        <!-- Header -->
        <div class="chat-header">
            <a href="profile.php" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </a>
            <span class="chat-title">Messages</span>
        </div>
        
        <!-- Main Chat Area -->
        <div class="chat-main">
            <!-- Contacts Sidebar -->
            <div class="contacts-sidebar">
                <!-- Search Bar -->
                <div class="search-container">
                    <form method="GET" action="chat.php" class="search-form">
                        <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="search" class="search-input" placeholder="Search connected users..." value="<?php echo htmlspecialchars($search_query); ?>" autocomplete="off">
                        <?php if (!empty($search_query)): ?>
                            <a href="chat.php" class="clear-search">✕</a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- Tabs -->
                <div class="chat-tabs">
                    <a href="?tab=chats" class="tab <?php echo empty($search_query) ? 'active' : ''; ?>">Recent Chats</a>
                    <a href="?tab=all" class="tab <?php echo !empty($search_query) ? 'active' : ''; ?>">All Connections</a>
                </div>
                
                <!-- Search Results (if searching) -->
                <?php if (!empty($search_query) && count($search_results) > 0): ?>
                    <div class="search-results">
                        <div class="search-results-title">Start new chat</div>
                        <?php foreach ($search_results as $user): ?>
                            <div class="search-result-item" onclick="window.location.href='chat.php?user=<?php echo $user['id']; ?>'">
                                <img src="assets/uploads/avatars/<?php echo $user['avatar']; ?>" class="search-result-avatar">
                                <div class="search-result-info">
                                    <div class="search-result-name"><?php echo htmlspecialchars($user['username']); ?></div>
                                    <div class="search-result-status">Connected</div>
                                </div>
                                <button class="start-chat-btn" onclick="event.stopPropagation(); window.location.href='chat.php?user=<?php echo $user['id']; ?>'">Chat</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif (!empty($search_query) && count($search_results) == 0): ?>
                    <div class="empty-contacts">
                        <p>No users found matching "<?php echo htmlspecialchars($search_query); ?>"</p>
                        <p class="hint">Make sure you're connected with them first</p>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Chats List -->
                <div class="contacts-list">
                    <?php if (count($contacts) > 0): ?>
                        <?php foreach ($contacts as $contact): ?>
                            <div class="contact-item <?php echo ($selected_user_id == $contact['id']) ? 'active' : ''; ?>" 
                                 onclick="window.location.href='chat.php?user=<?php echo $contact['id']; ?>'">
                                <img src="assets/uploads/avatars/<?php echo $contact['avatar']; ?>" class="contact-avatar">
                                <div class="contact-info">
                                    <div class="contact-name"><?php echo htmlspecialchars($contact['username']); ?></div>
                                    <div class="contact-last">
                                        <?php 
                                        if (!empty($contact['last_message'])) {
                                            echo htmlspecialchars(substr($contact['last_message'], 0, 30));
                                            if (strlen($contact['last_message']) > 30) echo '...';
                                        } else {
                                            echo 'No messages yet';
                                        }
                                        ?>
                                    </div>
                                    <?php if (!empty($contact['last_time'])): ?>
                                        <div class="contact-time"><?php echo timeAgo($contact['last_time']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($contact['unread'] > 0): ?>
                                    <div class="unread-badge"><?php echo $contact['unread']; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-contacts">
                            <p>No conversations yet</p>
                            <p class="hint">Use the search bar to find connected users and start chatting</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Chat Area -->
            <div class="chat-area">
                <?php if ($selected_user_id > 0 && isset($selected_user)): ?>
                    <!-- Messages -->
                    <div class="chat-messages" id="chatMessages">
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo ($msg['sender_id'] == $user_id) ? 'sent' : 'received'; ?>">
                                <?php if ($msg['sender_id'] != $user_id): ?>
                                    <img src="assets/uploads/avatars/<?php echo $msg['avatar']; ?>" class="message-avatar">
                                <?php endif; ?>
                                <div class="message-content">
                                    <div class="message-text"><?php echo htmlspecialchars($msg['message']); ?></div>
                                    <div class="message-time"><?php echo timeAgo($msg['created_at']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Message Input -->
                    <div class="chat-input-area">
                        <form method="POST" class="chat-form" onsubmit="scrollToBottom()">
                            <input type="hidden" name="receiver_id" value="<?php echo $selected_user_id; ?>">
                            <input type="text" name="message" class="chat-input" placeholder="Message @<?php echo htmlspecialchars($selected_user['username']); ?>..." required autocomplete="off">
                            <button type="submit" class="chat-send">Send</button>
                        </form>
                    </div>
                    
                    <script>
                    function scrollToBottom() {
                        setTimeout(function() {
                            var messages = document.getElementById('chatMessages');
                            messages.scrollTop = messages.scrollHeight;
                        }, 100);
                    }
                    
                    // Auto-scroll to bottom on load
                    window.onload = scrollToBottom;
                    </script>
                    
                <?php else: ?>
                    <div class="no-chat-selected">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <p>Select a conversation or search for someone to chat with</p>
                        <?php if (!empty($search_query) && count($search_results) > 0): ?>
                            <p style="font-size: 12px; color: #8B5CF6; margin-top: 10px;">
                                Found <?php echo count($search_results); ?> user(s) - click Chat to start messaging
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
    // Auto-submit search when typing (optional)
    var searchTimeout;
    document.querySelector('.search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        var query = this.value.trim();
        if (query.length > 0) {
            searchTimeout = setTimeout(function() {
                window.location.href = 'chat.php?search=' + encodeURIComponent(query);
            }, 500);
        }
    });
    </script>
</body>
</html>
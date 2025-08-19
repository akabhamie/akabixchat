<?php
// =============================================
// FILE: dashboard.php
// PURPOSE: AkabixChat dashboard with enhanced features
// FEATURES:
//   - Three-panel layout (contacts, chat, info)
//   - Real-time messaging with typing indicators
//   - Message reactions, replies, and forwarding
//   - Advanced media sharing (files, location, contacts)
//   - Voice and video messaging
//   - Professional emoji picker
//   - Message status tracking (sent, delivered, read)
//   - Enhanced UI with animations
// =============================================

// 1. SECURE SESSION AND CONFIG
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. GET USER DATA WITH SECURE QUERY
$stmt = $conn->prepare("SELECT user_id, phone_number, username, profile_pic, status, last_seen FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 3. GET RECENT CHATS (Last 20 conversations)
$chats = getRecentChats($conn, $user_id, 20);

// 4. GET ACTIVE STORIES (From friends in last 24 hours)
$stories = getActiveStories($conn, $user_id, 10);

// 5. GET UNREAD NOTIFICATIONS COUNT
$unread_notifications = getUnreadNotificationCount($conn, $user_id);

// 6. GET SUGGESTED FRIENDS (Not yet connected)
$suggested_friends = getSuggestedFriends($conn, $user_id, 5);

// 7. UPDATE USER STATUS TO ONLINE
updateUserStatus($conn, $user_id, 'online');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AkabixChat Dashboard | <?php echo htmlspecialchars($user['username']); ?></title>
    
    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- EMOJI PICKER CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1.5.0/dist/style.css">
    
    <style>
        :root {
            --primary-color: #25D366;
            --primary-dark: #128C7E;
            --primary-light: #DCF8C6;
            --secondary-color: #34B7F1;
            --background-dark: #111B21;
            --background-light: #F0F2F5;
            --text-primary: #3B4A54;
            --text-secondary: #667781;
            --border-color: #E9EDEF;
            --white: #FFFFFF;
            --story-ring: linear-gradient(45deg, #f09433, #e6683c, #dc2743, #cc2366, #bc1888);
            --message-highlight: rgba(0,0,0,0.05);
            --message-reply: #f5f5f5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--background-light);
            color: var(--text-primary);
            height: 100vh;
            overflow: hidden;
        }

        /* MAIN APP CONTAINER */
        .app-container {
            display: flex;
            height: 100vh;
            position: relative;
        }

        /* SIDEBAR - CONTACTS LIST */
        .sidebar {
            width: 30%;
            min-width: 300px;
            max-width: 400px;
            border-right: 1px solid var(--border-color);
            background-color: var(--white);
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.3s ease;
            z-index: 10;
        }

        /* HEADER */
        .header {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
            justify-content: space-between;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
        }

        .profile-pic.small {
            width: 30px;
            height: 30px;
        }

        .header-icons {
            display: flex;
            gap: 20px;
            color: var(--text-secondary);
        }

        .header-icons i {
            cursor: pointer;
            font-size: 18px;
            position: relative;
        }

        .header-icons i[data-tooltip]:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: -28px;
            left: 50%;
            transform: translateX(-50%);
            background: #222;
            color: #fff;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 100;
        }

        /* SEARCH BAR */
        .search-container {
            padding: 8px 15px;
            background-color: var(--white);
        }

        .search-bar {
            display: flex;
            align-items: center;
            background-color: var(--background-light);
            border-radius: 8px;
            padding: 5px 15px;
        }

        .search-bar input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 8px;
            outline: none;
            font-size: 14px;
        }

        /* CHATS LIST */
        .chats-list {
            flex: 1;
            overflow-y: auto;
            background-color: var(--white);
        }

        .chat-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            gap: 15px;
            cursor: pointer;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }

        .chat-item:hover {
            background-color: var(--background-light);
        }

        .chat-item.active {
            background-color: var(--primary-light);
        }

        .chat-info {
            flex: 1;
            overflow: hidden;
        }

        .chat-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .chat-name {
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-time {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .chat-preview {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .unread-count {
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            margin-left: auto;
        }

        /* MAIN CHAT AREA */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background-color: #e5ddd5;
            background-image: url('assets/chat-bg-pattern.png');
            position: relative;
        }

        .chat-header {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
            gap: 15px;
        }

        .chat-header-info {
            flex: 1;
        }

        .chat-title {
            font-weight: 600;
        }

        .chat-status {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .online {
            color: var(--primary-color);
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            scroll-behavior: smooth;
        }

        .message {
            max-width: 70%;
            padding: 8px 12px;
            border-radius: 8px;
            position: relative;
            word-wrap: break-word;
            transition: transform 0.2s, background-color 0.2s;
        }

        .received {
            align-self: flex-start;
            background-color: var(--white);
            border-top-left-radius: 0;
        }

        .sent {
            align-self: flex-end;
            background-color: var(--primary-light);
            border-top-right-radius: 0;
        }

        .message:hover {
            background-color: var(--message-highlight);
        }

        .message-time {
            font-size: 10px;
            color: var(--text-secondary);
            text-align: right;
            margin-top: 3px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
        }

        .message-status {
            margin-left: 5px;
        }

        .message-text {
            white-space: pre-wrap;
            word-break: break-word;
        }

        .message-image, .message-video {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            cursor: pointer;
        }

        .message-video {
            background-color: #000;
        }

        .message-document {
            display: flex;
            align-items: center;
            padding: 8px;
            background-color: var(--white);
            border-radius: 8px;
            border: 1px solid var(--border-color);
            max-width: 250px;
        }

        .document-icon {
            font-size: 24px;
            margin-right: 10px;
            color: var(--primary-dark);
        }

        .document-info {
            flex: 1;
            overflow: hidden;
        }

        .document-name {
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .document-size {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 15px;
            background-color: var(--white);
            border-radius: 15px;
            align-self: flex-start;
            margin-bottom: 10px;
            animation: fadeIn 0.3s ease;
        }

        .typing-dots {
            display: flex;
            gap: 3px;
        }

        .typing-dot {
            width: 6px;
            height: 6px;
            background-color: var(--text-secondary);
            border-radius: 50%;
            animation: typingAnimation 1.4s infinite ease-in-out;
        }

        .typing-dot:nth-child(1) {
            animation-delay: 0s;
        }

        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typingAnimation {
            0%, 60%, 100% { transform: translateY(0); }
            30% { transform: translateY(-5px); }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* MESSAGE INPUT */
        .message-input-container {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--white);
            gap: 10px;
            position: relative;
        }

        .attachment-btn, .emoji-btn, .send-btn {
            font-size: 20px;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.2s;
        }

        .attachment-btn:hover, .emoji-btn:hover {
            color: var(--primary-dark);
        }

        .message-input {
            flex: 1;
            border: none;
            border-radius: 20px;
            padding: 10px 15px;
            background-color: var(--background-light);
            outline: none;
            resize: none;
            max-height: 100px;
            font-size: 14px;
            transition: all 0.2s;
        }

        .message-input:focus {
            background-color: var(--white);
            box-shadow: 0 0 0 1px var(--primary-color);
        }

        .send-btn {
            color: var(--primary-color);
            transition: transform 0.2s;
        }

        .send-btn:hover {
            transform: scale(1.1);
        }

        .recording-indicator {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ff3b30;
            font-size: 14px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .recording-time {
            font-weight: 500;
        }

        /* ATTACHMENT MENU */
        .attachment-menu {
            position: absolute;
            bottom: 60px;
            left: 20px;
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            padding: 10px;
            display: none;
            z-index: 100;
            animation: fadeIn 0.2s ease;
        }

        .attachment-menu.active {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }

        .attachment-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .attachment-option:hover {
            background-color: var(--background-light);
        }

        .attachment-icon {
            font-size: 24px;
            margin-bottom: 5px;
            color: var(--primary-dark);
        }

        .attachment-label {
            font-size: 12px;
            color: var(--text-primary);
        }

        /* EMOJI PICKER */
        .emoji-picker-container {
            position: absolute;
            bottom: 60px;
            right: 20px;
            width: 350px;
            height: 400px;
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            overflow: hidden;
            display: none;
            z-index: 100;
        }

        .emoji-picker-container.active {
            display: block;
            animation: fadeIn 0.2s ease;
        }

        /* MESSAGE CONTEXT MENU */
        .message-context-menu {
            position: absolute;
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            padding: 5px 0;
            min-width: 150px;
            z-index: 200;
            display: none;
        }

        .context-menu-item {
            padding: 8px 15px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .context-menu-item:hover {
            background-color: var(--background-light);
        }

        .context-menu-icon {
            width: 20px;
            text-align: center;
        }

        /* MESSAGE REPLY */
        .message-reply {
            background-color: var(--message-reply);
            border-left: 3px solid var(--primary-color);
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .reply-sender {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .reply-content {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* MESSAGE REACTIONS */
        .message-reactions {
            position: absolute;
            top: -10px;
            right: -5px;
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            padding: 2px 5px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .reaction-emoji {
            cursor: pointer;
        }

        /* STORIES SECTION */
        .stories-container {
            padding: 15px 0;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
        }

        .stories-title {
            padding: 0 15px 10px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .stories-list {
            display: flex;
            gap: 15px;
            padding: 0 15px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .stories-list::-webkit-scrollbar {
            display: none;
        }

        .story-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }

        .story-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            padding: 2px;
            background: var(--story-ring);
        }

        .story-username {
            font-size: 12px;
            max-width: 60px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* RIGHT SIDEBAR - CONTACT/GROUP INFO */
        .info-sidebar {
            width: 30%;
            min-width: 300px;
            max-width: 400px;
            border-left: 1px solid var(--border-color);
            background-color: var(--white);
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 10;
        }

        .info-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background-color: var(--background-light);
        }

        .info-title {
            font-size: 16px;
            font-weight: 600;
        }

        .close-info {
            font-size: 20px;
            cursor: pointer;
        }

        .info-content {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .contact-name {
            font-size: 18px;
            font-weight: 600;
        }

        .contact-status {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .section-title {
            font-size: 14px;
            color: var(--text-secondary);
            margin: 20px 0 10px;
            text-transform: uppercase;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
            margin-bottom: 20px;
        }

        .media-item {
            aspect-ratio: 1;
            background-color: var(--background-light);
            border-radius: 5px;
            overflow: hidden;
            cursor: pointer;
        }

        .media-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* MOBILE RESPONSIVENESS */
        @media (max-width: 900px) {
            .sidebar {
                position: absolute;
                top: 0;
                left: 0;
                bottom: 0;
                width: 100%;
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .info-sidebar {
                position: absolute;
                top: 0;
                right: 0;
                bottom: 0;
                width: 100%;
                transform: translateX(100%);
            }

            .info-sidebar.active {
                transform: translateX(0);
            }

            .menu-btn {
                display: block;
            }
            
            .emoji-picker-container {
                width: 100%;
                right: 0;
            }
        }

        /* UTILITY CLASSES */
        .hidden {
            display: none !important;
        }

        .active {
            display: flex !important;
        }

        .online-indicator {
            width: 10px;
            height: 10px;
            background-color: var(--primary-color);
            border-radius: 50%;
            border: 2px solid var(--white);
            position: absolute;
            bottom: 0;
            right: 0;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* MODAL STYLES */
        #newChatModal {
            width: 350px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            left: 50%;
            top: 15%;
            transform: translateX(-50%);
            min-height: 300px;
            max-height: 70vh;
            overflow-y: auto;
        }
        #newChatModal h3 {
            margin-bottom: 15px;
            font-size: 20px;
            color: var(--primary-dark);
        }
        #closeModalBtn {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 18px;
            color: var(--text-secondary);
            cursor: pointer;
        }
        #newChatContacts {
            margin-top: 20px;
        }
        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }
        .contact-item:hover {
            background: var(--background-light);
        }
        .contact-item img {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        /* FILE UPLOAD */
        #fileUpload {
            display: none;
        }
        
        /* AUDIO RECORDER */
        .audio-recorder {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            background-color: var(--white);
            border-radius: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: absolute;
            bottom: 70px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 100;
            animation: fadeIn 0.2s ease;
        }
        
        .audio-recorder-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .audio-recorder-timer {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .audio-recorder-cancel, .audio-recorder-send {
            cursor: pointer;
            font-size: 18px;
        }
        
        .audio-recorder-cancel {
            color: #ff3b30;
        }
        
        .audio-recorder-send {
            color: var(--primary-color);
        }
        
        /* VIDEO RECORDER */
        .video-recorder {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #000;
            z-index: 1000;
            display: none;
            flex-direction: column;
        }
        
        .video-recorder.active {
            display: flex;
        }
        
        .video-preview {
            flex: 1;
            background-color: #000;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .video-preview video {
            max-width: 100%;
            max-height: 100%;
        }
        
        .video-recorder-controls {
            display: flex;
            justify-content: center;
            padding: 20px;
            gap: 30px;
        }
        
        .video-recorder-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: #ff3b30;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }
        
        .video-recorder-btn i {
            color: white;
            font-size: 24px;
        }
        
        .video-recorder-close {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        
        /* MESSAGE DATE SEPARATOR */
        .date-separator {
            display: flex;
            align-items: center;
            margin: 15px 0;
            color: var(--text-secondary);
            font-size: 12px;
        }
        
        .date-separator::before,
        .date-separator::after {
            content: "";
            flex: 1;
            height: 1px;
            background-color: var(--border-color);
            margin: 0 10px;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- LEFT SIDEBAR - CONTACTS LIST -->
        <div class="sidebar" id="contactsSidebar">
            <!-- Sidebar Header -->
            <div class="header">
                <div class="user-profile">
                    <div class="profile-pic-container">
                        <img src="assets/uploads/profiles/<?php echo htmlspecialchars(!empty($user['profile_pic']) ? $user['profile_pic'] : 'default.png'); ?>" 
                             class="profile-pic" 
                             alt="Profile" 
                             id="userProfilePic">
                        <div class="<?php echo $user['status'] === 'online' ? 'online-indicator' : 'hidden'; ?>"></div>
                    </div>
                    <span><?php echo htmlspecialchars($user['username']); ?></span>
                </div>
                <div class="header-icons">
                    <i class="fas fa-circle-notch" id="statusMenuBtn" data-tooltip="Set Status"></i>
                    <i class="fas fa-comment-dots" id="newChatBtn" data-tooltip="New Chat"></i>
                    <i class="fas fa-ellipsis-v" id="moreMenuBtn" data-tooltip="More"></i>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="search-container">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search or start new chat" id="searchInput">
                </div>
            </div>

            <!-- Stories Section -->
            <div class="stories-container">
                <div class="stories-title">Stories</div>
                <div class="stories-list">
                    <?php if (!empty($stories)): ?>
                        <?php foreach ($stories as $story): ?>
                            <div class="story-item" data-story-id="<?php echo $story['story_id']; ?>">
                                <img src="assets/uploads/profiles/<?php echo htmlspecialchars($story['profile_pic']); ?>" 
                                     class="story-avatar" 
                                     alt="<?php echo htmlspecialchars($story['username']); ?>">
                                <div class="story-username"><?php echo htmlspecialchars($story['username']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding: 10px 15px; color: var(--text-secondary);">
                            No stories available
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chats List -->
            <div class="chats-list" id="chatsList">
                <?php if (!empty($chats)): ?>
                    <?php foreach ($chats as $chat): ?>
                        <div class="chat-item"
                             data-chat-id="<?php echo htmlspecialchars($chat['chat_id']); ?>"
                             data-user-id="<?php echo htmlspecialchars($chat['user_id']); ?>">
                            <div class="profile-pic-container">
                                <img src="assets/uploads/profiles/<?php echo htmlspecialchars($chat['profile_pic']); ?>" class="profile-pic" alt="<?php echo htmlspecialchars($chat['username']); ?>">
                                <div class="<?php echo $chat['status'] === 'online' ? 'online-indicator' : 'hidden'; ?>"></div>
                            </div>
                            <div class="chat-info">
                                <div class="chat-header">
                                    <div class="chat-name"><?php echo htmlspecialchars($chat['username']); ?></div>
                                    <div class="chat-time"><?php echo formatTime($chat['last_message_time']); ?></div>
                                </div>
                                <div class="chat-preview">
                                    <?php if ($chat['last_sender_id'] == $user_id): ?>
                                        <i class="fas fa-check-double <?php echo $chat['is_read'] ? 'read' : ''; ?>"></i>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars(truncateMessage($chat['last_message'], 30)); ?>
                                </div>
                            </div>
                            <?php if ($chat['unread_count'] > 0): ?>
                                <div class="unread-count"><?php echo $chat['unread_count']; ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 20px; text-align: center; color: var(--text-secondary);">
                        No chats yet. Start a new conversation!
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MAIN CHAT AREA -->
        <div class="chat-area" id="chatArea">
            <!-- Default View When No Chat Selected -->
            <div class="default-view" id="defaultChatView" style="display: flex; flex-direction: column; justify-content: center; align-items: center; height: 100%; text-align: center; padding: 20px;">
                <div style="width: 200px; height: 200px; margin-bottom: 20px;">
                    <img src="assets/images/akabix-logo.png" alt="AkabixChat" style="width: 100%; height: 100%; object-fit: contain; opacity: 0.6;">
                </div>
                <h2 style="color: var(--text-secondary); margin-bottom: 15px;">AkabixChat Web</h2>
                <p style="color: var(--text-secondary); max-width: 400px; margin-bottom: 25px;">
                    Send and receive messages securely with AkabixChat.
                    Stay connected across all your devices, anytime.
                </p>
                <p style="color: var(--text-secondary); font-size: 14px;">
                    Select a chat to start messaging
                </p>
            </div>

            <!-- Active Chat View (Hidden by Default) -->
            <div class="active-chat-view hidden" id="activeChatView">
                <!-- Chat Header -->
                <div class="chat-header">
                    <i class="fas fa-arrow-left menu-btn" id="backToContacts"></i>
                    <div class="profile-pic-container">
                        <img src="" class="profile-pic" id="activeChatProfilePic">
                        <div class="online-indicator hidden" id="activeChatOnlineIndicator"></div>
                    </div>
                    <div class="chat-header-info">
                        <div class="chat-title" id="activeChatTitle"></div>
                        <div class="chat-status" id="activeChatStatus"></div>
                    </div>
                    <div class="header-icons">
                        <i class="fas fa-search"></i>
                        <i class="fas fa-info-circle" id="showContactInfo"></i>
                    </div>
                </div>

                <!-- Messages Container -->
                <div class="chat-messages" id="chatMessages">
                    <!-- Messages will be loaded here via AJAX -->
                </div>

                <!-- Typing Indicator -->
                <div class="typing-indicator hidden" id="typingIndicator">
                    <div class="typing-dots">
                        <div class="typing-dot"></div>
                        <div class="typing-dot"></div>
                        <div class="typing-dot"></div>
                    </div>
                    <span>typing...</span>
                </div>

                <!-- Message Input -->
                <div class="message-input-container">
                    <i class="fas fa-paperclip attachment-btn" id="attachmentBtn"></i>
                    <div class="attachment-menu" id="attachmentMenu">
                        <div class="attachment-option" data-type="image">
                            <i class="fas fa-image attachment-icon"></i>
                            <span class="attachment-label">Photo</span>
                        </div>
                        <div class="attachment-option" data-type="video">
                            <i class="fas fa-video attachment-icon"></i>
                            <span class="attachment-label">Video</span>
                        </div>
                        <div class="attachment-option" data-type="document">
                            <i class="fas fa-file attachment-icon"></i>
                            <span class="attachment-label">Document</span>
                        </div>
                        <div class="attachment-option" data-type="audio">
                            <i class="fas fa-microphone attachment-icon"></i>
                            <span class="attachment-label">Audio</span>
                        </div>
                        <div class="attachment-option" data-type="location">
                            <i class="fas fa-map-marker-alt attachment-icon"></i>
                            <span class="attachment-label">Location</span>
                        </div>
                        <div class="attachment-option" data-type="contact">
                            <i class="fas fa-user attachment-icon"></i>
                            <span class="attachment-label">Contact</span>
                        </div>
                        <div class="attachment-option" data-type="camera">
                            <i class="fas fa-camera attachment-icon"></i>
                            <span class="attachment-label">Camera</span>
                        </div>
                        <div class="attachment-option" data-type="poll">
                            <i class="fas fa-poll attachment-icon"></i>
                            <span class="attachment-label">Poll</span>
                        </div>
                    </div>
                    
                    <textarea class="message-input" placeholder="Type a message" id="messageInput" rows="1"></textarea>
                    
                    <i class="fas fa-smile emoji-btn" id="emojiBtn"></i>
                    <div class="emoji-picker-container" id="emojiPickerContainer">
                        <emoji-picker></emoji-picker>
                    </div>
                    
                    <i class="fas fa-microphone" id="micBtn"></i>
                    <i class="fas fa-paper-plane send-btn hidden" id="sendBtn"></i>
                </div>
                
                <!-- Audio Recorder -->
                <div class="audio-recorder hidden" id="audioRecorder">
                    <div class="recording-indicator">
                        <i class="fas fa-circle"></i>
                        <span class="recording-time">00:00</span>
                    </div>
                    <div class="audio-recorder-controls">
                        <i class="fas fa-times audio-recorder-cancel" id="cancelRecording"></i>
                        <i class="fas fa-paper-plane audio-recorder-send" id="sendRecording"></i>
                    </div>
                </div>
                
                <!-- Video Recorder -->
                <div class="video-recorder hidden" id="videoRecorder">
                    <i class="fas fa-times video-recorder-close" id="closeVideoRecorder"></i>
                    <div class="video-preview">
                        <video id="videoPreview" autoplay></video>
                    </div>
                    <div class="video-recorder-controls">
                        <div class="video-recorder-btn" id="startVideoRecording">
                            <i class="fas fa-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDEBAR - CONTACT/GROUP INFO -->
        <div class="info-sidebar hidden" id="infoSidebar">
            <div class="info-header">
                <div class="info-title">Contact Info</div>
                <i class="fas fa-times close-info" id="closeInfoSidebar"></i>
            </div>
            <div class="info-content">
                <div class="contact-info">
                    <img src="" class="profile-pic" id="infoProfilePic" style="width: 150px; height: 150px;">
                    <div class="contact-name" id="infoContactName"></div>
                    <div class="contact-status" id="infoContactStatus"></div>
                </div>

                <div class="section-title">About</div>
                <div class="about-text" id="infoAboutText" style="color: var(--text-secondary); margin-bottom: 20px;">
                    Hey there! I am using AkabixChat.
                </div>

                <div class="section-title">Media, links, and docs</div>
                <div class="media-grid" id="mediaGrid">
                    <!-- Media items will be loaded here via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- MODALS AND OVERLAYS -->
    <div class="modal-overlay hidden" id="modalOverlay" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.3);z-index:999;"></div>

    <!-- Status Menu Modal -->
    <div class="modal hidden" id="statusMenuModal">
        <div class="modal-header">
            <h3>Set Status</h3>
            <i class="fas fa-times close-modal" data-modal="statusMenuModal"></i>
        </div>
        <div class="modal-body">
            <div class="status-option" data-status="online">
                <i class="fas fa-circle online"></i>
                <span>Online</span>
            </div>
            <div class="status-option" data-status="away">
                <i class="fas fa-clock away"></i>
                <span>Away</span>
            </div>
            <div class="status-option" data-status="offline">
                <i class="fas fa-circle offline"></i>
                <span>Offline</span>
            </div>
        </div>
    </div>

    <!-- New Chat Modal -->
    <div class="modal hidden" id="newChatModal" style="position:fixed;top:20%;left:50%;background:#fff;padding:30px;z-index:1000;transform:translateX(-50%);">
        <h3>New Chat</h3>
        <button id="closeModalBtn">&times;</button>
        <input type="text" id="modalSearchInput" placeholder="Search users..." style="width:100%;padding:8px 12px;margin-bottom:12px;border-radius:6px;border:1px solid #eee;">
        <div id="newChatContacts">Contacts will load here</div>
    </div>

    <!-- Story Viewer Modal -->
    <div class="modal hidden" id="storyViewerModal">
        <div class="story-viewer">
            <img src="" alt="Story" id="storyViewerImage">
            <video controls autoplay id="storyViewerVideo" style="display: none;"></video>
            <div class="story-viewer-controls">
                <i class="fas fa-times close-story" id="closeStoryViewer"></i>
                <div class="story-progress-container">
                    <div class="story-progress-bar"></div>
                </div>
                <div class="story-viewer-header">
                    <img src="" class="profile-pic small" id="storyViewerProfilePic">
                    <div class="story-viewer-info">
                        <div class="story-viewer-name" id="storyViewerName"></div>
                        <div class="story-viewer-time" id="storyViewerTime"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- More Menu Modal -->
    <div class="modal hidden" id="moreMenuModal">
        <div class="modal-header">
            <h3>More Options</h3>
            <i class="fas fa-times close-modal" data-modal="moreMenuModal"></i>
        </div>
        <div class="modal-body">
            <div style="padding: 20px;">More menu content here (settings, help, etc.)</div>
        </div>
    </div>
    
    <!-- Hidden file input for attachments -->
    <input type="file" id="fileUpload" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt">
    
    <!-- JavaScript Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1.5.0/dist/index.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
    
    <script>
        // Document Ready
        $(document).ready(function() {
            let isRecording = false;
            let mediaRecorder;
            let audioChunks = [];
            let recordingTimer;
            let recordingStartTime;
            let videoStream;
            let videoRecorder;
            let videoChunks = [];
            let replyMessageId = null;
            
            // Mobile menu toggle
            $('.menu-btn').click(function() {
                $('#contactsSidebar').toggleClass('active');
            });

            // Back to contacts button
            $('#backToContacts').click(function() {
                $('#activeChatView').addClass('hidden');
                $('#defaultChatView').removeClass('hidden');
                // Stop any ongoing recording
                stopRecording();
            });

            // Show contact info
            $('#showContactInfo').click(function() {
                $('#infoSidebar').addClass('active');
            });

            // Close info sidebar
            $('#closeInfoSidebar').click(function() {
                $('#infoSidebar').removeClass('active');
            });

            // Chat item click handler (delegated)
            $(document).on('click', '.chat-item', function() {
                const userId = $(this).data('user-id');
                const chatId = $(this).data('chat-id');
                loadChat(userId, chatId);
                $('#defaultChatView').addClass('hidden');
                $('#activeChatView').removeClass('hidden');
                $('#activeChatView').attr('data-chat-id', chatId);
                $('#activeChatView').attr('data-user-id', userId);
                markMessagesAsRead(chatId);
                $(this).find('.unread-count').remove();
            });

            // Story item click handler
            $('.story-item').click(function() {
                const storyId = $(this).data('story-id');
                viewStory(storyId);
            });

            // Attachment button click handler
            $('#attachmentBtn').on('click', function(e) {
                e.stopPropagation();
                $('#attachmentMenu').toggleClass('active');
                $('#emojiPickerContainer').removeClass('active');
            });
            
            // Attachment option click handler
            $('.attachment-option').click(function() {
                const type = $(this).data('type');
                $('#attachmentMenu').removeClass('active');
                
                switch(type) {
                    case 'image':
                    case 'video':
                    case 'document':
                    case 'audio':
                        $('#fileUpload').attr('accept', 
                            type === 'image' ? 'image/*' : 
                            type === 'video' ? 'video/*' : 
                            type === 'audio' ? 'audio/*' : 
                            '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt'
                        );
                        $('#fileUpload').click();
                        break;
                    case 'camera':
                        startVideoRecording();
                        break;
                    case 'location':
                        shareLocation();
                        break;
                    case 'contact':
                        shareContact();
                        break;
                    case 'poll':
                        createPoll();
                        break;
                }
            });
            
            // File upload handler
            $('#fileUpload').change(function() {
                if (this.files.length > 0) {
                    const file = this.files[0];
                    const chatId = $('#activeChatView').data('chat-id');
                    const receiverId = $('#activeChatView').data('user-id');
                    
                    // Determine file type
                    let messageType;
                    if (file.type.startsWith('image/')) messageType = 'image';
                    else if (file.type.startsWith('video/')) messageType = 'video';
                    else if (file.type.startsWith('audio/')) messageType = 'audio';
                    else messageType = 'document';
                    
                    // Upload file via AJAX
                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('chat_id', chatId);
                    formData.append('receiver_id', receiverId);
                    formData.append('message_type', messageType);
                    
                    $.ajax({
                        url: 'includes/upload_file.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            const data = JSON.parse(response);
                            if (data.success) {
                                appendMessage(data.message);
                                scrollToBottom();
                            }
                        }
                    });
                }
            });
            
            // Emoji button click handler
            $('#emojiBtn').click(function(e) {
                e.stopPropagation();
                $('#emojiPickerContainer').toggleClass('active');
                // Hide attachment menu if open
                $('#attachmentMenu').removeClass('active');
            });
            
            // Emoji picker selection handler
            document.querySelector('emoji-picker').addEventListener('emoji-click', event => {
                const emoji = event.detail.unicode;
                const input = document.getElementById('messageInput');
                const startPos = input.selectionStart;
                const endPos = input.selectionEnd;
                
                input.value = input.value.substring(0, startPos) + emoji + input.value.substring(endPos);
                input.focus();
                input.selectionStart = input.selectionEnd = startPos + emoji.length;
                
                // Trigger input event for textarea resize
                const event = new Event('input', { bubbles: true });
                input.dispatchEvent(event);
                
                // Hide emoji picker
                $('#emojiPickerContainer').removeClass('active');
            });
            
            // Mic button click handler
            $('#micBtn').click(function() {
                if (!isRecording) {
                    startAudioRecording();
                } else {
                    stopRecording();
                }
            });
            
            // Send button click handler
            $('#sendBtn').click(function() {
                sendMessage();
            });
            
            // Message input handler
            $('#messageInput').on('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
                
                // Toggle between mic and send button
                if ($(this).val().trim().length > 0) {
                    $('#micBtn').addClass('hidden');
                    $('#sendBtn').removeClass('hidden');
                    
                    // Send typing indicator
                    sendTypingIndicator(true);
                } else {
                    $('#micBtn').removeClass('hidden');
                    $('#sendBtn').addClass('hidden');
                    
                    // Stop typing indicator
                    sendTypingIndicator(false);
                }
            });
            
            // Message input enter key handler
            $('#messageInput').keypress(function(e) {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            
            // Cancel recording button
            $('#cancelRecording').click(function() {
                stopRecording();
                $('#audioRecorder').addClass('hidden');
            });
            
            // Send recording button
            $('#sendRecording').click(function() {
                stopRecording();
                sendAudioMessage();
                $('#audioRecorder').addClass('hidden');
            });
            
            // Close video recorder button
            $('#closeVideoRecorder').click(function() {
                stopVideoRecording();
                $('#videoRecorder').removeClass('active');
            });
            
            // Start video recording button
            $('#startVideoRecording').click(function() {
                if (!isRecording) {
                    startVideoRecording();
                } else {
                    stopVideoRecording();
                }
            });

            // Status menu icon
            $('#statusMenuBtn').on('click', function() {
                $('#statusMenuModal').removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
            });

            // New chat icon
            $('#newChatBtn').on('click', function() {
                $('#newChatModal').removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
                // Load users via AJAX
                $.get('includes/get_suggested_contacts.php', function(data) {
                    $('#newChatContacts').html(data);
                });
            });

            // More menu icon
            $('#moreMenuBtn').on('click', function() {
                $('#moreMenuModal').removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
            });

            // Close modal handlers (delegated)
            $(document).on('click', '.close-modal', function() {
                const modalId = $(this).data('modal');
                $('#' + modalId).addClass('hidden');
                $('#modalOverlay').addClass('hidden');
            });

            // Modal overlay click
            $('#modalOverlay').on('click', function() {
                $('.modal').addClass('hidden');
                $(this).addClass('hidden');
                $('#attachmentMenu').removeClass('active');
                $('#emojiPickerContainer').removeClass('active');
            });

            // Status selection
            $('.status-option').click(function() {
                const status = $(this).data('status');
                updateUserStatus(status);
                $('.modal').addClass('hidden');
                $('#modalOverlay').addClass('hidden');
            });

            // Click outside to close menus
            $(document).click(function() {
                $('#attachmentMenu').removeClass('active');
                $('#emojiPickerContainer').removeClass('active');
            });
            
            // Message context menu
            $(document).on('contextmenu', '.message', function(e) {
                e.preventDefault();
                
                // Only for received messages for now
                if ($(this).hasClass('received')) {
                    const messageId = $(this).data('message-id');
                    
                    // Create context menu
                    const contextMenu = $('<div class="message-context-menu"></div>');
                    contextMenu.css({
                        top: e.pageY + 'px',
                        left: e.pageX + 'px'
                    });
                    
                    // Add options
                    contextMenu.append(`
                        <div class="context-menu-item" data-action="reply" data-message-id="${messageId}">
                            <div class="context-menu-icon"><i class="fas fa-reply"></i></div>
                            <div>Reply</div>
                        </div>
                        <div class="context-menu-item" data-action="forward" data-message-id="${messageId}">
                            <div class="context-menu-icon"><i class="fas fa-share"></i></div>
                            <div>Forward</div>
                        </div>
                        <div class="context-menu-item" data-action="react" data-message-id="${messageId}">
                            <div class="context-menu-icon"><i class="far fa-smile"></i></div>
                            <div>React</div>
                        </div>
                    `);
                    
                    // Add to body
                    $('body').append(contextMenu);
                    contextMenu.show();
                    
                    // Close menu when clicking elsewhere
                    $(document).one('click', function() {
                        contextMenu.remove();
                    });
                }
            });
            
            // Context menu item click handler
            $(document).on('click', '.context-menu-item', function() {
                const action = $(this).data('action');
                const messageId = $(this).data('message-id');
                
                switch(action) {
                    case 'reply':
                        setReplyMessage(messageId);
                        break;
                    case 'forward':
                        forwardMessage(messageId);
                        break;
                    case 'react':
                        reactToMessage(messageId);
                        break;
                }
                
                $(this).parent().remove();
            });

            // Initialize real-time updates
            initRealTimeUpdates();
        });
        
        // Function to start audio recording
        function startAudioRecording() {
            navigator.mediaDevices.getUserMedia({ audio: true })
                .then(stream => {
                    isRecording = true;
                    mediaRecorder = new MediaRecorder(stream);
                    audioChunks = [];
                    
                    mediaRecorder.ondataavailable = event => {
                        audioChunks.push(event.data);
                    };
                    
                    mediaRecorder.onstop = () => {
                        const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                        // You can send the audioBlob to server here
                    };
                    
                    mediaRecorder.start();
                    $('#audioRecorder').removeClass('hidden');
                    $('#micBtn').addClass('hidden');
                    
                    // Start timer
                    recordingStartTime = Date.now();
                    updateRecordingTimer();
                    recordingTimer = setInterval(updateRecordingTimer, 1000);
                })
                .catch(error => {
                    console.error('Error accessing microphone:', error);
                    alert('Could not access microphone. Please check permissions.');
                });
        }
        
        // Function to start video recording
        function startVideoRecording() {
            navigator.mediaDevices.getUserMedia({ video: true, audio: true })
                .then(stream => {
                    videoStream = stream;
                    $('#videoPreview').attr('srcObject', stream);
                    $('#videoRecorder').addClass('active');
                    
                    // Setup video recorder
                    videoRecorder = new MediaRecorder(stream, { mimeType: 'video/webm' });
                    videoChunks = [];
                    
                    videoRecorder.ondataavailable = event => {
                        videoChunks.push(event.data);
                    };
                    
                    videoRecorder.onstop = () => {
                        const videoBlob = new Blob(videoChunks, { type: 'video/webm' });
                        // You can send the videoBlob to server here
                    };
                    
                    // Change button to stop recording
                    $('#startVideoRecording').html('<i class="fas fa-stop"></i>');
                    isRecording = true;
                    videoRecorder.start();
                })
                .catch(error => {
                    console.error('Error accessing camera:', error);
                    alert('Could not access camera. Please check permissions.');
                });
        }
        
        // Function to stop video recording
        function stopVideoRecording() {
            if (videoRecorder && isRecording) {
                videoRecorder.stop();
                isRecording = false;
                
                // Change button back to start recording
                $('#startVideoRecording').html('<i class="fas fa-circle"></i>');
                
                // Stop all tracks
                if (videoStream) {
                    videoStream.getTracks().forEach(track => track.stop());
                }
                
                // Send the recorded video
                sendVideoMessage();
            }
        }
        
        // Function to stop any ongoing recording
        function stopRecording() {
            if (mediaRecorder && isRecording) {
                mediaRecorder.stop();
                isRecording = false;
                clearInterval(recordingTimer);
                
                // Stop all tracks
                mediaRecorder.stream.getTracks().forEach(track => track.stop());
            }
        }
        
        // Function to update recording timer
        function updateRecordingTimer() {
            const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
            const minutes = Math.floor(elapsed / 60).toString().padStart(2, '0');
            const seconds = (elapsed % 60).toString().padStart(2, '0');
            $('.recording-time').text(`${minutes}:${seconds}`);
        }
        
        // Function to send audio message
        function sendAudioMessage() {
            const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
            const chatId = $('#activeChatView').data('chat-id');
            const receiverId = $('#activeChatView').data('user-id');
            
            const formData = new FormData();
            formData.append('audio', audioBlob, 'recording.webm');
            formData.append('chat_id', chatId);
            formData.append('receiver_id', receiverId);
            formData.append('message_type', 'audio');
            
            $.ajax({
                url: 'includes/upload_audio.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        appendMessage(data.message);
                        scrollToBottom();
                    }
                }
            });
        }
        
        // Function to send video message
        function sendVideoMessage() {
            const videoBlob = new Blob(videoChunks, { type: 'video/webm' });
            const chatId = $('#activeChatView').data('chat-id');
            const receiverId = $('#activeChatView').data('user-id');
            
            const formData = new FormData();
            formData.append('video', videoBlob, 'recording.webm');
            formData.append('chat_id', chatId);
            formData.append('receiver_id', receiverId);
            formData.append('message_type', 'video');
            
            $.ajax({
                url: 'includes/upload_video.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        appendMessage(data.message);
                        scrollToBottom();
                    }
                }
            });
        }
        
        // Function to send typing indicator
        function sendTypingIndicator(isTyping) {
            const chatId = $('#activeChatView').data('chat-id');
            const receiverId = $('#activeChatView').data('user-id');
            
            if (chatId && receiverId) {
                $.ajax({
                    url: 'includes/send_typing_indicator.php',
                    type: 'POST',
                    data: {
                        chat_id: chatId,
                        receiver_id: receiverId,
                        is_typing: isTyping
                    }
                });
            }
        }
        
        // Function to set reply message
        function setReplyMessage(messageId) {
            // Get message details via AJAX
            $.ajax({
                url: 'includes/get_message.php',
                type: 'POST',
                data: { message_id: messageId },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        replyMessageId = messageId;
                        
                        // Create reply preview
                        let replyContent = '';
                        if (data.message.message_type === 'text') {
                            replyContent = data.message.message;
                        } else if (data.message.message_type === 'image') {
                            replyContent = '📷 Photo';
                        } else if (data.message.message_type === 'video') {
                            replyContent = '🎥 Video';
                        } else if (data.message.message_type === 'audio') {
                            replyContent = '🎤 Audio';
                        } else if (data.message.message_type === 'document') {
                            replyContent = '📄 ' + data.message.file_name;
                        }
                        
                        const replyPreview = `
                            <div class="message-reply">
                                <div class="reply-sender">${data.message.sender_name}</div>
                                <div class="reply-content">${replyContent}</div>
                            </div>
                        `;
                        
                        // Add to message input
                        $('#messageInput').before(replyPreview);
                        $('#messageInput').focus();
                    }
                }
            });
        }
        
        // Function to forward message
        function forwardMessage(messageId) {
            // Show modal to select chat to forward to
            $('#newChatModal').removeClass('hidden');
            $('#modalOverlay').removeClass('hidden');
            $('#newChatModal h3').text('Forward Message');
            
            // Load contacts
            $.get('includes/get_suggested_contacts.php', function(data) {
                $('#newChatContacts').html(data);
                
                // Set click handler for forwarding
                $('.contact-item').off('click').on('click', function() {
                    const chatId = $(this).data('chat-id');
                    const userId = $(this).data('user-id');
                    
                    $.ajax({
                        url: 'includes/forward_message.php',
                        type: 'POST',
                        data: {
                            message_id: messageId,
                            chat_id: chatId,
                            receiver_id: userId
                        },
                        success: function(response) {
                            const data = JSON.parse(response);
                            if (data.success) {
                                alert('Message forwarded successfully');
                                $('#newChatModal').addClass('hidden');
                                $('#modalOverlay').addClass('hidden');
                            }
                        }
                    });
                });
            });
        }
        
        // Function to react to message
        function reactToMessage(messageId) {
            // Show emoji picker for reaction
            const picker = document.querySelector('emoji-picker');
            picker.addEventListener('emoji-click', function reactionHandler(event) {
                const emoji = event.detail.unicode;
                
                $.ajax({
                    url: 'includes/add_reaction.php',
                    type: 'POST',
                    data: {
                        message_id: messageId,
                        reaction: emoji
                    },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            // Update message reaction display
                            $(`.message[data-message-id="${messageId}"] .message-reactions`).remove();
                            $(`.message[data-message-id="${messageId}"]`).append(`
                                <div class="message-reactions">
                                    <span class="reaction-emoji">${emoji}</span>
                                </div>
                            `);
                        }
                    }
                });
                
                // Remove this listener after one use
                picker.removeEventListener('emoji-click', reactionHandler);
            });
            
            // Position emoji picker near the message
            const messageElement = $(`.message[data-message-id="${messageId}"]`);
            const messageRect = messageElement[0].getBoundingClientRect();
            
            $('#emojiPickerContainer').css({
                top: (messageRect.top - 400) + 'px',
                left: messageRect.left + 'px'
            }).addClass('active');
        }
        
        // Function to share location
        function shareLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(position => {
                    const chatId = $('#activeChatView').data('chat-id');
                    const receiverId = $('#activeChatView').data('user-id');
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    $.ajax({
                        url: 'includes/send_location.php',
                        type: 'POST',
                        data: {
                            chat_id: chatId,
                            receiver_id: receiverId,
                            latitude: lat,
                            longitude: lng
                        },
                        success: function(response) {
                            const data = JSON.parse(response);
                            if (data.success) {
                                appendMessage(data.message);
                                scrollToBottom();
                            }
                        }
                    });
                }, error => {
                    alert('Could not get your location: ' + error.message);
                });
            } else {
                alert('Geolocation is not supported by your browser');
            }
        }
        
        // Function to share contact
        function shareContact() {
            // Show modal to select contact to share
            alert('Contact sharing feature will be implemented here');
        }
        
        // Function to create poll
        function createPoll() {
            // Show poll creation modal
            alert('Poll creation feature will be implemented here');
        }

        // Function to load chat data
        function loadChat(userId, chatId) {
            $.ajax({
                url: 'includes/load_chat.php',
                type: 'POST',
                data: {
                    user_id: userId,
                    chat_id: chatId
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Update chat header
                        $('#activeChatProfilePic').attr('src', 'assets/uploads/profiles/' + data.profile_pic);
                        $('#activeChatTitle').text(data.username);
                        $('#activeChatStatus').text(data.status === 'online' ? 'online' : 'last seen ' + data.last_seen);
                        
                        if (data.status === 'online') {
                            $('#activeChatOnlineIndicator').removeClass('hidden');
                        } else {
                            $('#activeChatOnlineIndicator').addClass('hidden');
                        }
                        
                        // Update info sidebar
                        $('#infoProfilePic').attr('src', 'assets/uploads/profiles/' + data.profile_pic);
                        $('#infoContactName').text(data.username);
                        $('#infoContactStatus').text(data.status === 'online' ? 'online' : 'last seen ' + data.last_seen);
                        
                        // Load messages
                        $('#chatMessages').empty();
                        if (data.messages.length > 0) {
                            let currentDate = '';
                            data.messages.forEach(message => {
                                // Add date separator if date changed
                                const messageDate = formatMessageDate(message.created_at);
                                if (messageDate !== currentDate) {
                                    currentDate = messageDate;
                                    $('#chatMessages').append(`
                                        <div class="date-separator">${messageDate}</div>
                                    `);
                                }
                                
                                appendMessage(message);
                            });
                            scrollToBottom();
                        }
                    }
                }
            });
        }

        // Function to append a message to the chat
        function appendMessage(message) {
            const messageClass = message.sender_id == <?php echo $user_id; ?> ? 'sent' : 'received';
            const messageTime = formatMessageTime(message.created_at);
            
            let messageContent = '';
            if (message.message_type === 'text') {
                messageContent = `<div class="message-text">${message.message}</div>`;
            } else if (message.message_type === 'image') {
                messageContent = `<img src="assets/uploads/chats/${message.file_url}" class="message-image">`;
            } else if (message.message_type === 'video') {
                messageContent = `
                    <video controls class="message-video">
                        <source src="assets/uploads/chats/${message.file_url}" type="video/mp4">
                    </video>
                `;
            } else if (message.message_type === 'audio') {
                messageContent = `
                    <audio controls class="message-audio">
                        <source src="assets/uploads/chats/${message.file_url}" type="audio/webm">
                    </audio>
                `;
            } else if (message.message_type === 'document') {
                messageContent = `
                    <div class="message-document">
                        <i class="fas fa-file-pdf document-icon"></i>
                        <div class="document-info">
                            <div class="document-name">${message.file_name}</div>
                            <div class="document-size">${formatFileSize(message.file_size)}</div>
                        </div>
                        <a href="assets/uploads/chats/${message.file_url}" download><i class="fas fa-download"></i></a>
                    </div>
                `;
            } else if (message.message_type === 'location') {
                messageContent = `
                    <div class="message-location">
                        <a href="https://maps.google.com/?q=${message.latitude},${message.longitude}" target="_blank">
                            <img src="https://maps.googleapis.com/maps/api/staticmap?center=${message.latitude},${message.longitude}&zoom=15&size=300x150&markers=color:red%7C${message.latitude},${message.longitude}&key=YOUR_API_KEY" 
                                 alt="Location" 
                                 style="max-width:100%;border-radius:8px;">
                        </a>
                    </div>
                `;
            }
            
            // Add reply if exists
            if (message.reply_to_id) {
                let replyContent = '';
                if (message.reply_message_type === 'text') {
                    replyContent = message.reply_message_content;
                } else if (message.reply_message_type === 'image') {
                    replyContent = '📷 Photo';
                } else if (message.reply_message_type === 'video') {
                    replyContent = '🎥 Video';
                } else if (message.reply_message_type === 'audio') {
                    replyContent = '🎤 Audio';
                } else if (message.reply_message_type === 'document') {
                    replyContent = '📄 ' + message.reply_file_name;
                }
                
                messageContent = `
                    <div class="message-reply">
                        <div class="reply-sender">${message.reply_sender_name}</div>
                        <div class="reply-content">${replyContent}</div>
                    </div>
                    ${messageContent}
                `;
            }
            
            // Add reactions if exists
            let reactionsHtml = '';
            if (message.reactions && message.reactions.length > 0) {
                reactionsHtml = `
                    <div class="message-reactions">
                        ${message.reactions.map(r => `<span class="reaction-emoji">${r.reaction}</span>`).join('')}
                    </div>
                `;
            }
            
            const messageHtml = `
                <div class="message ${messageClass}" data-message-id="${message.message_id}">
                    ${messageContent}
                    <div class="message-time">
                        ${messageTime}
                        ${messageClass === 'sent' ? 
                            `<span class="message-status">
                                ${message.is_read ? '<i class="fas fa-check-double read"></i>' : '<i class="fas fa-check"></i>'}
                            </span>` : ''}
                    </div>
                    ${reactionsHtml}
                </div>
            `;
            
            $('#chatMessages').append(messageHtml);
        }

        // Function to send a message
        function sendMessage() {
            const message = $('#messageInput').val().trim();
            if (message === '') return;
            
            const activeChatId = $('#activeChatView').data('chat-id');
            const receiverId = $('#activeChatView').data('user-id');
            
            $.ajax({
                url: 'includes/send_message.php',
                type: 'POST',
                data: {
                    receiver_id: receiverId,
                    message: message,
                    chat_id: activeChatId,
                    reply_to_id: replyMessageId || null
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        $('#messageInput').val('');
                        $('#messageInput').height('auto');
                        appendMessage(data.message);
                        scrollToBottom();
                        
                        // Clear reply if any
                        $('.message-reply').remove();
                        replyMessageId = null;
                        
                        // Switch back to mic button
                        $('#micBtn').removeClass('hidden');
                        $('#sendBtn').addClass('hidden');
                    }
                }
            });
        }

        // Function to mark messages as read
        function markMessagesAsRead(chatId) {
            $.ajax({
                url: 'includes/mark_as_read.php',
                type: 'POST',
                data: { chat_id: chatId },
                success: function(response) {
                    // Update UI if needed
                }
            });
        }

        // Function to view a story
        function viewStory(storyId) {
            $.ajax({
                url: 'includes/view_story.php',
                type: 'POST',
                data: { story_id: storyId },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        if (data.media_type === 'image') {
                            $('#storyViewerImage').attr('src', 'assets/uploads/stories/' + data.media_url).show();
                            $('#storyViewerVideo').hide();
                        } else {
                            $('#storyViewerVideo').attr('src', 'assets/uploads/stories/' + data.media_url).show();
                            $('#storyViewerImage').hide();
                        }
                        
                        $('#storyViewerProfilePic').attr('src', 'assets/uploads/profiles/' + data.profile_pic);
                        $('#storyViewerName').text(data.username);
                        $('#storyViewerTime').text(formatTime(data.created_at));
                        
                        $('#storyViewerModal').removeClass('hidden');
                        $('#modalOverlay').removeClass('hidden');
                        
                        // Start story timer (24 hours)
                        startStoryTimer(data.expires_at);
                    }
                }
            });
        }

        // Function to update user status
        function updateUserStatus(status) {
            $.ajax({
                url: 'includes/update_status.php',
                type: 'POST',
                data: { status: status },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Update UI
                        $('.online-indicator').addClass('hidden');
                        if (status === 'online') {
                            $('#userProfilePic').next('.online-indicator').removeClass('hidden');
                        }
                    }
                }
            });
        }

        // Function to initialize real-time updates
        function initRealTimeUpdates() {
            // Check for new messages every 5 seconds
            setInterval(checkForNewMessages, 5000);
            
            // Check for online status updates
            setInterval(checkOnlineStatus, 10000);
            
            // Check for new stories
            setInterval(checkNewStories, 30000);
            
            // Check for typing indicators
            setInterval(checkTypingIndicators, 2000);
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const activeChatId = $('#activeChatView').data('chat-id');
            const lastMessageId = $('#chatMessages .message:last').data('message-id') || 0;
            
            if (activeChatId) {
                $.ajax({
                    url: 'includes/check_new_messages.php',
                    type: 'POST',
                    data: { 
                        chat_id: activeChatId,
                        last_message_id: lastMessageId 
                    },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success && data.messages.length > 0) {
                            data.messages.forEach(message => {
                                appendMessage(message);
                            });
                            scrollToBottom();
                            
                            // Mark as read if chat is active
                            markMessagesAsRead(activeChatId);
                        }
                    }
                });
            }
        }
        
        // Function to check typing indicators
        function checkTypingIndicators() {
            const activeChatId = $('#activeChatView').data('chat-id');
            
            if (activeChatId) {
                $.ajax({
                    url: 'includes/check_typing.php',
                    type: 'POST',
                    data: { chat_id: activeChatId },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            if (data.is_typing) {
                                $('#typingIndicator').removeClass('hidden');
                            } else {
                                $('#typingIndicator').addClass('hidden');
                            }
                        }
                    }
                });
            }
        }

        // Helper function to format time
        function formatMessageTime(timestamp) {
            return moment(timestamp).format('h:mm A');
        }
        
        // Helper function to format date
        function formatMessageDate(timestamp) {
            return moment(timestamp).format('MMMM D, YYYY');
        }
        
        // Helper function to format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1) + ' ' + sizes[i];
        }

        // Helper function to scroll to bottom of chat
        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Helper function to load suggested contacts
        function loadSuggestedContacts() {
            $.ajax({
                url: 'includes/get_suggested_contacts.php',
                type: 'GET',
                success: function(response) {
                    $('#newChatContacts').html(response);
                }
            });
        }

        $('#modalSearchInput').on('input', function() {
            const search = $(this).val().toLowerCase();
            $('#newChatContacts .contact-item').each(function() {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.includes(search));
            });
        });

        // Start chat when clicking a user in the New Chat modal
        $(document).on('click', '.contact-item', function() {
            const userId = $(this).data('user-id');
            $.post('includes/start_chat.php', { user_id: userId }, function(response) {
                const data = JSON.parse(response);
                if (data.success) {
                    $('#newChatModal').addClass('hidden');
                    $('#modalOverlay').addClass('hidden');
                    loadChat(userId, data.chat_id);
                    $('#defaultChatView').addClass('hidden');
                    $('#activeChatView').removeClass('hidden');
                    $('#activeChatView').attr('data-chat-id', data.chat_id);
                    $('#activeChatView').attr('data-user-id', userId);
                } else if (data.status === 'blocked') {
                    alert('You are blocked by this user.');
                } else if (data.status === 'pending') {
                    alert('Friend request sent. Waiting for acceptance.');
                }
            });
        });
    </script>
</body>
</html>
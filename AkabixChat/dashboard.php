<?php
// =============================================
// FILE: dashboard.php
// PURPOSE: WhatsApp-like dashboard with responsive design
// FEATURES:
//   - Three-panel layout (contacts, chat, info)
//   - Real-time updates via AJAX
//   - Mobile-responsive design
//   - Stories viewer
//   - Online status indicators
//   - Dynamic send button with audio/video recording
//   - Professional message display
//   - File attachments
//   - Emoji picker
//   - Message reactions and replies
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
            --shadow-light: 0 1px 2px rgba(0,0,0,0.1);
            --shadow-medium: 0 2px 8px rgba(0,0,0,0.15);
            --shadow-heavy: 0 4px 16px rgba(0,0,0,0.2);
            --success-color: #4CAF50;
            --warning-color: #FF9800;
            --error-color: #F44336;
            --info-color: #2196F3;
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
            min-width: 320px;
            max-width: 420px;
            border-right: 1px solid var(--border-color);
            background-color: var(--white);
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            z-index: 10;
            box-shadow: var(--shadow-light);
        }

        /* HEADER */
        .header {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            background-color: var(--background-light);
            border-bottom: 1px solid var(--border-color);
            justify-content: space-between;
            min-height: 60px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .user-profile:hover {
            background-color: rgba(0,0,0,0.05);
        }

        .profile-pic-container {
            position: relative;
        }

        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid var(--border-color);
            transition: border-color 0.2s;
        }

        .profile-pic:hover {
            border-color: var(--primary-color);
        }

        .profile-pic.small {
            width: 32px;
            height: 32px;
        }

        .header-icons {
            display: flex;
            gap: 24px;
            color: var(--text-secondary);
        }

        .header-icons i {
            cursor: pointer;
            font-size: 20px;
            position: relative;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .header-icons i:hover {
            background-color: rgba(0,0,0,0.05);
            color: var(--primary-color);
            transform: scale(1.1);
        }

        .header-icons i[data-tooltip]:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: -32px;
            left: 50%;
            transform: translateX(-50%);
            background: #2c2c2c;
            color: #fff;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 1000;
            font-family: inherit;
        }

        /* SEARCH BAR */
        .search-container {
            padding: 8px 16px;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
        }

        .search-bar {
            display: flex;
            align-items: center;
            background-color: var(--background-light);
            border-radius: 8px;
            padding: 8px 16px;
            transition: all 0.2s;
        }

        .search-bar:focus-within {
            background-color: var(--white);
            box-shadow: 0 0 0 2px var(--primary-color);
        }

        .search-bar i {
            color: var(--text-secondary);
            margin-right: 12px;
            font-size: 16px;
        }

        .search-bar input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 4px 0;
            outline: none;
            font-size: 14px;
            color: var(--text-primary);
        }

        .search-bar input::placeholder {
            color: var(--text-secondary);
        }

        /* CHATS LIST */
        .chats-list {
            flex: 1;
            overflow-y: auto;
            background-color: var(--white);
        }

        .chats-list::-webkit-scrollbar {
            width: 6px;
        }

        .chats-list::-webkit-scrollbar-track {
            background: transparent;
        }

        .chats-list::-webkit-scrollbar-thumb {
            background-color: var(--border-color);
            border-radius: 3px;
        }

        .chats-list::-webkit-scrollbar-thumb:hover {
            background-color: var(--text-secondary);
        }

        .chat-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            gap: 12px;
            cursor: pointer;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            transition: all 0.2s;
            position: relative;
        }

        .chat-item:hover {
            background-color: var(--background-light);
        }

        .chat-item.active {
            background-color: var(--primary-light);
            border-right: 3px solid var(--primary-color);
        }

        .chat-item.unread {
            background-color: rgba(37, 211, 102, 0.05);
        }

        .chat-info {
            flex: 1;
            overflow: hidden;
        }

        .chat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }

        .chat-name {
            font-weight: 600;
            font-size: 16px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-primary);
        }

        .chat-time {
            font-size: 12px;
            color: var(--text-secondary);
            min-width: fit-content;
        }

        .chat-preview {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-preview .fas {
            font-size: 12px;
        }

        .chat-preview .fa-check-double.read {
            color: var(--primary-color);
        }

        .unread-count {
            background-color: var(--primary-color);
            color: white;
            border-radius: 12px;
            min-width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            padding: 0 6px;
            margin-left: 8px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .chat-item.pinned::before {
            content: '\f08d';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 4px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 10px;
        }

        .chat-item.muted .chat-name::after {
            content: '\f6a9';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-left: 6px;
            color: var(--text-secondary);
            font-size: 12px;
        }

        /* MAIN CHAT AREA */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #e5ddd5;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(120,119,198,0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,119,198,0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(120,119,198,0.3) 0%, transparent 50%);
            position: relative;
        }

        .default-view {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100%;
            text-align: center;
            padding: 40px;
            background: var(--white);
        }

        .default-view .logo-container {
            width: 320px;
            height: 320px;
            margin-bottom: 32px;
            opacity: 0.4;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .default-view h2 {
            color: var(--text-primary);
            margin-bottom: 16px;
            font-size: 32px;
            font-weight: 300;
        }

        .default-view p {
            color: var(--text-secondary);
            max-width: 480px;
            margin-bottom: 24px;
            line-height: 1.5;
            font-size: 16px;
        }

        .active-chat-view {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .chat-header {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            background-color: var(--background-light);
            border-bottom: 1px solid var(--border-color);
            gap: 12px;
            min-height: 60px;
        }

        .chat-header-info {
            flex: 1;
        }

        .chat-title {
            font-weight: 600;
            font-size: 16px;
            color: var(--text-primary);
        }

        .chat-status {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .chat-status.online {
            color: var(--primary-color);
        }

        .chat-status.typing {
            color: var(--primary-color);
            font-style: italic;
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background-color: rgba(0,0,0,0.2);
            border-radius: 3px;
        }

        /* MESSAGE STYLES */
        .message {
            max-width: 65%;
            padding: 8px 12px 4px 12px;
            border-radius: 8px;
            position: relative;
            word-wrap: break-word;
            box-shadow: var(--shadow-light);
            animation: messageSlideIn 0.3s ease-out;
        }

        @keyframes messageSlideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.received {
            align-self: flex-start;
            background-color: var(--white);
            border-bottom-left-radius: 4px;
        }

        .message.sent {
            align-self: flex-end;
            background-color: var(--primary-light);
            border-bottom-right-radius: 4px;
        }

        .message-content {
            margin-bottom: 4px;
            line-height: 1.4;
            font-size: 14px;
        }

        .message-content.emoji-large {
            font-size: 48px;
            line-height: 1;
        }

        .message-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .message-time {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .message-status {
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .message-status i.read {
            color: var(--primary-color);
        }

        .message-status i.delivered {
            color: var(--text-secondary);
        }

        .message-status i.sending {
            color: var(--text-secondary);
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* MEDIA MESSAGE STYLES */
        .message-image, .message-video {
            max-width: 100%;
            border-radius: 8px;
            margin-bottom: 4px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .message-image:hover, .message-video:hover {
            transform: scale(1.02);
        }

        .message-audio, .message-voice {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
            background: rgba(0,0,0,0.05);
            border-radius: 8px;
            margin-bottom: 4px;
        }

        .audio-play-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .audio-play-btn:hover {
            background: var(--primary-dark);
        }

        .audio-duration {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .message-document {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: rgba(0,0,0,0.05);
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-bottom: 4px;
        }

        .message-document:hover {
            background: rgba(0,0,0,0.1);
        }

        .document-icon {
            width: 40px;
            height: 40px;
            background: var(--info-color);
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .document-info h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .document-size {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* TYPING INDICATOR */
        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background-color: var(--white);
            border-radius: 18px;
            align-self: flex-start;
            margin-bottom: 8px;
            box-shadow: var(--shadow-light);
            max-width: 80px;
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

        .typing-dot:nth-child(1) { animation-delay: 0s; }
        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }

        @keyframes typingAnimation {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
            30% { transform: translateY(-8px); opacity: 1; }
        }

        /* MESSAGE INPUT CONTAINER */
        .message-input-container {
            display: flex;
            align-items: flex-end;
            padding: 12px 16px;
            background-color: var(--background-light);
            gap: 12px;
            border-top: 1px solid var(--border-color);
        }

        .input-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .attachment-btn, .emoji-btn {
            font-size: 22px;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.2s;
            position: relative;
        }

        .attachment-btn:hover, .emoji-btn:hover {
            background-color: rgba(0,0,0,0.1);
            color: var(--primary-color);
        }

        .message-input-wrapper {
            flex: 1;
            position: relative;
            background: var(--white);
            border-radius: 24px;
            border: 1px solid var(--border-color);
            transition: all 0.2s;
        }

        .message-input-wrapper:focus-within {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(37, 211, 102, 0.2);
        }

        .message-input {
            width: 100%;
            border: none;
            border-radius: 24px;
            padding: 12px 16px;
            background: transparent;
            outline: none;
            resize: none;
            max-height: 120px;
            min-height: 48px;
            font-size: 14px;
            font-family: inherit;
            line-height: 1.4;
        }

        .message-input::placeholder {
            color: var(--text-secondary);
        }

        .send-btn {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: none;
            background-color: var(--primary-color);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: all 0.2s;
            box-shadow: var(--shadow-medium);
        }

        .send-btn:hover {
            background-color: var(--primary-dark);
            transform: scale(1.05);
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        .send-btn.recording {
            background-color: var(--error-color);
            animation: pulse 1s infinite;
        }

        .send-btn.disabled {
            background-color: var(--text-secondary);
            cursor: not-allowed;
            transform: none;
        }

        /* ATTACHMENT MENU */
        .attachment-menu {
            position: absolute;
            bottom: 60px; /* Place above input area */
            left: 0;
            background: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow-heavy);
            padding: 8px;
            margin-bottom: 8px;
            z-index: 100;
            min-width: 200px;
            display: none;
        }

        .attachment-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            cursor: pointer;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .attachment-option:hover {
            background-color: var(--background-light);
        }

        .attachment-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .attachment-icon.photo { background-color: #E91E63; }
        .attachment-icon.camera { background-color: #F44336; }
        .attachment-icon.video { background-color: #2196F3; }
        .attachment-icon.document { background-color: #9C27B0; }
        .attachment-icon.audio { background-color: #4CAF50; }

        /* EMOJI PICKER */
        .emoji-picker {
            position: absolute;
            bottom: 60px; /* Place above input area */
            right: 0;
            width: 320px;
            height: 320px;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 8px;
            z-index: 100;
            display: none;
        }
        .emoji-picker.show {
            display: flex !important;
        }
        /* .emoji-picker {
            position: absolute;
            bottom: 100%;
            right: 0;
            width: 320px;
            height: 320px;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 8px;
            z-index: 100;
            display: flex;
            flex-direction: column;
        } */

        .emoji-picker-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .emoji-categories {
            display: flex;
            gap: 4px;
        }

        .emoji-category {
            padding: 8px;
            cursor: pointer;
            border-radius: 6px;
            font-size: 16px;
            transition: background-color 0.2s;
        }

        .emoji-category:hover, .emoji-category.active {
            background-color: var(--primary-light);
        }

        .emoji-search {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            outline: none;
            font-size: 12px;
            margin: 8px 16px;
            width: calc(100% - 32px);
        }

        .emoji-grid {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 4px;
        }

        .emoji-item {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            border-radius: 4px;
            transition: background-color 0.2s;
        }

        .emoji-item:hover {
            background-color: var(--background-light);
        }

        /* RECORDING OVERLAY */
        .recording-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .recording-modal {
            background: var(--white);
            border-radius: 16px;
            padding: 32px;
            text-align: center;
            max-width: 400px;
            width: 90%;
        }

        .recording-preview {
            width: 100%;
            max-height: 200px;
            border-radius: 8px;
            margin-bottom: 16px;
            background: #000;
        }

        .recording-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin: 16px 0;
        }

        .recording-timer {
            font-size: 24px;
            font-weight: 600;
            color: var(--error-color);
            margin: 16px 0;
        }

        .recording-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: var(--text-secondary);
            color: white;
        }

        .btn-secondary:hover {
            background-color: var(--text-primary);
        }

        .btn-danger {
            background-color: var(--error-color);
            color: white;
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        /* STORIES SECTION */
        .stories-container {
            padding: 12px 0;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
        }

        .stories-title {
            padding: 0 16px 8px;
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stories-list {
            display: flex;
            gap: 12px;
            padding: 0 16px;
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
            gap: 4px;
            cursor: pointer;
            min-width: 60px;
            padding: 4px;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .story-item:hover {
            background-color: var(--background-light);
        }

        .story-avatar-container {
            position: relative;
        }

        .story-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid transparent;
            background: var(--story-ring);
            padding: 2px;
        }

        .story-avatar.viewed {
            border-color: var(--border-color);
            background: var(--border-color);
        }

        .story-username {
            font-size: 11px;
            max-width: 60px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-primary);
        }

        /* RIGHT SIDEBAR - CONTACT/GROUP INFO */
        .info-sidebar {
            width: 30%;
            min-width: 320px;
            max-width: 420px;
            border-left: 1px solid var(--border-color);
            background-color: var(--white);
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow: hidden;
            transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            z-index: 10;
            box-shadow: var(--shadow-light);
        }

        .info-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px;
            background-color: var(--background-light);
            border-bottom: 1px solid var(--border-color);
            min-height: 60px;
        }

        .info-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .close-info {
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .close-info:hover {
            background-color: rgba(0,0,0,0.1);
            color: var(--text-primary);
        }

        .info-content {
            flex: 1;
            overflow-y: auto;
            padding: 0;
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            padding: 32px 24px;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
        }

        .contact-info .profile-pic {
            width: 120px;
            height: 120px;
            border: 4px solid var(--border-color);
        }

        .contact-name {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .contact-status {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .contact-actions {
            display: flex;
            gap: 16px;
            margin-top: 16px;
        }

        .contact-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 12px;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .contact-action:hover {
            background-color: var(--background-light);
        }

        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
        }

        .action-icon.call { background-color: var(--success-color); }
        .action-icon.video { background-color: var(--info-color); }
        .action-icon.search { background-color: var(--warning-color); }

        .action-label {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .section-title {
            font-size: 13px;
            color: var(--text-secondary);
            padding: 16px 24px 8px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .about-text {
            color: var(--text-primary);
            padding: 0 24px 16px;
            line-height: 1.4;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
            margin: 0 24px 24px;
        }

        .media-item {
            aspect-ratio: 1;
            background-color: var(--background-light);
            border-radius: 4px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .media-item:hover {
            transform: scale(1.02);
        }

        /* MOBILE RESPONSIVENESS */
        @media (max-width: 900px) {
            .sidebar, .info-sidebar {
                position: absolute;
                width: 100%;
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .info-sidebar {
                transform: translateX(100%);
            }

            .info-sidebar.active {
                transform: translateX(0);
            }

            .menu-btn {
                display: flex;
            }

            .chat-messages {
                padding: 16px;
            }

            .message {
                max-width: 85%;
            }
        }

        /* UTILITY CLASSES */
        .hidden {
            display: none !important;
        }

        .show {
            display: block !important;
        }

        .flex {
            display: flex !important;
        }

        .online-indicator {
            width: 12px;
            height: 12px;
            background-color: var(--success-color);
            border-radius: 50%;
            border: 2px solid var(--white);
            position: absolute;
            bottom: 0;
            right: 0;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.1);
            z-index: 2;
        }

        .notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background-color: var(--error-color);
            color: white;
            border-radius: 50%;
            min-width: 16px;
            height: 16px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            border: 2px solid var(--white);
        }

        /* MODAL STYLES */
        .modal {
            position: fixed;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-heavy);
            z-index: 1000;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(2px);
            z-index: 999;
        }

        #newChatModal {
            width: 400px;
            max-width: 90vw;
            left: 50%;
            top: 15%;
            transform: translateX(-50%);
            min-height: 300px;
        }

        .modal-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--border-color);
            position: relative;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            color: var(--text-primary);
            font-weight: 600;
        }

        .close-modal, #closeModalBtn {
            position: absolute;
            top: 16px;
            right: 20px;
            background: none;
            border: none;
            font-size: 20px;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .close-modal:hover, #closeModalBtn:hover {
            background-color: var(--background-light);
            color: var(--text-primary);
        }

        .modal-body {
            padding: 16px 24px 24px;
        }

        #modalSearchInput {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            margin-bottom: 16px;
            transition: border-color 0.2s;
        }

        #modalSearchInput:focus {
            border-color: var(--primary-color);
        }

        #newChatContacts {
            max-height: 300px;
            overflow-y: auto;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            cursor: pointer;
            border-radius: 8px;
            transition: background-color 0.2s;
            margin: 0 -8px;
            padding: 12px 8px;
        }

        .contact-item:hover {
            background-color: var(--background-light);
        }

        .contact-item img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border-color);
        }

        .contact-item-info h4 {
            margin: 0 0 2px 0;
            font-size: 15px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .contact-item-info p {
            margin: 0;
            font-size: 13px;
            color: var(--text-secondary);
        }

        /* Status Menu Modal */
        .status-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            cursor: pointer;
            border-radius: 8px;
            transition: background-color 0.2s;
            margin: 0 -8px;
            padding: 12px 8px;
        }

        .status-option:hover {
            background-color: var(--background-light);
        }

        .status-option i {
            width: 20px;
            text-align: center;
        }

        .status-option i.online { color: var(--success-color); }
        .status-option i.away { color: var(--warning-color); }
        .status-option i.offline { color: var(--text-secondary); }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .slide-up {
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Loading States */
        .loading {
            position: relative;
            opacity: 0.6;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 16px;
            height: 16px;
            border: 2px solid var(--border-color);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            transform: translate(-50%, -50%);
        }

        /* File input styling */
        .file-input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0,0,0,0);
            white-space: nowrap;
            border: 0;
        }

        /* Toast notifications */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--text-primary);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: var(--shadow-heavy);
            z-index: 1001;
            animation: slideUp 0.3s ease-out;
        }

        .toast.success { background: var(--success-color); }
        .toast.error { background: var(--error-color); }
        .toast.warning { background: var(--warning-color); }
        
        /* Stories Viewer Modal */
        .stories-viewer-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #000;
            z-index: 10000;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .stories-viewer-content {
            position: relative;
            width: 100%;
            height: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow: hidden;
        }
        
        .stories-progress-container {
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            padding: 0 16px;
            z-index: 100;
        }
        
        .story-progress-bars {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        
        .progress-bar-container {
            flex: 1;
            height: 2px;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 2px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: #fff;
            border-radius: 2px;
            transition: width 0.1s linear;
        }
        
        .story-content-container {
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #000;
        }
        
        .story-image, .story-video {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .story-header {
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            padding: 0 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid #fff;
        }
        
        .username {
            color: #fff;
            font-weight: 600;
            font-size: 14px;
        }
        
        .time-ago {
            color: rgba(255, 255, 255, 0.8);
            font-size: 12px;
        }
        
        .close-stories-btn {
            background: rgba(0, 0, 0, 0.4);
            border: none;
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
        }
        
        .stories-navigation {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            z-index: 90;
        }
        
        .nav-left, .nav-right {
            flex: 1;
            height: 100%;
            cursor: pointer;
        }
        
        .nav-left {
            background: linear-gradient(to right, rgba(0,0,0,0.3), transparent);
        }
        
        .nav-right {
            background: linear-gradient(to left, rgba(0,0,0,0.3), transparent);
        }
        
        .user-avatars-sidebar {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            gap: 16px;
            z-index: 100;
        }
        
        .user-avatar-item {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.4);
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .user-avatar-item.active {
            border-color: #fff;
            transform: scale(1.2);
        }
        
        .user-avatar-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Message reactions */
        .message-reactions {
            display: flex;
            gap: 2px;
            margin-top: 4px;
            flex-wrap: wrap;
        }

        .reaction {
            display: flex;
            align-items: center;
            gap: 2px;
            background: rgba(0,0,0,0.1);
            border-radius: 12px;
            padding: 2px 6px;
            font-size: 11px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .reaction:hover {
            background: rgba(0,0,0,0.15);
        }

        .reaction.active {
            background: var(--primary-light);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .message-input-container {
                padding: 8px 12px;
                gap: 8px;
            }

            .send-btn {
                width: 42px;
                height: 42px;
                font-size: 16px;
            }

            .emoji-picker {
                width: 280px;
                height: 280px;
            }

            .attachment-menu {
                min-width: 180px;
            }
        }
    .attachment-menu.show {
        display: block !important;
    }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- LEFT SIDEBAR - CONTACTS LIST -->
        <div class="sidebar" id="contactsSidebar">
            <!-- Sidebar Header -->
            <div class="header">
                <div class="user-profile" id="userProfileDropdown">
                    <div class="profile-pic-container">
                        <img src="assets/uploads/profiles/<?php echo htmlspecialchars(!empty($user['profile_pic']) ? $user['profile_pic'] : 'default.png'); ?>" 
                             class="profile-pic" 
                             alt="Profile" 
                             id="userProfilePic">
                        <div class="<?php echo $user['status'] === 'online' ? 'online-indicator' : 'hidden'; ?>"></div>
                    </div>
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user['username']); ?></div>
                        <div style="font-size: 12px; color: var(--text-secondary);">
                            <?php echo ucfirst($user['status']); ?>
                        </div>
                    </div>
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
                    <input type="text" placeholder="Search conversations..." id="searchInput">
                </div>
            </div>

            <!-- Stories Section -->
            <div class="stories-container">
                <div class="stories-title">Stories</div>
                <div class="stories-list">
                    <div class="story-item add-story" id="addStoryBtn" style="cursor:pointer;">
                        <div class="story-avatar-container" style="position:relative;">
                            <img src="assets/uploads/profiles/<?php echo htmlspecialchars($user['profile_pic']); ?>" class="story-avatar" alt="Add Story">
                            <div style="position:absolute;bottom:0;right:0;background:#2196f3;color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;font-size:16px;">
                                <i class="fas fa-plus"></i>
                            </div>
                        </div>
                        <div class="story-username" style="font-weight:600;">Your Story</div>
                    </div>
                    <input type="file" id="storyFileInput" accept="image/*,video/*" style="display:none;">

                    

                    <div class="story-item" id="viewAllStoriesBtn" style="flex-direction: column; align-items: center; cursor: pointer;">
                        <div class="story-avatar-container">
                            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--story-ring); display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-th-large" style="font-size: 24px; color: white;"></i>
                            </div>
                        </div>
                        <div class="story-username" style="font-weight: 600;">View All</div>
                    </div>
                    
                    <?php if (!empty($stories)): ?>
                        <?php foreach ($stories as $story): ?>
                            <div class="story-item" data-story-id="<?php echo $story['story_id']; ?>">
                                <div class="story-avatar-container">
                                    <img src="assets/uploads/profiles/<?php echo htmlspecialchars($story['profile_pic']); ?>" 
                                         class="story-avatar" 
                                         alt="<?php echo htmlspecialchars($story['username']); ?>">
                                </div>
                                <div class="story-username"><?php echo htmlspecialchars($story['username']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding: 16px; color: var(--text-secondary); text-align: center; font-size: 14px;">
                            No stories available
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chats List -->
            <div class="chats-list" id="chatsList">
                <?php if (!empty($chats)): ?>
                    <?php foreach ($chats as $chat): ?>
                        <?php
                            // Always get the partner's user ID
                            $partner_id = ($chat['sender_id'] == $user_id) ? $chat['receiver_id'] : $chat['sender_id'];
                        ?>
                        <div class="chat-item
                            <?php echo !empty($chat['unread_count']) ? 'unread' : ''; ?>
                            <?php echo !empty($chat['is_pinned']) ? 'pinned' : ''; ?>
                            <?php echo !empty($chat['is_muted']) ? 'muted' : ''; ?>"                             
                            data-chat-id="<?php echo htmlspecialchars($chat['chat_id']); ?>"
                            data-user-id="<?php echo htmlspecialchars($partner_id); ?>"
                            data-username="<?php echo htmlspecialchars($chat['username']); ?>">
                            <div class="profile-pic-container">
                                <img src="assets/uploads/profiles/<?php echo htmlspecialchars($chat['profile_pic']); ?>" 
                                     class="profile-pic" 
                                     alt="<?php echo htmlspecialchars($chat['username']); ?>">
                                <div class="<?php echo $chat['status'] === 'online' ? 'online-indicator' : 'hidden'; ?>"></div>
                            </div>
                            <div class="chat-info">
                                <div class="chat-header">
                                    <div class="chat-name"><?php echo htmlspecialchars($chat['username']); ?></div>
                                    <div class="chat-time"><?php echo formatTime($chat['last_message_time']); ?></div>
                                </div>
                                <div class="chat-preview">
                                    <?php if (isset($chat['last_sender_id']) && $chat['last_sender_id'] == $user_id): ?>
                                        <i class="fas fa-check-double <?php echo $chat['is_read'] ? 'read' : 'delivered'; ?>"></i>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars(truncateMessage($chat['last_message'], 35)); ?></span>
                                </div>
                            </div>
                            <?php if ($chat['unread_count'] > 0): ?>
                                <div class="unread-count"><?php echo $chat['unread_count']; ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 40px 20px; text-align: center; color: var(--text-secondary);">
                        <div style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3 style="margin-bottom: 8px;">No conversations yet</h3>
                        <p>Start a new chat to begin messaging!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MAIN CHAT AREA -->
        <div class="chat-area" id="chatArea">
            <!-- Default View When No Chat Selected -->
            <div class="default-view" id="defaultChatView">
                <div class="logo-container">
                    <svg viewBox="0 0 240 240" width="240" height="240">
                        <defs>
                            <linearGradient id="whatsappGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#25D366;stop-opacity:1" />
                                <stop offset="100%" style="stop-color:#128C7E;stop-opacity:1" />
                            </linearGradient>
                        </defs>
                        <circle cx="120" cy="120" r="118" fill="url(#whatsappGradient)" opacity="0.1"/>
                        <path d="M120 20C64.48 20 20 64.48 20 120c0 18.32 4.9 35.5 13.44 50.3L20 220l51.42-13.14C86.18 215.02 102.64 220 120 220c55.52 0 100-44.48 100-100S175.52 20 120 20zm55.63 144.38c-2.43 6.84-12.08 12.57-19.83 14.18-5.26 1.1-12.14 1.98-35.27-7.56-24.84-10.26-40.98-35.49-42.21-37.12-1.23-1.63-10.06-13.38-10.06-25.52s6.36-18.09 8.61-20.58c2.25-2.49 4.9-3.11 6.53-3.11s3.27 0 4.69.02c1.5.02 3.51-.57 5.48 4.18 2.02 4.88 6.9 16.83 7.51 18.05.61 1.22.61 2.65.12 4.28-.49 1.63-1.22 2.65-2.45 4.08-1.22 1.43-2.57 3.19-3.67 4.28-1.22 1.22-2.49 2.53-1.07 4.97 1.42 2.44 6.31 10.42 13.54 16.87 9.28 8.28 17.11 10.84 19.54 12.06 2.43 1.22 3.84.1 5.26-1.22 1.42-1.32 6.11-7.13 7.73-9.57 1.63-2.44 3.26-2.04 5.48-1.22 2.22.82 14.17 6.68 16.6 7.9 2.43 1.22 4.06 1.83 4.67 2.85.61 1.02.61 5.9-1.83 12.74z" fill="url(#whatsappGradient)"/>
                    </svg>
                </div>
                <h2>AkabixChat Web</h2>
                <p>
                    Send and receive messages without keeping your phone online.<br>
                    Use AkabixChat on up to 4 linked devices and 1 phone at the same time.
                </p>
                <p style="font-size: 14px; color: var(--text-secondary);">
                    <i class="fas fa-shield-alt" style="margin-right: 8px;"></i>
                    Your personal messages are end-to-end encrypted
                </p>
            </div>

            <!-- Active Chat View (Hidden by Default) -->
            <div class="active-chat-view hidden" id="activeChatView">
                <!-- Chat Header -->
                <div class="chat-header">
                    <i class="fas fa-arrow-left menu-btn hidden" id="backToContacts" style="margin-right: 8px; cursor: pointer; padding: 8px;"></i>
                    <div class="profile-pic-container" style="cursor: pointer; position: relative;" id="chatHeaderProfile">
                        <img src="" class="profile-pic" id="activeChatProfilePic">
                        <div class="online-indicator hidden" id="activeChatOnlineIndicator" style="z-index: 2;"></div>
                    </div>
                    <div class="chat-header-info">
                        <div class="chat-title" id="activeChatTitle"></div>
                        <div class="chat-status" id="activeChatStatus"></div>
                    </div>
                    <div class="header-icons">
                        <i class="fas fa-video" data-tooltip="Video Call"></i>
                        <i class="fas fa-phone" data-tooltip="Voice Call"></i>
                        <i class="fas fa-search" data-tooltip="Search"></i>
                        <i class="fas fa-ellipsis-v" id="showContactInfo" data-tooltip="Contact Info"></i>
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
                    <span id="typingText">typing...</span>
                </div>

                <!-- Message Input Container -->
                <div class="message-input-container">
                    <!-- Attachment Menu -->
                    <div class="attachment-menu" id="attachmentMenu">
                        <div class="attachment-option" data-type="photo">
                            <div class="attachment-icon photo"><i class="fas fa-image"></i></div>
                            <div>
                                <div style="font-weight: 600;">Photo</div>
                                <div style="font-size: 12px; color: var(--text-secondary);">Share photos</div>
                            </div>
                        </div>
                        <div class="attachment-option" data-type="camera">
                            <div class="attachment-icon camera"><i class="fas fa-camera"></i></div>
                            <div>
                                <div style="font-weight: 600;">Camera</div>
                                <div style="font-size: 12px; color: var(--text-secondary);">Take photos</div>
                            </div>
                        </div>
                        <div class="attachment-option" data-type="video">
                            <div class="attachment-icon video"><i class="fas fa-video"></i></div>
                            <div>
                                <div style="font-weight: 600;">Video</div>
                                <div style="font-size: 12px; color: var(--text-secondary);">Share videos</div>
                            </div>
                        </div>
                        <div class="attachment-option" data-type="document">
                            <div class="attachment-icon document"><i class="fas fa-file-alt"></i></div>
                            <div>
                                <div style="font-weight: 600;">Document</div>
                                <div style="font-size: 12px; color: var(--text-secondary);">Share files</div>
                            </div>
                        </div>
                        <div class="attachment-option" data-type="audio-record">
                            <div class="attachment-icon audio"><i class="fas fa-microphone"></i></div>
                            <div>
                                <div style="font-weight: 600;">Audio</div>
                                <div style="font-size: 12px; color: var(--text-secondary);">Record voice</div>
                            </div>
                        </div>
                    </div>

                    <!-- Emoji Picker -->
                    <div class="emoji-picker" id="emojiPicker">
                        <div class="emoji-picker-header">
                            <div class="emoji-categories">
                                <div class="emoji-category active" data-category="smileys">😀</div>
                                <div class="emoji-category" data-category="people">👋</div>
                                <div class="emoji-category" data-category="nature">🌸</div>
                                <div class="emoji-category" data-category="food">🍕</div>
                                <div class="emoji-category" data-category="travel">🚗</div>
                                <div class="emoji-category" data-category="activities">⚽</div>
                                <div class="emoji-category" data-category="objects">💡</div>
                                <div class="emoji-category" data-category="symbols">❤️</div>
                                <div class="emoji-category" data-category="flags">🏁</div>
                            </div>
                        </div>
                        <input type="text" class="emoji-search" placeholder="Search emoji..." id="emojiSearch">
                        <div class="emoji-grid" id="emojiGrid">
                            <!-- Emojis will be loaded here -->
                        </div>
                    </div>

                    <div class="input-actions">
                        <i class="fas fa-paperclip attachment-btn" id="attachmentBtn"></i>
                        <i class="fas fa-smile emoji-btn" id="emojiBtn"></i>
                    </div>

                    <div class="message-input-wrapper">
                        <textarea class="message-input" placeholder="Type a message..." id="messageInput" rows="1"></textarea>
                    </div>

                    <div class="input-actions">
                        <button class="send-btn" id="sendMessageBtn">
                            <i class="fas fa-microphone" id="sendIcon"></i>
                        </button>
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
                    <img src="" class="profile-pic" id="infoProfilePic">
                    <div class="contact-name" id="infoContactName"></div>
                    <div class="contact-status" id="infoContactStatus"></div>
                    <div class="contact-actions">
                        <div class="contact-action" id="voiceCallBtn">
                            <div class="action-icon call"><i class="fas fa-phone"></i></div>
                            <div class="action-label">Call</div>
                        </div>
                        <div class="contact-action" id="videoCallBtn">
                            <div class="action-icon video"><i class="fas fa-video"></i></div>
                            <div class="action-label">Video</div>
                        </div>
                        <div class="contact-action" id="searchMessagesBtn">
                            <div class="action-icon search"><i class="fas fa-search"></i></div>
                            <div class="action-label">Search</div>
                        </div>
                    </div>
                </div>

                <div class="section-title">About</div>
                <div class="about-text" id="infoAboutText">
                    Hey there! I am using AkabixChat.
                </div>

                <div class="section-title">Media, links and docs</div>
                <div class="media-grid" id="mediaGrid">
                    <!-- Media items will be loaded here via AJAX -->
                    <div class="media-item">
                        <div class="media-placeholder">
                            <i class="fas fa-image"></i>
                        </div>
                    </div>
                    <div class="media-item">
                        <div class="media-placeholder">
                            <i class="fas fa-video"></i>
                        </div>
                    </div>
                    <div class="media-item">
                        <div class="media-placeholder">
                            <i class="fas fa-file"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STORIES VIEWER MODAL -->
    <div id="storiesViewerModal" class="stories-viewer-modal hidden">
        <div class="stories-viewer-content">
            <div class="stories-progress-container">
                <div class="story-progress-bars" id="storyProgressBars">
                    <!-- Progress bars will be added here dynamically -->
                </div>
            </div>
            <div class="story-content-container" id="storyContentContainer">
                <!-- Story content will be loaded here dynamically -->
            </div>
            <div class="story-header">
                <div class="user-info">
                    <img src="" alt="User" class="user-avatar" id="storyUserAvatar">
                    <span class="username" id="storyUsername"></span>
                    <span class="time-ago" id="storyTimeAgo"></span>
                </div>
                <button class="close-stories-btn" id="closeStoriesBtn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="stories-navigation">
                <div class="nav-left" id="navLeft"></div>
                <div class="nav-right" id="navRight"></div>
            </div>
            <div class="user-avatars-sidebar" id="userAvatarsSidebar">
                <!-- User avatars will be added here dynamically -->
            </div>
        </div>
    </div>

    <!-- MODALS AND OVERLAYS -->
    <div class="modal-overlay hidden" id="modalOverlay"></div>

    <!-- Status Menu Modal -->
    <div class="modal hidden" id="statusMenuModal" style="width: 280px; top: 80px; left: 50px;">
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
    <div class="modal hidden" id="newChatModal">
        <div class="modal-header">
            <h3>New Chat</h3>
            <button id="closeModalBtn">&times;</button>
        </div>
        <div class="modal-body">
            <input type="text" id="modalSearchInput" placeholder="Search contacts...">
            <div id="newChatContacts">Loading contacts...</div>
        </div>
    </div>

    <!-- Recording Overlay -->
    <div class="recording-overlay hidden" id="recordingOverlay">
        <div class="recording-modal">
            <div class="recording-timer" id="recordingTimer">00:00</div>
            <video class="recording-preview hidden" id="videoPreview" muted autoplay></video>
            <div class="recording-controls">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 12px; height: 12px; background: red; border-radius: 50%; animation: pulse 1s infinite;"></div>
                    <span id="recordingStatus">Recording...</span>
                </div>
            </div>
            <div class="recording-actions">
                <button class="btn btn-secondary" id="cancelRecording">Cancel</button>
                <button class="btn btn-danger" id="stopRecording">
                    <i class="fas fa-stop"></i> Stop
                </button>
            </div>
        </div>
    </div>

    <!-- More Menu Modal -->
    <div class="modal hidden" id="moreMenuModal" style="width: 300px; top: 80px; right: 50px;">
        <div class="modal-header">
            <h3>More Options</h3>
            <i class="fas fa-times close-modal" data-modal="moreMenuModal"></i>
        </div>
        <div class="modal-body">
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <button class="btn btn-secondary" style="justify-content: flex-start;">
                    <i class="fas fa-cog" style="margin-right: 8px;"></i> Settings
                </button>
                <button class="btn btn-secondary" style="justify-content: flex-start;">
                    <i class="fas fa-user-plus" style="margin-right: 8px;"></i> Invite Friends
                </button>
                <button class="btn btn-secondary" style="justify-content: flex-start;">
                    <i class="fas fa-question-circle" style="margin-right: 8px;"></i> Help
                </button>
                <button class="btn btn-secondary" style="justify-content: flex-start;">
                    <i class="fas fa-sign-out-alt" style="margin-right: 8px;"></i> Logout
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden file input for attachments -->
    <input type="file" id="fileInput" class="file-input" multiple>

    <!-- JavaScript Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
        // Global variables
        let currentChatId = null;
        let currentUserId = null;
        let currentUsername = null;
        let isRecording = false;
        let mediaRecorder = null;
        let recordingStream = null;
        let recordingType = null;
        let recordingStartTime = null;
        let recordingTimer = null;
        let lastMessageId = 0;
        let typingTimeout = null;
        let isTyping = false;

        // Emoji data
        const emojiCategories = {
            smileys: ['😀', '😃', '😄', '😁', '😆', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃', '😉', '😌', '😍', '🥰', '😘', '😗', '😙', '😚', '😋', '😛', '😝', '😜', '🤪', '🤨', '🧐', '🤓', '😎', '🤩', '🥳'],
            people: ['👋', '🤚', '🖐️', '✋', '🖖', '👌', '🤏', '✌️', '🤞', '🤟', '🤘', '🤙', '👈', '👉', '👆', '🖕', '👇', '☝️', '👍', '👎', '👊', '✊', '🤛', '🤜', '👏', '🙌', '👐', '🤲', '🤝', '🙏'],
            nature: ['🌸', '💮', '🏵️', '🌹', '🥀', '🌺', '🌻', '🌼', '🌷', '🌱', '🌲', '🌳', '🌴', '🌵', '🌶️', '🍄', '🌰', '🌍', '🌎', '🌏', '🌕', '🌖', '🌗', '🌘', '🌑', '🌒', '🌓', '🌔', '🌙', '🌛'],
            food: ['🍕', '🍔', '🍟', '🌭', '🥪', '🌮', '🌯', '🥗', '🥘', '🍝', '🍜', '🍲', '🍛', '🍣', '🍱', '🥟', '🍤', '🍙', '🍚', '🍘', '🍥', '🥠', '🥮', '🍢', '🍡', '🍧', '🍨', '🍦', '🥧', '🧁'],
            travel: ['🚗', '🚕', '🚙', '🚌', '🚎', '🏎️', '🚓', '🚑', '🚒', '🚐', '🚚', '🚛', '🚜', '🛴', '🚲', '🛵', '🏍️', '✈️', '🛫', '🛬', '🛩️', '💺', '🚁', '🚟', '🚠', '🚡', '🛰️', '🚀', '🛸', '🚂'],
            activities: ['⚽', '🏀', '🏈', '⚾', '🥎', '🎾', '🏐', '🏉', '🥏', '🎱', '🪀', '🏓', '🏸', '🏒', '🏑', '🥍', '🏏', '🥅', '⛳', '🪁', '🏹', '🎣', '🤿', '🥊', '🥋', '🎽', '🛹', '🛼', '🏆', '🥇'],
            objects: ['💡', '🔦', '🏮', '🪔', '📱', '💻', '🖥️', '🖨️', '⌨️', '🖱️', '🖲️', '💾', '💿', '📀', '📼', '📷', '📸', '📹', '🎥', '📽️', '🎞️', '📞', '☎️', '📟', '📠', '📺', '📻', '🎙️', '🎚️', '🎛️'],
            symbols: ['❤️', '🧡', '💛', '💚', '💙', '💜', '🖤', '🤍', '🤎', '💔', '❣️', '💕', '💞', '💓', '💗', '💖', '💘', '💝', '💟', '☮️', '✝️', '☪️', '🕉️', '☸️', '✡️', '🔯', '🕎', '☯️', '☦️', '🛐'],
            flags: ['🏁', '🚩', '🎌', '🏴', '🏳️', '🏳️‍🌈', '🏳️‍⚧️', '🏴‍☠️', '🇦🇨', '🇦🇩', '🇦🇪', '🇦🇫', '🇦🇬', '🇦🇮', '🇦🇱', '🇦🇲', '🇦🇴', '🇦🇶', '🇦🇷', '🇦🇸', '🇦🇹', '🇦🇺', '🇦🇼', '🇦🇽', '🇦🇿', '🇧🇦', '🇧🇧', '🇧🇩', '🇧🇪', '🇧🇫']
        };

        // Document Ready
        $(document).ready(function() {
            initializeApp();
            initializeEmojiPicker();
            initializeEventListeners();
            initializeRealTimeUpdates();
        });

        // Initialize the application
        function initializeApp() {
            // Show mobile menu button on small screens
            if (window.innerWidth <= 900) {
                $('.menu-btn').removeClass('hidden');
            }

            // Auto-resize message input
            autoResizeTextarea();
            
            // Load initial data
            loadSuggestedContacts();
        }

        // Initialize emoji picker
        function initializeEmojiPicker() {
            const emojiGrid = $('#emojiGrid');
            const currentCategory = 'smileys';
            
            // Load default emoji category
            loadEmojiCategory('smileys');
            
            // Category click handlers
            $('.emoji-category').off('click').on('click', function() {
                $('.emoji-category').removeClass('active');
                $(this).addClass('active');
                const category = $(this).data('category');
                loadEmojiCategory(category);
            });

            
            // Emoji search
            $('#emojiSearch').off('input').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                if (searchTerm) {
                    searchEmojis(searchTerm);
                } else {
                    loadEmojiCategory($('.emoji-category.active').data('category'));
                }
            });
        }

        // Load emoji category
        function loadEmojiCategory(category) {
            const emojiGrid = $('#emojiGrid');
            emojiGrid.empty();

            if (emojiCategories[category]) {
                emojiCategories[category].forEach(emoji => {
                    const emojiItem = $('<div class="emoji-item">' + emoji + '</div>');
                    emojiItem.on('click', function() {
                        insertEmojiToInput(emoji);
                    });
                    emojiGrid.append(emojiItem);
                });
            }
        }

        // Search emojis
        function searchEmojis(searchTerm) {
            const emojiGrid = $('#emojiGrid');
            emojiGrid.empty();
            
            Object.values(emojiCategories).flat().forEach(emoji => {
                // Simple emoji search by including common terms
                if (emoji.includes(searchTerm) || 
                    (searchTerm.includes('heart') && emoji.includes('❤')) ||
                    (searchTerm.includes('smile') && emoji.includes('😀')) ||
                    (searchTerm.includes('laugh') && emoji.includes('😂'))) {
                    const emojiItem = $('<div class="emoji-item">' + emoji + '</div>');
                    emojiItem.on('click', function() {
                        insertEmoji(emoji);
                    });
                    emojiGrid.append(emojiItem);
                }
            });
        }

        // Insert emoji into message input
        function insertEmoji(emoji) {
            const $input = $('#messageInput');
            const input = $input[0];
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const text = input.value;
            input.value = text.slice(0, start) + emoji + text.slice(end);
            input.selectionStart = input.selectionEnd = start + emoji.length;
            $input.focus();
            updateSendButtonState();
            autoResizeTextarea();
            $('#emojiPicker').removeClass('show');
        
            // Update send button state
           
            updateSendButtonState();
            autoResizeTextarea();
        }

        // Initialize event listeners
        function initializeEventListeners() {
            // Add story button click handler
            $('#addStoryBtn').on('click', function() {
                addStory();
            });

            // Back to contacts button
            $('#backToContacts').on('click', function() {
                $('#activeChatView').addClass('hidden');
                $('#defaultChatView').removeClass('hidden');
                currentChatId = null;
                currentUserId = null;
                $('.chat-item').removeClass('active');
                
                if (window.innerWidth <= 900) {
                    $('#contactsSidebar').addClass('active');
                }
            });

            // Show contact info
            $('#showContactInfo, #chatHeaderProfile').on('click', function() {
                $('#infoSidebar').toggleClass('active');
            });

            // Close info sidebar
            $('#closeInfoSidebar').on('click', function() {
                $('#infoSidebar').removeClass('active');
            });

        // Chat item click handler
        $(document).on('click', '.chat-item', function() {
            const userId = <?php echo $user_id; ?>; // your own user ID
            const partnerId = $(this).data('user-id'); // the other user's ID
            const username = $(this).data('username');
            loadChat(userId, partnerId, username);
            $('#defaultChatView').addClass('hidden');
            $('#activeChatView').removeClass('hidden');
            // Set global variables for sending messages
            currentUserId = userId;
            currentPartnerId = partnerId;
            currentUsername = username;
        });

        // Story item click handler
        $(document).on('click', '.story-item', function() {
            const storyId = $(this).data('story-id');
            if (!storyId) return; // Ignore "Add Story" and "View All" buttons
            // Open the stories viewer modal and show this story
            $('#storiesViewerModal').removeClass('hidden');
            $('#modalOverlay').removeClass('hidden');
            $('#storyContentContainer').html('<div style="color:white;text-align:center;padding:40px;">Loading story...</div>');
            $.get('stories/get_story.php', { story_id: storyId }, function(response) {
                try {
                    const data = JSON.parse(response);
                    if (data.success && data.story) {
                        // Use your displayStory logic
                        displayStory(data.story, {
                            username: data.story.username,
                            profile_pic: data.story.profile_pic
                        });
                    } else {
                        $('#storyContentContainer').html('<div style="color:white;text-align:center;padding:40px;">Story not found</div>');
                    }
                } catch (e) {
                    $('#storyContentContainer').html('<div style="color:white;text-align:center;padding:40px;">Error loading story</div>');
                }
            }).fail(function() {
                $('#storyContentContainer').html('<div style="color:white;text-align:center;padding:40px;">Failed to load story</div>');
            });
        });
            
            // View All Stories button click handler
            $('#viewAllStoriesBtn').on('click', function() {
                viewAllStories();
            });

            // Message input handlers
            $('#messageInput').on('input', function() {
                updateSendButtonState();
                autoResizeTextarea();
                handleTypingIndicator();
            });

            $('#messageInput').on('keypress', function(e) {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });

            // Send button click handler
            $('#sendMessageBtn').on('click', function() {
                const message = $('#messageInput').val().trim();
                if (message) {
                    sendMessage();
                } else {
                    // Start voice recording
                    startRecording('audio');
                }
            });

            // File attachment icon click
            $('#attachmentBtn').on('click', function(e) {
                e.stopPropagation();
                $('#attachmentMenu').toggleClass('show');
                $('#emojiPicker').removeClass('show');
            });

            // Emoji icon click
            $('#emojiBtn').on('click', function(e) {
                 e.stopPropagation();
                $('#emojiPicker').toggleClass('show');
                $('#attachmentMenu').removeClass('show');
            });

            // Attachment menu options
            $(document).on('click', '.attachment-option', function() {
                const type = $(this).data('type');
                handleAttachment(type);
                $('#attachmentMenu').addClass('hidden');
            });

            // Status menu
            $('#statusMenuBtn').on('click', function(e) {
                e.stopPropagation();
                const rect = this.getBoundingClientRect();
                $('#statusMenuModal').css({
                    'top': rect.bottom + 10 + 'px',
                    'left': rect.left + 'px'
                }).removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
            });

            // New chat button
            $('#newChatBtn').on('click', function(e) {
                e.stopPropagation();
                $('#newChatModal').removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
                loadSuggestedContacts();
            });

            // More menu button
            $('#moreMenuBtn').on('click', function(e) {
                e.stopPropagation();
                const rect = this.getBoundingClientRect();
                $('#moreMenuModal').css({
                    'top': rect.bottom + 10 + 'px',
                    'right': (window.innerWidth - rect.right) + 'px'
                }).removeClass('hidden');
                $('#modalOverlay').removeClass('hidden');
            });

            // Close modal handlers
            $('.close-modal, #closeModalBtn').on('click', function() {
                $('.modal').addClass('hidden');
                $('#modalOverlay').addClass('hidden');
            });

            $('#modalOverlay').on('click', function() {
                $('.modal').addClass('hidden');
                $('#attachmentMenu').addClass('hidden');
                $('#emojiPicker').addClass('hidden');
                $(this).addClass('hidden');
            });

            // Status selection
            $('.status-option').on('click', function() {
                const status = $(this).data('status');
                updateUserStatus(status);
                $('.modal').addClass('hidden');
                $('#modalOverlay').addClass('hidden');
            });

            // Search functionality
            $('#searchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                filterChats(searchTerm);
            });

            $('#modalSearchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                filterContacts(searchTerm);
            });

            // Contact item click in modal
            $(document).on('click', '.contact-item', function() {
                const userId = $(this).data('user-id');
                const username = $(this).data('username');
                startNewChat(userId, username);
            });

            // Recording controls
            $('#cancelRecording').on('click', function() {
                cancelRecording();
            });

            $('#stopRecording').on('click', function() {
                stopRecording();
            });

            // Hide menus when clicking elsewhere
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#attachmentBtn, #attachmentMenu').length) {
                    $('#attachmentMenu').removeClass('show');
                }
                if (!$(e.target).closest('#emojiBtn, #emojiPicker').length) {
                    $('#emojiPicker').removeClass('show');
                }
            });

            // File input change
            $('#fileInput').on('change', function() {
                handleFileUpload(this.files);
            });

            // Window resize handler
            $(window).on('resize', function() {
                if (window.innerWidth <= 900) {
                    $('.menu-btn').removeClass('hidden');
                } else {
                    $('.menu-btn').addClass('hidden');
                    $('#contactsSidebar').removeClass('active');
                    $('#infoSidebar').removeClass('active');
                }
            });
        }

        // Auto resize textarea
        function autoResizeTextarea() {
            const textarea = $('#messageInput')[0];
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
        }

        // Update send button state
        function updateSendButtonState() {
            const message = $('#messageInput').val().trim();
            const sendIcon = $('#sendIcon');
            
            if (message) {
                sendIcon.removeClass('fa-microphone').addClass('fa-paper-plane');
                $('#sendMessageBtn').removeClass('disabled');
            } else {
                sendIcon.removeClass('fa-paper-plane').addClass('fa-microphone');
                $('#sendMessageBtn').removeClass('disabled');
            }
        }

        // Handle typing indicator
        function handleTypingIndicator() {
            if (!currentUserId || !currentPartnerId) return;
            
            if (!isTyping) {
                isTyping = true;
                // Send typing status to server
                $.post('includes/update_typing_status.php', {
                    user_id: currentUserId,
                    partner_id: currentPartnerId,
                    is_typing: true
                });
            }
            
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => {
                isTyping = false;
                // Send not typing status to server
                $.post('includes/update_typing_status.php', {
                    user_id: currentUserId,
                    partner_id: currentPartnerId,
                    is_typing: false
                });
            }, 1000);
        }

        // Filter chats
        function filterChats(searchTerm) {
            $('.chat-item').each(function() {
                const username = $(this).data('username').toLowerCase();
                if (username.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }

        // Filter contacts
        function filterContacts(searchTerm) {
            $('.contact-item').each(function() {
                const username = $(this).text().toLowerCase();
                if (username.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }

        // Load chat data
        function loadChat(userId, partnerId, username) {
            currentUserId = userId;
            currentPartnerId = partnerId;
            currentUsername = username;
            
            // Set currentChatId by finding the chat item
            const chatItem = $(`.chat-item[data-user-id="${partnerId}"]`);
            if (chatItem.length) {
                currentChatId = chatItem.data('chat-id');
            }

            $('#chatMessages').html('<div class="loading" style="text-align: center; padding: 40px;">Loading messages...</div>');

            $.ajax({
                url: 'includes/load_chat.php',
                type: 'POST',
                data: {
                    user_id: userId,
                    partner_id: partnerId
                },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        $('#chatMessages').empty();
                        if (data.success) {
                            // Update chat header
                            $('#activeChatProfilePic').attr('src', 'assets/uploads/profiles/' + data.profile_pic);
                            $('#activeChatTitle').text(data.username);
                            $('#activeChatStatus').text(data.status === 'online' ? 'online' : 'last seen ' + formatLastSeen(data.last_seen));
                            if (data.status === 'online') {
                                $('#activeChatOnlineIndicator').removeClass('hidden');
                                $('#activeChatStatus').addClass('online');
                            } else {
                                $('#activeChatOnlineIndicator').addClass('hidden');
                                $('#activeChatStatus').removeClass('online');
                            }
                            // Update info sidebar
                            $('#infoProfilePic').attr('src', 'assets/uploads/profiles/' + data.profile_pic);
                            $('#infoContactName').text(data.username);
                            $('#infoContactStatus').text(data.status === 'online' ? 'online' : 'last seen ' + formatLastSeen(data.last_seen));
                            $('#infoAboutText').text(data.about || 'Hey there! I am using AkabixChat.');
                            // Load messages
                            if (data.messages && data.messages.length > 0) {
                                data.messages.forEach(message => {
                                    appendMessage(message);
                                });
                                scrollToBottom();
                                lastMessageId = Math.max(...data.messages.map(m => parseInt(m.message_id)));
                            } else {
                                $('#chatMessages').html('<div style="text-align: center; padding: 40px; color: var(--text-secondary);">No messages yet. Start the conversation!</div>');
                            }
                        } else {
                            // Show specific error message from server
                            const errorMessage = data.message || 'Failed to load messages.';
                            $('#chatMessages').html('<div style="text-align: center; padding: 40px; color: var(--text-secondary);">' + errorMessage + '</div>');
                            // Log the error for debugging
                            console.error('Chat load error:', errorMessage);
                        }
                    } catch (e) {
                        $('#chatMessages').html('<div style="text-align: center; padding: 40px; color: var(--text-secondary);">Error loading chat. Please try again.</div>');
                    }
                },
                error: function() {
                    $('#chatMessages').html('<div style="text-align: center; padding: 40px; color: var(--text-secondary);">Failed to load messages. Please check your connection and try again.</div>');
                }
            });
        }

        // Append message to chat
        function appendMessage(message) {
            const messageClass = message.sender_id == <?php echo $user_id; ?> ? 'sent' : 'received';
            const messageTime = formatMessageTime(message.created_at);
            const userName = message.sender_id == <?php echo $user_id; ?> ? 'You' : currentUsername;
            
            let messageContent = '';
            
            // Handle different message types
            switch (message.message_type) {
                case 'text':
                    messageContent = `<div class="message-content">${escapeHtml(message.message)}</div>`;
                    break;
                case 'image':
                    messageContent = `
                        <img src="assets/uploads/chats/${message.file_url}" 
                             class="message-image" 
                             alt="Image" 
                             onclick="openMediaViewer('${message.file_url}', 'image')"
                             loading="lazy">
                        ${message.message ? `<div class="message-content">${escapeHtml(message.message)}</div>` : ''}
                    `;
                    break;
                case 'video':
                    messageContent = `
                        <video class="message-video" controls onclick="openMediaViewer('${message.file_url}', 'video')">
                            <source src="assets/uploads/chats/${message.file_url}" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                        ${message.message ? `<div class="message-content">${escapeHtml(message.message)}</div>` : ''}
                    `;
                    break;
                case 'audio':
                case 'voice':
                    messageContent = `
                        <div class="message-audio">
                            <button class="audio-play-btn" onclick="toggleAudio('${message.file_url}')">
                                <i class="fas fa-play"></i>
                            </button>
                            <audio src="assets/uploads/chats/${message.file_url}" style="display: none;"></audio>
                            <span class="audio-duration">${message.duration || '0:00'}</span>
                        </div>
                        ${message.message ? `<div class="message-content">${escapeHtml(message.message)}</div>` : ''}
                    `;
                    break;
                case 'document':
                    const fileExtension = message.file_url.split('.').pop().toLowerCase();
                    const fileIcon = getFileIcon(fileExtension);
                    messageContent = `
                        <div class="message-document" onclick="downloadFile('${message.file_url}', '${message.file_name || 'document'}')">
                            <div class="document-icon">
                                <i class="fas ${fileIcon}"></i>
                            </div>
                            <div class="document-info">
                                <h4>${message.file_name || 'Document'}</h4>
                                <div class="document-size">${formatFileSize(message.file_size || 0)}</div>
                            </div>
                        </div>
                        ${message.message ? `<div class="message-content">${escapeHtml(message.message)}</div>` : ''}
                    `;
                    break;
            }
            
            // Message status for sent messages
            let statusIcon = '';
            if (messageClass === 'sent') {
                switch (message.status) {
                    case 'sending':
                        statusIcon = '<i class="fas fa-clock sending"></i>';
                        break;
                    case 'sent':
                        statusIcon = '<i class="fas fa-check"></i>';
                        break;
                    case 'delivered':
                        statusIcon = '<i class="fas fa-check-double delivered"></i>';
                        break;
                    case 'read':
                        statusIcon = '<i class="fas fa-check-double read"></i>';
                        break;
                }
            }
            
            const messageHtml = `
                <div class="message ${messageClass} fade-in" data-message-id="${message.message_id || 'temp'}">
                    ${messageContent}
                    <div class="message-meta">
                        <span class="message-time">${messageTime}</span>
                        ${messageClass === 'sent' ? `<span class="message-status">${statusIcon}</span>` : ''}
                    </div>
                </div>
            `;
            
            $('#chatMessages').append(messageHtml);
            scrollToBottom();
        }

        // Send message
        function sendMessage() {
            const message = $('#messageInput').val().trim();
            if (!message || !currentUserId || !currentPartnerId) return;

            // Create temporary message
            const tempMessage = {
                message_id: 'temp_' + Date.now(),
                sender_id: <?php echo $user_id; ?>,
                receiver_id: currentPartnerId,
                message: message,
                message_type: 'text',
                created_at: new Date().toISOString(),
                status: 'sending'
            };

            appendMessage(tempMessage);

            $('#messageInput').val('');
            autoResizeTextarea();
            updateSendButtonState();

            $.ajax({
                url: 'includes/send_messages.php',
                type: 'POST',
                data: {
                    receiver_id: currentPartnerId,
                    message: message,
                    message_type: 'text'
                },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            // Remove temp message and append real one
                            $(`.message[data-message-id="${tempMessage.message_id}"]`).remove();
                            appendMessage(data.message);
                        } else {
                            showToast(data.message || 'Failed to send message', 'error');
                            $(`.message[data-message-id="${tempMessage.message_id}"]`).remove();
                        }
                    } catch (e) {
                        showToast('Failed to send message', 'error');
                        $(`.message[data-message-id="${tempMessage.message_id}"]`).remove();
                    }
                },
                error: function() {
                    showToast('Failed to send message', 'error');
                    $(`.message[data-message-id="${tempMessage.message_id}"]`).remove();
                }
            });
        }

        // Handle attachments
        function handleAttachment(type) {
            switch (type) {
                case 'photo':
                    $('#fileInput').attr('accept', 'image/*').click();
                    break;
                case 'video':
                    $('#fileInput').attr('accept', 'video/*').click();
                    break;
                case 'document':
                    $('#fileInput').attr('accept', '.pdf,.doc,.docx,.txt,.xls,.xlsx,.ppt,.pptx').click();
                    break;
                case 'camera':
                    startRecording('video');
                    break;
                case 'audio-record':
                    startRecording('audio');
                    break;
            }
        }

        // Handle file upload
        function handleFileUpload(files) {
            if (!files.length || !currentPartnerId) return;
            
            Array.from(files).forEach(file => {
                uploadFile(file);
            });
        }

        // Upload file
        function uploadFile(file) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('receiver_id', currentPartnerId);
            
            // Determine message type
            let messageType = 'document';
            if (file.type.startsWith('image/')) messageType = 'image';
            else if (file.type.startsWith('video/')) messageType = 'video';
            else if (file.type.startsWith('audio/')) messageType = 'audio';
            
            formData.append('message_type', messageType);
            
            // Show upload progress
            showToast('Uploading file...', 'info');
            
            $.ajax({
                url: 'includes/upload_file.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                            try {
                                const data = JSON.parse(response);
                                if (data.success) {
                                    // Add message to UI
                                    appendMessage(data.message);
                                    // Update the chat list item with the new message
                                    if (currentPartnerId && data.message) {
                                        // Find the chat item for this partner and update it
                                        const chatItem = $(`.chat-item[data-user-id="${currentPartnerId}"]`);
                                        if (chatItem.length) {
                                            updateChatListItem(chatItem.data('chat-id'), data.message.message, data.message.created_at);
                                        }
                                    }
                                    showToast('File uploaded successfully', 'success');
                                } else {
                                    showToast(data.message || 'Failed to upload file', 'error');
                                }
                            } catch (e) {
                                showToast('Failed to upload file', 'error');
                            }
                        },
                error: function() {
                    showToast('Failed to upload file', 'error');
                }
            });
        }

        // Start recording
        function startRecording(type) {
            if (isRecording) return;
            
            recordingType = type;
            const constraints = type === 'audio' 
                ? { audio: true }
                : { video: { width: 1280, height: 720 }, audio: true };
            
            navigator.mediaDevices.getUserMedia(constraints)
                .then(stream => {
                    recordingStream = stream;
                    mediaRecorder = new MediaRecorder(stream);
                    
                    const chunks = [];
                    mediaRecorder.ondataavailable = e => chunks.push(e.data);
                    mediaRecorder.onstop = () => {
                        const blob = new Blob(chunks, { 
                            type: type === 'audio' ? 'audio/webm' : 'video/webm' 
                        });
                        uploadRecording(blob, type);
                    };
                    
                    mediaRecorder.start();
                    isRecording = true;
                    recordingStartTime = Date.now();
                    
                    // Show recording UI
                    $('#recordingOverlay').removeClass('hidden');
                    if (type === 'video') {
                        $('#videoPreview').removeClass('hidden')[0].srcObject = stream;
                    }
                    
                    // Start timer
                    recordingTimer = setInterval(updateRecordingTimer, 1000);
                    
                    showToast(`Recording ${type}...`, 'info');
                })
                .catch(err => {
                    console.error('Error accessing media devices:', err);
                    showToast('Unable to access camera/microphone', 'error');
                });
        }

        // Stop recording
        function stopRecording() {
            if (!isRecording || !mediaRecorder) return;
            
            mediaRecorder.stop();
            recordingStream.getTracks().forEach(track => track.stop());
            
            isRecording = false;
            clearInterval(recordingTimer);
            
            $('#recordingOverlay').addClass('hidden');
            $('#videoPreview').addClass('hidden')[0].srcObject = null;
        }

        // Cancel recording
        function cancelRecording() {
            if (!isRecording) return;
            
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
            }
            recordingStream.getTracks().forEach(track => track.stop());
            
            isRecording = false;
            clearInterval(recordingTimer);
            
            $('#recordingOverlay').addClass('hidden');
            $('#videoPreview').addClass('hidden')[0].srcObject = null;
            
            showToast('Recording cancelled', 'info');
        }

        // Update recording timer
        function updateRecordingTimer() {
            const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
            const minutes = Math.floor(elapsed / 60);
            const seconds = elapsed % 60;
            $('#recordingTimer').text(`${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`);
        }

        // Upload recording
        function uploadRecording(blob, type) {
            const formData = new FormData();
            formData.append('file', blob, `recording.${type === 'audio' ? 'webm' : 'webm'}`);
            formData.append('receiver_id', currentPartnerId);
            formData.append('message_type', type === 'audio' ? 'audio' : 'video');

            $.ajax({
                url: 'includes/upload_file.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            appendMessage(data.message);
                            showToast('Recording sent successfully', 'success');
                        } else {
                            showToast(data.message || 'Failed to send recording', 'error');
                        }
                    } catch (e) {
                        showToast('Failed to send recording', 'error');
                    }
                },
                error: function() {
                    showToast('Failed to send recording', 'error');
                }
            });
        }

        // Mark messages as read
        function markMessagesAsRead(userId, partnerId) {
            $.ajax({
                url: 'includes/mark_as_read.php',
                type: 'POST',
                data: { user_id: userId, partner_id: partnerId },
                success: function(response) {
                    // Update UI if needed
                }
            });
        }

        // Update user status
        function updateUserStatus(status) {
            $.ajax({
                url: 'includes/update_status.php',
                type: 'POST',
                data: { status: status },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            // Update UI
                            $('.online-indicator').addClass('hidden');
                            if (status === 'online') {
                                $('#userProfilePic').siblings('.online-indicator').removeClass('hidden');
                            }
                            showToast(`Status updated to ${status}`, 'success');
                        }
                    } catch (e) {
                        showToast('Failed to update status', 'error');
                    }
                },
                error: function() {
                    showToast('Failed to update status', 'error');
                }
            });
        }

        // Load suggested contacts
        function loadSuggestedContacts() {
            $('#newChatContacts').html('<div class="loading">Loading contacts...</div>');
            
            $.ajax({
                url: 'includes/get_suggested_contacts.php',
                type: 'GET',
                success: function(data) {
                    $('#newChatContacts').html(data);
                },
                error: function() {
                    $('#newChatContacts').html('<div style="text-align: center; color: var(--text-secondary); padding: 20px;">Failed to load contacts</div>');
                }
            });
        }

        // Start new chat
        function startNewChat(userId, username) {
            $.post('includes/start_chat.php', { user_id: userId }, function(response) {
                try {
                    const data = JSON.parse(response);
                    if (data.success) {
                        $('.modal').addClass('hidden');
                        $('#modalOverlay').addClass('hidden');
                        
                        loadChat(<?php echo $user_id; ?>, userId, username);
                        $('#defaultChatView').addClass('hidden');
                        $('#activeChatView').removeClass('hidden');
                        
                        showToast('Chat started successfully', 'success');
                    } else {
                        if (data.status === 'blocked') {
                            showToast('You are blocked by this user', 'error');
                        } else if (data.status === 'pending') {
                        } else {
                            showToast(data.message || 'Failed to start chat', 'error');
                        }
                    }
                } catch (e) {
                    showToast('Failed to start chat', 'error');
                }
            }).fail(function() {
                showToast('Failed to start chat', 'error');
            });
        }

        // Initialize real-time updates
        function initializeRealTimeUpdates() {
            // Check for new messages every 3 seconds
            setInterval(checkForNewMessages, 3000);
            
            // Check for online status updates every 10 seconds
            setInterval(checkOnlineStatus, 10000);
            
            // Update chat list every 15 seconds
            setInterval(updateChatList, 15000);
        }

        // Check for new messages
        function checkForNewMessages() {
            if (!currentUserId || !currentPartnerId) return;
                $.ajax({
                    url: 'includes/check_new_messages.php',
                    type: 'POST',
                    data: {
                        user_id: currentUserId,
                        partner_id: currentPartnerId,
                        last_message_id: lastMessageId
                    },
                    success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success && data.messages && data.messages.length > 0) {
                            data.messages.forEach(message => {
                                appendMessage(message);
                                lastMessageId = Math.max(lastMessageId, parseInt(message.message_id));
                            });
                            markMessagesAsRead(currentUserId, currentPartnerId);
                        }
                    } catch (e) {
                        console.error('Error checking new messages:', e);
                    }
                }
            });
        }

        // Check online status
        function checkOnlineStatus() {
            if (!currentUserId) return;
            
            $.ajax({
                url: 'includes/check_online_status.php',
                type: 'POST',
                data: { user_id: currentUserId },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            const statusText = data.status === 'online' ? 'online' : 'last seen ' + formatLastSeen(data.last_seen);
                            $('#activeChatStatus').text(statusText);
                            
                            if (data.status === 'online') {
                                $('#activeChatOnlineIndicator').removeClass('hidden');
                                $('#activeChatStatus').addClass('online');
                            } else {
                                $('#activeChatOnlineIndicator').addClass('hidden');
                                $('#activeChatStatus').removeClass('online');
                            }
                            
                            // Handle typing status
                            if (data.is_typing) {
                                $('#typingIndicator').removeClass('hidden');
                                $('#activeChatStatus').text('typing...').addClass('typing');
                            } else {
                                $('#typingIndicator').addClass('hidden');
                                $('#activeChatStatus').removeClass('typing');
                            }
                        }
                    } catch (e) {
                        console.error('Error checking online status:', e);
                    }
                }
            });
        }

        // Update chat list
        function updateChatList() {
            $.ajax({
                url: 'includes/get_updated_chats.php',
                type: 'GET',
                success: function(data) {
                    try {
                        const chats = JSON.parse(data);
                        if (chats.success && chats.data) {
                            updateChatListUI(chats.data);
                        }
                    } catch (e) {
                        console.error('Error updating chat list:', e);
                    }
                }
            });
        }

        // Update chat list UI
        function updateChatListUI(chats) {
            chats.forEach(chat => {
                const chatItem = $(`.chat-item[data-chat-id="${chat.chat_id}"]`);
                if (chatItem.length) {
                    // Update existing chat
                    chatItem.find('.chat-preview span').text(truncateMessage(chat.last_message, 35));
                    chatItem.find('.chat-time').text(formatTime(chat.last_message_time));
                    
                    if (chat.unread_count > 0) {
                        if (!chatItem.find('.unread-count').length) {
                            chatItem.append(`<div class="unread-count">${chat.unread_count}</div>`);
                        } else {
                            chatItem.find('.unread-count').text(chat.unread_count);
                        }
                        chatItem.addClass('unread');
                    } else {
                        chatItem.find('.unread-count').remove();
                        chatItem.removeClass('unread');
                    }
                }
            });
        }

        // Update chat list item
        function updateChatListItem(chatId, message, time) {
            const chatItem = $(`.chat-item[data-chat-id="${chatId}"]`);
            if (chatItem.length) {
                chatItem.find('.chat-preview span').text(truncateMessage(message, 35));
                chatItem.find('.chat-time').text(formatTime(time));
                
                // Move to top
                chatItem.prependTo('#chatsList');
            }
        }

        // Utility functions
        function formatMessageTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            
            if (date.toDateString() === now.toDateString()) {
                return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } else {
                return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
            }
        }

        function formatTime(timestamp) {
            if (!timestamp) return '';
            
            const date = new Date(timestamp);
            const now = new Date();
            const diffMs = now - date;
            const diffMinutes = Math.floor(diffMs / (1000 * 60));
            const diffHours = Math.floor(diffMinutes / 60);
            const diffDays = Math.floor(diffHours / 24);
            
            if (diffMinutes < 1) return 'now';
            if (diffMinutes < 60) return `${diffMinutes}m`;
            if (diffHours < 24) return `${diffHours}h`;
            if (diffDays < 7) return `${diffDays}d`;
            
            return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
        }

        function formatLastSeen(timestamp) {
            if (!timestamp) return 'some time ago';
            
            const date = new Date(timestamp);
            const now = new Date();
            const diffMs = now - date;
            const diffMinutes = Math.floor(diffMs / (1000 * 60));
            const diffHours = Math.floor(diffMinutes / 60);
            const diffDays = Math.floor(diffHours / 24);
            
            if (diffMinutes < 5) return 'just now';
            if (diffMinutes < 60) return `${diffMinutes} minutes ago`;
            if (diffHours < 24) return `${diffHours} hours ago`;
            if (diffDays < 7) return `${diffDays} days ago`;
            
            return date.toLocaleDateString();
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function getFileIcon(extension) {
            const iconMap = {
                pdf: 'fa-file-pdf',
                doc: 'fa-file-word',
                docx: 'fa-file-word',
                xls: 'fa-file-excel',
                xlsx: 'fa-file-excel',
                ppt: 'fa-file-powerpoint',
                pptx: 'fa-file-powerpoint',
                txt: 'fa-file-alt',
                zip: 'fa-file-archive',
                rar: 'fa-file-archive'
            };
            
            return iconMap[extension] || 'fa-file';
        }

        function truncateMessage(message, length) {
            return message && message.length > length ? message.substring(0, length) + '...' : message || '';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }

        function showToast(message, type = 'info') {
            const toast = $(`<div class="toast ${type}">${message}</div>`);
            $('body').append(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        // Media functions
        function toggleAudio(src) {
            const audio = $(`audio[src*="${src}"]`)[0];
            const button = $(event.target).closest('.audio-play-btn');
            const icon = button.find('i');
            
            if (audio.paused) {
                // Pause all other audio elements
                $('audio').each(function() {
                    this.pause();
                    $(this).siblings('.audio-play-btn').find('i').removeClass('fa-pause').addClass('fa-play');
                });
                
                audio.play();
                icon.removeClass('fa-play').addClass('fa-pause');
            } else {
                audio.pause();
                icon.removeClass('fa-pause').addClass('fa-play');
            }
        }

        function openMediaViewer(src, type) {
            // Implement media viewer modal
            console.log('Opening media viewer for:', src, type);
        }

        function downloadFile(src, filename) {
            const a = document.createElement('a');
            a.href = 'assets/uploads/chats/' + src;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        // View story
        function viewStory(storyId) {
            // Implement story viewer
            console.log('Viewing story:', storyId);
        }
        
        // View all stories
        function viewAllStories() {
            // Show the stories viewer modal
            $('#storiesViewerModal').removeClass('hidden');
            $('#modalOverlay').removeClass('hidden');
            
            // Load all stories
            loadAllStories();
        }
        
        // Load all stories for the viewer
        function loadAllStories() {
            $.ajax({
                url: 'stories/get_all_stories.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            renderStoriesViewer(data.stories);
                        } else {
                            showToast('Failed to load stories', 'error');
                            $('#storiesViewerModal').addClass('hidden');
                            $('#modalOverlay').addClass('hidden');
                        }
                    } catch (e) {
                        showToast('Error loading stories', 'error');
                        $('#storiesViewerModal').addClass('hidden');
                        $('#modalOverlay').addClass('hidden');
                    }
                },
                error: function() {
                    showToast('Failed to load stories', 'error');
                    $('#storiesViewerModal').addClass('hidden');
                    $('#modalOverlay').addClass('hidden');
                }
            });
        }
        
        // Render the stories viewer modal
        function renderStoriesViewer(stories) {
            // Show the stories viewer modal
            if (!stories || stories.length === 0) {
                $('#storyContentContainer').html('<div style="color:white;text-align:center;padding:40px;">No stories available</div>');
                return;
            }
            // Group stories by user
            const users = {};
            stories.forEach(story => {
                if (!users[story.user_id]) {
                    users[story.user_id] = {
                        user_id: story.user_id,
                        username: story.username,
                        profile_pic: story.profile_pic,
                        stories: []
                    };
                }
                users[story.user_id].stories.push(story);
            });
            
            // Create progress bars for each user
            let progressBarHtml = '';
            Object.values(users).forEach(user => {
                const userStories = user.stories;
                if (userStories && userStories.length > 0) {
                    progressBarHtml += `<div class="progress-bar-container" data-user-id="${user.user_id}">`;
                    userStories.forEach((story, index) => {
                        progressBarHtml += `<div class="progress-bar" data-story-id="${story.story_id}" style="width: 0%;"></div>`;
                    });
                    progressBarHtml += '</div>';
                }
            });
            $('#storyProgressBars').html(progressBarHtml);
            
            // Create user avatars sidebar
            let avatarsHtml = '';
            Object.values(users).forEach(user => {
                avatarsHtml += `
                    <div class="user-avatar-item" data-user-id="${user.user_id}">
                        <img src="assets/uploads/profiles/${user.profile_pic}" alt="${user.username}">
                    </div>
                `;
            });
            $('#userAvatarsSidebar').html(avatarsHtml);
            
            // Load first user's first story
            if (Object.keys(users).length > 0) {
                const firstUserId = Object.keys(users)[0];
                loadUserStories(firstUserId, users);
            }
            
            // Add event listeners for the close button
            $('#closeStoriesBtn').off('click').on('click', function() {
                $('#storiesViewerModal').addClass('hidden');
                $('#modalOverlay').addClass('hidden');
            });
            
            // Add event listeners for navigation
            $('#navLeft').off('click').on('click', function() {
                // Navigate to previous story
                navigateStories(-1);
            });
            
            $('#navRight').off('click').on('click', function() {
                // Navigate to next story
                navigateStories(1);
            });
            
            // Add event listeners for user avatars
            $('.user-avatar-item').off('click').on('click', function() {
                const userId = $(this).data('user-id');
                loadUserStories(userId, users);
            });
        }
        
        // Load stories for a specific user
        function loadUserStories(userId, users) {
            const user = users[userId];
            if (!user || !user.stories || user.stories.length === 0) return;
            
            // Load first story of the user
            const firstStory = user.stories[0];
            displayStory(firstStory, user);
        }
        
        // Display a story
        function displayStory(story, user) {
            // Update header information
            $('#storyUserAvatar').attr('src', 'assets/uploads/profiles/' + user.profile_pic);
            $('#storyUsername').text(user.username);
            
            // Format time ago
            const storyTime = new Date(story.created_at);
            const now = new Date();
            const diffMs = now - storyTime;
            const diffMinutes = Math.floor(diffMs / (1000 * 60));
            const diffHours = Math.floor(diffMinutes / 60);
            const diffDays = Math.floor(diffHours / 24);
            
            let timeAgoText = '';
            if (diffMinutes < 1) {
                timeAgoText = 'now';
            } else if (diffMinutes < 60) {
                timeAgoText = `${diffMinutes}m`;
            } else if (diffHours < 24) {
                timeAgoText = `${diffHours}h`;
            } else {
                timeAgoText = `${diffDays}d`;
            }
            
            $('#storyTimeAgo').text(timeAgoText);
            
            // Display story content
            let contentHtml = '';
            if (story.file_type === 'video') {
                contentHtml = `<video src="assets/uploads/chats/${story.file_path}" class="story-video" autoplay muted loop></video>`;
            } else {
                contentHtml = `<img src="assets/uploads/chats/${story.file_path}" class="story-image" alt="Story">`;
            }
            $('#storyContentContainer').html(contentHtml);
        }
        
        // Navigate through stories
        function navigateStories(direction) {
            // This is a simplified version - in a full implementation, you would track current story
            console.log('Navigating stories:', direction);
        }
        
        // Add story functionality
        function addStory() {
            // Create a hidden file input for story upload
            const fileInput = $('<input type="file" accept="image/*,video/*" class="file-input" id="storyFileInput">');
            $('body').append(fileInput);
            
            // Trigger file selection
            fileInput.click();
            
            // Handle file selection
            fileInput.on('change', function() {
                const file = this.files[0];
                if (file) {
                    uploadStory(file);
                }
                // Remove the temporary file input
                fileInput.remove();
            });
        }
        
        // Upload story to server
        function uploadStory(file) {
            const formData = new FormData();
            formData.append('story_file', file);
            formData.append('is_permanent', false); // Stories expire after 24 hours by default
            
            // Show upload progress
            showToast('Uploading story...', 'info');
            
            $.ajax({
                url: 'stories/upload_story.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            showToast('Story uploaded successfully', 'success');
                            // Refresh the stories list
                            refreshStories();
                        } else {
                            showToast(data.message || 'Failed to upload story', 'error');
                        }
                    } catch (e) {
                        showToast('Failed to upload story', 'error');
                    }
                },
                error: function() {
                    showToast('Failed to upload story', 'error');
                }
            });
        }
        
        // Refresh stories list
        function refreshStories() {
            $.ajax({
                url: 'stories/get_active_stories.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success && data.stories) {
                            renderStoriesSidebar(data.stories);
                        }
                    } catch (e) {
                        showToast('Failed to refresh stories', 'error');
                    }
                },
                error: function() {
                    showToast('Failed to refresh stories', 'error');
                }
            });
        }

        // Render stories in sidebar
        function renderStoriesSidebar(stories) {
            const $storiesList = $('.stories-list');
            // Remove all story items except add-story and view-all
            $storiesList.find('.story-item').not('.add-story, #viewAllStoriesBtn').remove();
            if (stories.length === 0) {
                $storiesList.append('<div style="padding: 16px; color: var(--text-secondary); text-align: center; font-size: 14px;">No stories available</div>');
            } else {
                stories.forEach(story => {
                    $storiesList.append(`
                        <div class="story-item" data-story-id="${story.story_id}">
                            <div class="story-avatar-container">
                                <img src="assets/uploads/profiles/${story.profile_pic}" class="story-avatar" alt="${story.username}">
                            </div>
                            <div class="story-username">${story.username}</div>
                        </div>
                    `);
                });
            }
        }

        // Show file picker when Add Story is clicked
        $('#addStoryBtn').on('click', function() {
            $('#storyFileInput').val('');
            $('#storyFileInput').click();
        });

        // Handle file selection and upload
        $('#storyFileInput').on('change', function() {
            const file = this.files[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('story_file', file);

            $.ajax({
                url: 'stories/upload_story.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    showToast('Uploading story...', 'info');
                },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            showToast('Story uploaded!', 'success');
                            loadStories(); // Reload stories after upload
                        } else {
                            showToast(data.message || 'Failed to upload story', 'error');
                        }
                    } catch (e) {
                        showToast('Failed to upload story', 'error');
                    }
                },
                error: function() {
                    showToast('Failed to upload story', 'error');
                }
            });
        });
        // Close stories viewer modal when close button is clicked
        $(document).on('click', '#closeStoriesBtn', function() {
            $('#storiesViewerModal').addClass('hidden');
            $('#modalOverlay').addClass('hidden');
        });

        // Also close when clicking the overlay
        $('#modalOverlay').on('click', function() {
            $('#storiesViewerModal').addClass('hidden');
            $(this).addClass('hidden');
        });
    </script>
</body>
</html>
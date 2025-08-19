<?php
// =============================================
// FILE: group_chat.php
// PURPOSE: Group chat interface with management
// FEATURES:
//   - Group messaging
//   - Member management
//   - Admin controls
//   - Media sharing in groups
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

// 2. GET GROUP ID FROM URL
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
if ($group_id === 0) {
    header("Location: dashboard.php");
    exit();
}

// 3. VERIFY USER IS MEMBER OF THIS GROUP
$stmt = $conn->prepare("
    SELECT 1 FROM group_members 
    WHERE group_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}
$stmt->close();

// 4. GET GROUP DETAILS
$group = getGroupDetails($conn, $group_id);

// 5. GET GROUP MEMBERS
$members = getGroupMembers($conn, $group_id);

// 6. GET GROUP MESSAGES
$messages = getGroupMessages($conn, $group_id);

// 7. GET USER DATA
$user = getUserData($conn, $user_id);

// 8. CHECK IF USER IS ADMIN
$is_admin = isGroupAdmin($conn, $group_id, $user_id);

// 9. UPDATE USER STATUS TO ONLINE
updateUserStatus($conn, $user_id, 'online');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($group['group_name']); ?> | AkabixChat</title>
    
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
            --admin-color: #FF5722;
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

        /* GROUP CHAT CONTAINER */
        .group-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }

        /* GROUP HEADER */
        .group-header {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: var(--white);
            border-bottom: 1px solid var(--border-color);
            gap: 15px;
        }

        .back-button {
            font-size: 20px;
            color: var(--text-primary);
            cursor: pointer;
        }

        .group-pic-container {
            position: relative;
        }

        .group-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .group-info {
            flex: 1;
        }

        .group-name {
            font-weight: 600;
        }

        .group-members {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .header-icons {
            display: flex;
            gap: 20px;
            color: var(--text-secondary);
        }

        .header-icons i {
            cursor: pointer;
            font-size: 20px;
        }

        /* MESSAGES CONTAINER */
        .messages-container {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background-color: #e5ddd5;
            background-image: url('assets/chat-bg-pattern.png');
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 75%;
            padding: 8px 12px;
            border-radius: 8px;
            position: relative;
            word-wrap: break-word;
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

        .message-header {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 5px;
            color: var(--admin-color);
        }

        .message-text {
            margin-bottom: 5px;
        }

        .message-image, .message-video {
            max-width: 100%;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .message-video {
            width: 100%;
            height: auto;
        }

        .message-time {
            font-size: 11px;
            color: var(--text-secondary);
            text-align: right;
        }

        /* MESSAGE INPUT */
        .input-container {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--white);
            gap: 10px;
        }

        .attachment-btn, .emoji-btn, .send-btn {
            font-size: 20px;
            color: var(--text-secondary);
            cursor: pointer;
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
            font-size: 15px;
        }

        .send-btn {
            color: var(--primary-color);
        }

        /* GROUP INFO SIDEBAR */
        .group-sidebar {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 300px;
            background-color: var(--white);
            border-left: 1px solid var(--border-color);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .group-sidebar.active {
            transform: translateX(0);
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background-color: var(--background-light);
            border-bottom: 1px solid var(--border-color);
        }

        .sidebar-title {
            font-size: 16px;
            font-weight: 600;
        }

        .close-sidebar {
            font-size: 20px;
            cursor: pointer;
        }

        .group-details {
            padding: 15px;
            text-align: center;
        }

        .group-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
        }

        .group-name-large {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .created-by {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 14px;
            color: var(--text-secondary);
            margin: 20px 0 10px;
            padding: 0 15px;
            text-transform: uppercase;
        }

        .members-list {
            padding: 0 15px;
        }

        .member-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .member-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
        }

        .member-name {
            flex: 1;
            font-weight: 500;
        }

        .member-role {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .admin-badge {
            background-color: var(--admin-color);
            color: white;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 10px;
            margin-left: 5px;
        }

        .member-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
        }

        /* ADD MEMBERS MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            justify-content: center;
            align-items: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background-color: var(--white);
            border-radius: 10px;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-weight: 600;
        }

        .close-modal {
            font-size: 20px;
            cursor: pointer;
        }

        .modal-body {
            padding: 15px;
        }

        .search-members {
            margin-bottom: 15px;
        }

        .search-input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            font-size: 14px;
            outline: none;
        }

        .contacts-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .contact-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .contact-checkbox {
            margin-right: 10px;
        }

        .contact-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
        }

        .contact-name {
            flex: 1;
        }

        .modal-footer {
            padding: 15px;
            border-top: 1px solid var(--border-color);
            text-align: right;
        }

        .btn {
            padding: 8px 15px;
            border-radius: 20px;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-cancel {
            background-color: var(--background-light);
            color: var(--text-secondary);
            margin-right: 10px;
        }

        /* MEDIA PREVIEW MODAL */
        .media-preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.9);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .media-preview-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }

        .media-preview-content img, .media-preview-content video {
            max-width: 100%;
            max-height: 80vh;
            display: block;
        }

        .close-preview {
            position: absolute;
            top: -40px;
            right: 0;
            color: white;
            font-size: 30px;
            cursor: pointer;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .group-sidebar {
                width: 100%;
            }
            
            .message {
                max-width: 85%;
            }
        }
    </style>
</head>
<body>
    <div class="group-container">
        <!-- GROUP HEADER -->
        <div class="group-header">
            <a href="dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="group-pic-container">
                <img src="assets/uploads/groups/<?php echo htmlspecialchars($group['group_photo']); ?>" 
                     class="group-pic" 
                     alt="<?php echo htmlspecialchars($group['group_name']); ?>">
            </div>
            <div class="group-info" onclick="toggleGroupSidebar()">
                <div class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></div>
                <div class="group-members"><?php echo count($members); ?> members</div>
            </div>
            <div class="header-icons">
                <i class="fas fa-search"></i>
                <i class="fas fa-users" onclick="toggleGroupSidebar()"></i>
            </div>
        </div>

        <!-- MESSAGES CONTAINER -->
        <div class="messages-container" id="messagesContainer">
            <!-- MESSAGES WILL BE DISPLAYED HERE -->
            <?php foreach ($messages as $message): ?>
                <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>" 
                     data-message-id="<?php echo $message['message_id']; ?>">
                    <?php if ($message['sender_id'] != $user_id): ?>
                        <div class="message-header">
                            <?php echo htmlspecialchars($message['username']); ?>
                            <?php if ($message['role'] === 'admin'): ?>
                                <span class="admin-badge">Admin</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($message['message_type'] === 'text'): ?>
                        <div class="message-text"><?php echo htmlspecialchars($message['message']); ?></div>
                    <?php elseif ($message['message_type'] === 'image'): ?>
                        <img src="assets/uploads/groups/<?php echo htmlspecialchars($message['file_url']); ?>" 
                             class="message-image" 
                             alt="Image"
                             onclick="showMediaPreview(this.src, 'image')">
                    <?php elseif ($message['message_type'] === 'video'): ?>
                        <video controls class="message-video">
                            <source src="assets/uploads/groups/<?php echo htmlspecialchars($message['file_url']); ?>" type="video/mp4">
                        </video>
                    <?php elseif ($message['message_type'] === 'audio'): ?>
                        <audio controls class="message-audio">
                            <source src="assets/uploads/groups/<?php echo htmlspecialchars($message['file_url']); ?>" type="audio/mpeg">
                        </audio>
                    <?php elseif ($message['message_type'] === 'file'): ?>
                        <div class="message-file">
                            <i class="fas fa-file-alt"></i>
                            <a href="assets/uploads/groups/<?php echo htmlspecialchars($message['file_url']); ?>" download>
                                Download File
                            </a>
                        </div>
                    <?php endif; ?>
                    <div class="message-time">
                        <?php echo formatTime($message['created_at']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- MESSAGE INPUT -->
        <div class="input-container">
            <i class="fas fa-paperclip attachment-btn" id="attachmentBtn"></i>
            <textarea class="message-input" 
                      placeholder="Type a message" 
                      id="messageInput" 
                      rows="1"></textarea>
            <i class="fas fa-smile emoji-btn" id="emojiBtn"></i>
            <i class="fas fa-microphone send-btn" id="sendBtn"></i>
        </div>

        <!-- HIDDEN FILE INPUT -->
        <input type="file" id="fileInput" style="display: none;" accept="image/*, video/*, audio/*, .pdf, .doc, .docx, .xls, .xlsx">

        <!-- GROUP INFO SIDEBAR -->
        <div class="group-sidebar" id="groupSidebar">
            <div class="sidebar-header">
                <div class="sidebar-title">Group Info</div>
                <i class="fas fa-times close-sidebar" onclick="toggleGroupSidebar()"></i>
            </div>
            
            <div class="group-details">
                <img src="assets/uploads/groups/<?php echo htmlspecialchars($group['group_photo']); ?>" 
                     class="group-avatar" 
                     alt="<?php echo htmlspecialchars($group['group_name']); ?>">
                <div class="group-name-large"><?php echo htmlspecialchars($group['group_name']); ?></div>
                <div class="created-by">
                    Created by <?php echo htmlspecialchars($group['creator_name']); ?>
                </div>
                
                <?php if ($is_admin): ?>
                    <button class="btn btn-primary" onclick="showAddMembersModal()">
                        <i class="fas fa-user-plus"></i> Add Members
                    </button>
                <?php endif; ?>
            </div>
            
            <div class="section-title">Members (<?php echo count($members); ?>)</div>
            <div class="members-list">
                <?php foreach ($members as $member): ?>
                    <div class="member-item" data-user-id="<?php echo $member['user_id']; ?>">
                        <img src="assets/uploads/profiles/<?php echo htmlspecialchars($member['profile_pic']); ?>" 
                             class="member-avatar" 
                             alt="<?php echo htmlspecialchars($member['username']); ?>">
                        <div class="member-name">
                            <?php echo htmlspecialchars($member['username']); ?>
                            <?php if ($member['role'] === 'admin'): ?>
                                <span class="admin-badge">Admin</span>
                            <?php endif; ?>
                        </div>
                        <div class="member-role">
                            <?php if ($is_admin && $member['user_id'] != $user_id): ?>
                                <div class="member-actions">
                                    <?php if ($member['role'] === 'admin'): ?>
                                        <button class="action-btn" title="Remove as admin" 
                                                onclick="changeMemberRole(<?php echo $member['user_id']; ?>, 'member')">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="action-btn" title="Make admin" 
                                                onclick="changeMemberRole(<?php echo $member['user_id']; ?>, 'admin')">
                                            <i class="fas fa-user-shield"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="action-btn" title="Remove from group" 
                                            onclick="removeMember(<?php echo $member['user_id']; ?>)">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ADD MEMBERS MODAL -->
        <div class="modal-overlay" id="addMembersModal">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-title">Add Members</div>
                    <i class="fas fa-times close-modal" onclick="hideAddMembersModal()"></i>
                </div>
                <div class="modal-body">
                    <div class="search-members">
                        <input type="text" class="search-input" placeholder="Search contacts" id="memberSearch">
                    </div>
                    <div class="contacts-list" id="contactsList">
                        <!-- Contacts will be loaded here via AJAX -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-cancel" onclick="hideAddMembersModal()">Cancel</button>
                    <button class="btn btn-primary" onclick="addSelectedMembers()">Add Members</button>
                </div>
            </div>
        </div>

        <!-- MEDIA PREVIEW MODAL -->
        <div class="media-preview-modal" id="mediaPreviewModal">
            <div class="media-preview-content">
                <span class="close-preview" onclick="closeMediaPreview()">&times;</span>
                <img id="previewImage" style="display: none;">
                <video id="previewVideo" controls style="display: none;"></video>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
        // Document Ready
        $(document).ready(function() {
            // Scroll to bottom of messages
            scrollToBottom();
            
            // Auto-resize textarea
            $('#messageInput').on('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Send message on Enter key (but allow Shift+Enter for new line)
            $('#messageInput').keypress(function(e) {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            
            // Send button click handler
            $('#sendBtn').click(function() {
                sendMessage();
            });
            
            // Attachment button click handler
            $('#attachmentBtn').click(function() {
                $('#fileInput').click();
            });
            
            // File input change handler
            $('#fileInput').change(function() {
                if (this.files && this.files[0]) {
                    uploadFile(this.files[0]);
                }
            });
            
            // Initialize real-time updates
            initRealTimeUpdates();
            
            // Load contacts for add members modal
            loadContactsForGroup();
        });
        
        // Function to toggle group sidebar
        function toggleGroupSidebar() {
            $('#groupSidebar').toggleClass('active');
        }
        
        // Function to show add members modal
        function showAddMembersModal() {
            $('#addMembersModal').addClass('active');
        }
        
        // Function to hide add members modal
        function hideAddMembersModal() {
            $('#addMembersModal').removeClass('active');
        }
        
        // Function to scroll to bottom of messages
        function scrollToBottom() {
            const container = document.getElementById('messagesContainer');
            container.scrollTop = container.scrollHeight;
        }
        
        // Function to send a message
        function sendMessage() {
            const message = $('#messageInput').val().trim();
            if (message === '') return;
            
            $.ajax({
                url: 'includes/send_group_message.php',
                type: 'POST',
                data: {
                    group_id: <?php echo $group_id; ?>,
                    message: message
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Clear input
                        $('#messageInput').val('');
                        $('#messageInput').height('auto');
                        
                        // Append new message to chat
                        appendMessage(data.message);
                        
                        // Scroll to bottom
                        scrollToBottom();
                    }
                }
            });
        }
        
        // Function to append a message to the chat
        function appendMessage(message) {
            let messageContent = '';
            if (message.message_type === 'text') {
                messageContent = `<div class="message-text">${escapeHtml(message.message)}</div>`;
            } else if (message.message_type === 'image') {
                messageContent = `
                    <img src="assets/uploads/groups/${message.file_url}" 
                         class="message-image" 
                         alt="Image"
                         onclick="showMediaPreview(this.src, 'image')">
                `;
            } else if (message.message_type === 'video') {
                messageContent = `
                    <video controls class="message-video">
                        <source src="assets/uploads/groups/${message.file_url}" type="video/mp4">
                    </video>
                `;
            } else if (message.message_type === 'audio') {
                messageContent = `
                    <audio controls class="message-audio">
                        <source src="assets/uploads/groups/${message.file_url}" type="audio/mpeg">
                    </audio>
                `;
            } else if (message.message_type === 'file') {
                messageContent = `
                    <div class="message-file">
                        <i class="fas fa-file-alt"></i>
                        <a href="assets/uploads/groups/${message.file_url}" download>
                            Download File
                        </a>
                    </div>
                `;
            }
            
            const messageClass = message.sender_id == <?php echo $user_id; ?> ? 'sent' : 'received';
            const messageTime = formatTime(message.created_at);
            
            let messageHeader = '';
            if (messageClass === 'received') {
                messageHeader = `
                    <div class="message-header">
                        ${message.username}
                        ${message.role === 'admin' ? '<span class="admin-badge">Admin</span>' : ''}
                    </div>
                `;
            }
            
            const messageHtml = `
                <div class="message ${messageClass}" data-message-id="${message.message_id}">
                    ${messageHeader}
                    ${messageContent}
                    <div class="message-time">
                        ${messageTime}
                    </div>
                </div>
            `;
            
            $('#messagesContainer').append(messageHtml);
        }
        
        // Function to upload a file
        function uploadFile(file) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('group_id', <?php echo $group_id; ?>);
            
            $.ajax({
                url: 'includes/upload_group_file.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Append the new message to chat
                        appendMessage(data.message);
                        
                        // Scroll to bottom
                        scrollToBottom();
                    } else {
                        alert('Error uploading file: ' + data.message);
                    }
                }
            });
        }
        
        // Function to load contacts for add members modal
        function loadContactsForGroup() {
            $.ajax({
                url: 'includes/get_contacts_for_group.php',
                type: 'POST',
                data: { group_id: <?php echo $group_id; ?> },
                success: function(response) {
                    $('#contactsList').html(response);
                }
            });
        }
        
        // Function to add selected members to group
        function addSelectedMembers() {
            const selectedMembers = [];
            $('.member-checkbox:checked').each(function() {
                selectedMembers.push($(this).val());
            });
            
            if (selectedMembers.length === 0) {
                alert('Please select at least one member to add');
                return;
            }
            
            $.ajax({
                url: 'includes/add_group_members.php',
                type: 'POST',
                data: {
                    group_id: <?php echo $group_id; ?>,
                    members: selectedMembers
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Refresh members list
                        loadGroupMembers();
                        hideAddMembersModal();
                    } else {
                        alert('Error adding members: ' + data.message);
                    }
                }
            });
        }
        
        // Function to load group members
        function loadGroupMembers() {
            $.ajax({
                url: 'includes/get_group_members.php',
                type: 'POST',
                data: { group_id: <?php echo $group_id; ?> },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Update members count
                        $('.group-members').text(data.members.length + ' members');
                        
                        // Update members list in sidebar
                        let membersHtml = '';
                        data.members.forEach(member => {
                            let actionsHtml = '';
                            if (<?php echo $is_admin ? 'true' : 'false'; ?> && member.user_id != <?php echo $user_id; ?>) {
                                if (member.role === 'admin') {
                                    actionsHtml = `
                                        <button class="action-btn" title="Remove as admin" 
                                                onclick="changeMemberRole(${member.user_id}, 'member')">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    `;
                                } else {
                                    actionsHtml = `
                                        <button class="action-btn" title="Make admin" 
                                                onclick="changeMemberRole(${member.user_id}, 'admin')">
                                            <i class="fas fa-user-shield"></i>
                                        </button>
                                    `;
                                }
                                actionsHtml += `
                                    <button class="action-btn" title="Remove from group" 
                                            onclick="removeMember(${member.user_id})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                `;
                            }
                            
                            membersHtml += `
                                <div class="member-item" data-user-id="${member.user_id}">
                                    <img src="assets/uploads/profiles/${member.profile_pic}" 
                                         class="member-avatar" 
                                         alt="${member.username}">
                                    <div class="member-name">
                                        ${member.username}
                                        ${member.role === 'admin' ? '<span class="admin-badge">Admin</span>' : ''}
                                    </div>
                                    <div class="member-role">
                                        ${actionsHtml}
                                    </div>
                                </div>
                            `;
                        });
                        
                        $('.members-list').html(membersHtml);
                    }
                }
            });
        }
        
        // Function to change member role
        function changeMemberRole(member_id, role) {
            if (!confirm(`Are you sure you want to ${role === 'admin' ? 'make this member an admin' : 'remove admin privileges'}?`)) {
                return;
            }
            
            $.ajax({
                url: 'includes/change_member_role.php',
                type: 'POST',
                data: {
                    group_id: <?php echo $group_id; ?>,
                    member_id: member_id,
                    role: role
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Refresh members list
                        loadGroupMembers();
                    } else {
                        alert('Error changing role: ' + data.message);
                    }
                }
            });
        }
        
        // Function to remove member from group
        function removeMember(member_id) {
            if (!confirm('Are you sure you want to remove this member from the group?')) {
                return;
            }
            
            $.ajax({
                url: 'includes/remove_group_member.php',
                type: 'POST',
                data: {
                    group_id: <?php echo $group_id; ?>,
                    member_id: member_id
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Refresh members list
                        loadGroupMembers();
                        
                        // If current user was removed, redirect to dashboard
                        if (data.removed_self) {
                            window.location.href = 'dashboard.php';
                        }
                    } else {
                        alert('Error removing member: ' + data.message);
                    }
                }
            });
        }
        
        // Function to show media preview
        function showMediaPreview(src, type) {
            const modal = document.getElementById('mediaPreviewModal');
            const image = document.getElementById('previewImage');
            const video = document.getElementById('previewVideo');
            
            if (type === 'image') {
                image.src = src;
                image.style.display = 'block';
                video.style.display = 'none';
            } else if (type === 'video') {
                video.src = src;
                video.style.display = 'block';
                image.style.display = 'none';
            }
            
            modal.style.display = 'flex';
        }
        
        // Function to close media preview
        function closeMediaPreview() {
            const modal = document.getElementById('mediaPreviewModal');
            const video = document.getElementById('previewVideo');
            
            // Pause video when closing
            video.pause();
            modal.style.display = 'none';
        }
        
        // Function to initialize real-time updates
        function initRealTimeUpdates() {
            // Check for new messages every 2 seconds
            setInterval(checkForNewMessages, 2000);
        }
        
        // Function to check for new messages
        function checkForNewMessages() {
            const lastMessageId = $('#messagesContainer .message:last').data('message-id') || 0;
            
            $.ajax({
                url: 'includes/check_new_group_messages.php',
                type: 'POST',
                data: { 
                    group_id: <?php echo $group_id; ?>,
                    last_message_id: lastMessageId 
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success && data.messages.length > 0) {
                        data.messages.forEach(message => {
                            appendMessage(message);
                        });
                        scrollToBottom();
                    }
                }
            });
        }
        
        // Helper function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Helper function to format time
        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }
    </script>
</body>
</html>
<?php
// Include enhanced story functions
require_once 'story_functions.php';

function getRecentChats($conn, $user_id, $limit = 20) {
    $sql = "SELECT c.chat_id, c.sender_id, c.receiver_id, c.message AS last_message, c.message_type, c.is_read,
                   c.created_at AS last_message_time, c.sender_id AS last_sender_id,
                   u.username, u.profile_pic, u.status, u.last_seen,
                   (SELECT COUNT(*) FROM chats WHERE receiver_id = ? AND sender_id = u.user_id AND is_read = 0) AS unread_count
            FROM chats c
            JOIN users u ON u.user_id = IF(c.sender_id = ?, c.receiver_id, c.sender_id)
            WHERE c.sender_id = ? OR c.receiver_id = ?
            GROUP BY u.user_id
            ORDER BY c.created_at DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $chats = [];
    while ($row = $result->fetch_assoc()) {
        $chats[] = $row;
    }
    $stmt->close();
    return $chats;
}

function getActiveStories($conn, $user_id, $limit = 10) {
    $sql = "SELECT s.story_id, s.user_id, s.file_path, s.file_type, s.created_at, u.username, u.profile_pic
            FROM stories s
            JOIN users u ON u.user_id = s.user_id
            WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY s.created_at DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = [];
    while ($row = $result->fetch_assoc()) {
        $stories[] = $row;
    }
    $stmt->close();
    return $stories;
}

function getUnreadNotificationCount($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS count FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    if (!$stmt) {
        die("Prepare failed in getUnreadNotificationCount: " . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    
    return $count;
}

function getSuggestedFriends($conn, $user_id, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT u.user_id, u.username, u.profile_pic 
        FROM users u
        WHERE u.user_id != ? AND u.user_id NOT IN (
            SELECT IF(user1_id = ?, user2_id, user1_id) 
            FROM friends 
            WHERE user1_id = ? OR user2_id = ?
        )
        ORDER BY RAND()
        LIMIT ?
    ");
    
    $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $friends = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $friends;
}

function updateUserStatus($conn, $user_id, $status) {
    $stmt = $conn->prepare("
        UPDATE users 
        SET status = ?, last_seen = CURRENT_TIMESTAMP 
        WHERE user_id = ?
    ");
    
    $stmt->bind_param("si", $status, $user_id);
    $stmt->execute();
    $stmt->close();
}

function truncateMessage($message, $length = 30) {
    if (strlen($message) > $length) {
        return substr($message, 0, $length) . '...';
    }
    return $message;
}

function formatTime($timestamp) {
    $date = new DateTime($timestamp);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days == 0) {
        return $date->format('H:i');
    } elseif ($diff->days == 1) {
        return 'Yesterday';
    } elseif ($diff->days < 7) {
        return $date->format('l');
    } else {
        return $date->format('M j');
    }
}
?>
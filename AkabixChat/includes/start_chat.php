<?php
session_start();
require_once '../includes/config.php';

$user_id = $_SESSION['user_id'];
$other_id = intval($_POST['user_id']);

// Check friendship status
$stmt = $conn->prepare("SELECT status FROM friends WHERE 
    (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
$stmt->bind_param("iiii", $user_id, $other_id, $other_id, $user_id);
$stmt->execute();
$stmt->bind_result($status);
if ($stmt->fetch()) {
    if ($status === 'blocked') {
        echo json_encode(['success' => false, 'status' => 'blocked']);
        exit;
    }
    if ($status === 'accepted') {
        // Already friends, allow chat
        $stmt->close();
        // Find or create chat
        $stmt2 = $conn->prepare("SELECT chat_id FROM chats WHERE 
            (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY chat_id ASC LIMIT 1");
        $stmt2->bind_param("iiii", $user_id, $other_id, $other_id, $user_id);
        $stmt2->execute();
        $stmt2->bind_result($chat_id);
        if ($stmt2->fetch()) {
            echo json_encode(['success' => true, 'chat_id' => $chat_id]);
            exit;
        }
        $stmt2->close();
        // Otherwise, create a new chat (insert a dummy message)
        $stmt3 = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, message_type, is_read, created_at) VALUES (?, ?, '', 'text', 1, NOW())");
        $stmt3->bind_param("ii", $user_id, $other_id);
        $stmt3->execute();
        $new_chat_id = $stmt3->insert_id;
        echo json_encode(['success' => true, 'chat_id' => $new_chat_id]);
        exit;
    }
    if ($status === 'pending') {
        // Allow sending first message, but receiver must accept before replying
        // (You may want to show a notice in the chat UI)
        $stmt->close();
        // Find or create chat
        $stmt2 = $conn->prepare("SELECT chat_id FROM chats WHERE 
            (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY chat_id ASC LIMIT 1");
        $stmt2->bind_param("iiii", $user_id, $other_id, $other_id, $user_id);
        $stmt2->execute();
        $stmt2->bind_result($chat_id);
        if ($stmt2->fetch()) {
            echo json_encode(['success' => true, 'chat_id' => $chat_id, 'pending' => true]);
            exit;
        }
        $stmt2->close();
        // Otherwise, create a new chat (insert a dummy message)
        $stmt3 = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, message_type, is_read, created_at) VALUES (?, ?, '', 'text', 1, NOW())");
        $stmt3->bind_param("ii", $user_id, $other_id);
        $stmt3->execute();
        $new_chat_id = $stmt3->insert_id;
        echo json_encode(['success' => true, 'chat_id' => $new_chat_id, 'pending' => true]);
        exit;
    }
}
$stmt->close();

// No friendship exists, create pending request
$stmt = $conn->prepare("INSERT INTO friends (user1_id, user2_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
$stmt->bind_param("ii", $user_id, $other_id);
$stmt->execute();

// Create chat
$stmt2 = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, message_type, is_read, created_at) VALUES (?, ?, '', 'text', 1, NOW())");
$stmt2->bind_param("ii", $user_id, $other_id);
$stmt2->execute();
$new_chat_id = $stmt2->insert_id;
echo json_encode(['success' => true, 'chat_id' => $new_chat_id, 'pending' => true]);
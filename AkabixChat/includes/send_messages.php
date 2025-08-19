<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id']);
$message = trim($_POST['message']);
$message_type = $_POST['message_type'] ?? 'text';

if ($message === '') {
    echo json_encode(['success' => false, 'message' => 'Empty message']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, message_type, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
$stmt->bind_param("iiss", $user_id, $receiver_id, $message, $message_type);

if ($stmt->execute()) {
    $message_id = $stmt->insert_id;
    echo json_encode([
        'success' => true,
        'message' => [
            'message_id' => $message_id,
            'sender_id' => $user_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
            'message_type' => $message_type,
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'sent'
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB error']);
}
?>
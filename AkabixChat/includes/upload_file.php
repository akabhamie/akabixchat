<?php
session_start();
require_once '../includes/config.php';

$user_id = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id']);
$message_type = $_POST['message_type'] ?? 'file';

if (!isset($_FILES['file'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('chat_', true) . '.' . $ext;
$target = '../assets/uploads/chats/' . $filename;

if (move_uploaded_file($file['tmp_name'], $target)) {
    $stmt = $conn->prepare("INSERT INTO chats (sender_id, receiver_id, message, message_type, file_url, is_read, created_at) VALUES (?, ?, '', ?, ?, 0, NOW())");
    $stmt->bind_param("iiss", $user_id, $receiver_id, $message_type, $filename);
    if ($stmt->execute()) {
        $message_id = $stmt->insert_id;
        echo json_encode([
            'success' => true,
            'message' => [
                'message_id' => $message_id,
                'sender_id' => $user_id,
                'receiver_id' => $receiver_id,
                'message' => '',
                'message_type' => $message_type,
                'file_url' => $filename,
                'created_at' => date('Y-m-d H:i:s'),
                'status' => 'sent'
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
}
?>
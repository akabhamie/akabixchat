<?php
require_once 'config.php';
require_once 'functions.php';

$chat_id = (int)$_POST['chat_id'];
$user_id = (int)$_POST['user_id'];

// Verify user has access to this chat
$stmt = $conn->prepare("
    SELECT 1 FROM chats 
    WHERE chat_id = ? AND (sender_id = ? OR receiver_id = ?)
    LIMIT 1
");
$stmt->bind_param("iii", $chat_id, $user_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}
$stmt->close();

// Get messages for this chat
$messages = getChatMessages($conn, $chat_id, $user_id);

echo json_encode([
    'success' => true,
    'messages' => $messages
]);

function getChatMessages($conn, $chat_id, $user_id) {
    $stmt = $conn->prepare("
        SELECT c.*, u.username, u.profile_pic
        FROM chats c
        JOIN users u ON c.sender_id = u.user_id
        WHERE (c.sender_id = ? AND c.receiver_id = (
            SELECT IF(sender_id = ?, receiver_id, sender_id) 
            FROM chats WHERE chat_id = ?
        )) OR 
        (c.receiver_id = ? AND c.sender_id = (
            SELECT IF(sender_id = ?, receiver_id, sender_id) 
            FROM chats WHERE chat_id = ?
        ))
        ORDER BY c.created_at ASC
    ");
    
    $stmt->bind_param("iiiiii", $user_id, $user_id, $chat_id, $user_id, $user_id, $chat_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $messages;
}
?>
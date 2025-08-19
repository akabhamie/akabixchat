<?php
require_once 'config.php';

$chat_id = (int)$_POST['chat_id'];
$user_id = (int)$_SESSION['user_id'];

// Get typing indicator for this chat
$stmt = $conn->prepare("
    SELECT is_typing 
    FROM typing_indicators 
    WHERE chat_id = ? AND receiver_id = ?
    AND updated_at > DATE_SUB(NOW(), INTERVAL 3 SECOND)
");
$stmt->bind_param("ii", $chat_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$typing = $result->fetch_assoc();
$stmt->close();

echo json_encode([
    'success' => true,
    'is_typing' => $typing ? (bool)$typing['is_typing'] : false
]);
?>
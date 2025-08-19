<?php
require_once 'config.php';

$user_id = (int)$_POST['user_id'];

// Get user status
$stmt = $conn->prepare("
    SELECT status, last_seen 
    FROM users 
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

echo json_encode([
    'success' => true,
    'status' => $user['status'],
    'last_seen' => $user['last_seen']
]);
?>
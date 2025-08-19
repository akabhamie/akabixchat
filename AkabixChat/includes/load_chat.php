<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../includes/config.php';

// Validate input
if (!isset($_POST['user_id']) || !isset($_POST['partner_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$user_id = intval($_POST['user_id']);
$partner_id = intval($_POST['partner_id']);

// Debug: log incoming IDs
file_put_contents('debug_load_chat.txt', "user_id=$user_id, partner_id=$partner_id\n", FILE_APPEND);

// Check if database connection is valid
if (!$conn || $conn->connect_error) {
    error_log("Database connection error in load_chat.php: " . ($conn ? $conn->connect_error : "Connection is null"));
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

// Validate partner_id
if ($partner_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid partner ID']);
    exit;
}

// Get partner info
$stmt = $conn->prepare("SELECT username, profile_pic, status, last_seen, bio AS about FROM users WHERE user_id = ?");
if (!$stmt) {
    error_log("Database prepare error in load_chat.php: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $partner_id);
if (!$stmt->execute()) {
    error_log("Database execute error in load_chat.php: " . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Database execute error: ' . $stmt->error]);
    $stmt->close();
    exit;
}

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Get all messages between these two users
$stmt = $conn->prepare("SELECT * FROM chats WHERE
    (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC");
if (!$stmt) {
    error_log("Database prepare error in load_chat.php (messages): " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database prepare error (messages): ' . $conn->error]);
    exit;
}

$stmt->bind_param("iiii", $user_id, $partner_id, $partner_id, $user_id);
if (!$stmt->execute()) {
    error_log("Database execute error in load_chat.php (messages): " . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Database execute error (messages): ' . $stmt->error]);
    $stmt->close();
    exit;
}

$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $row['message_id'] = $row['chat_id']; // for JS compatibility
    $messages[] = $row;
}
$stmt->close();

echo json_encode([
    'success' => true,
    'username' => $user['username'],
    'profile_pic' => $user['profile_pic'],
    'status' => $user['status'],
    'last_seen' => $user['last_seen'],
    'about' => $user['about'],
    'messages' => $messages
]);
<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$stories = getActiveStories($conn, $user_id, 50);

echo json_encode([
    'success' => true,
    'stories' => $stories
]);
?>
<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/story_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$is_permanent = isset($_POST['is_permanent']) ? (bool)$_POST['is_permanent'] : false;

// Check if file was uploaded
if (!isset($_FILES['story_file'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['story_file'];

// Validate file type
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'video/mp4', 'video/webm'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images (JPEG, PNG, GIF) and videos (MP4, WebM) are allowed.']);
    exit;
}

// Validate file size (max 50MB)
if ($file['size'] > 50 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 50MB allowed.']);
    exit;
}

// Determine file type
$file_type = 'image';
if (strpos($file['type'], 'video') === 0) {
    $file_type = 'video';
}

// Generate unique filename
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('story_', true) . '.' . $ext;
$target = '../assets/uploads/chats/' . $filename;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $target)) {
    // Create story in database
    $story_id = createStory($conn, $user_id, $filename, $file_type, $is_permanent);
    
    if ($story_id) {
        echo json_encode([
            'success' => true,
            'message' => 'Story uploaded successfully',
            'story_id' => $story_id,
            'file_path' => $filename,
            'file_type' => $file_type
        ]);
    } else {
        // Delete uploaded file if database insert failed
        unlink($target);
        echo json_encode(['success' => false, 'message' => 'Failed to save story to database']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
}
?>
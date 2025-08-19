<?php
/**
 * Enhanced story functions for AkabixChat
 * 
 * This file contains functions for managing and retrieving stories
 * with enhanced features like permanent storage and chat frequency organization.
 */

/**
 * Get all stories for a user
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return array Array of stories
 */
function getAllStories($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT s.*, u.username, u.profile_pic 
        FROM stories s
        JOIN friends f ON (
            (f.user1_id = ? AND f.user2_id = s.user_id) OR 
            (f.user2_id = ? AND f.user1_id = s.user_id)
        )
        JOIN users u ON s.user_id = u.user_id
        WHERE f.status = 'accepted'
        ORDER BY s.created_at DESC
    ");
    
    if (!$stmt) {
        error_log("Error preparing statement in getAllStories: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}

/**
 * Get stories from users you chat with most frequently
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $limit Number of stories to return
 * @return array Array of stories
 */
function getStoriesByChatFrequency($conn, $user_id, $limit = 10) {
    $stmt = $conn->prepare("
        SELECT s.*, u.username, u.profile_pic,
               COUNT(c.chat_id) as chat_count
        FROM stories s
        JOIN friends f ON (
            (f.user1_id = ? AND f.user2_id = s.user_id) OR 
            (f.user2_id = ? AND f.user1_id = s.user_id)
        )
        JOIN users u ON s.user_id = u.user_id
        LEFT JOIN chats c ON (
            (c.sender_id = ? AND c.receiver_id = s.user_id) OR
            (c.sender_id = s.user_id AND c.receiver_id = ?)
        )
        WHERE s.expires_at > NOW() AND f.status = 'accepted'
        GROUP BY s.story_id, u.user_id
        ORDER BY chat_count DESC, s.created_at DESC
        LIMIT ?
    ");
    
    if (!$stmt) {
        error_log("Error preparing statement in getStoriesByChatFrequency: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}

/**
 * Get other stories (not from most chatted contacts)
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $limit Number of stories to return
 * @return array Array of stories
 */
function getOtherStories($conn, $user_id, $limit = 10) {
    $stmt = $conn->prepare("
        SELECT s.*, u.username, u.profile_pic
        FROM stories s
        JOIN friends f ON (
            (f.user1_id = ? AND f.user2_id = s.user_id) OR 
            (f.user2_id = ? AND f.user1_id = s.user_id)
        )
        JOIN users u ON s.user_id = u.user_id
        WHERE s.expires_at > NOW() 
        AND f.status = 'accepted'
        AND s.user_id NOT IN (
            SELECT s2.user_id
            FROM stories s2
            JOIN friends f2 ON (
                (f2.user1_id = ? AND f2.user2_id = s2.user_id) OR 
                (f2.user2_id = ? AND f2.user1_id = s2.user_id)
            )
            JOIN chats c ON (
                (c.sender_id = ? AND c.receiver_id = s2.user_id) OR
                (c.sender_id = s2.user_id AND c.receiver_id = ?)
            )
            WHERE s2.expires_at > NOW() AND f2.status = 'accepted'
            GROUP BY s2.user_id
            ORDER BY COUNT(c.chat_id) DESC
            LIMIT 5
        )
        ORDER BY s.created_at DESC
        LIMIT ?
    ");
    
    if (!$stmt) {
        error_log("Error preparing statement in getOtherStories: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("iiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}

/**
 * Increment story view count
 * 
 * @param mysqli $conn Database connection
 * @param int $story_id Story ID
 * @return bool Success status
 */
function incrementStoryView($conn, $story_id) {
    $stmt = $conn->prepare("
        UPDATE stories 
        SET view_count = view_count + 1 
        WHERE story_id = ?
    ");
    
    if (!$stmt) {
        error_log("Error preparing statement in incrementStoryView: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("i", $story_id);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Create a new story
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param string $file_path Path to story file
 * @param string $file_type Type of file (image/video)
 * @param bool $is_permanent Whether story should be permanent
 * @return int|bool Story ID on success, false on failure
 */
function createStory($conn, $user_id, $file_path, $file_type, $is_permanent = false) {
    $expires_at = $is_permanent ? '9999-12-31 23:59:59' : date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $stmt = $conn->prepare("
        INSERT INTO stories (user_id, file_path, file_type, is_permanent, expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        error_log("Error preparing statement in createStory: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("isssi", $user_id, $file_path, $file_type, $is_permanent, $expires_at);
    $stmt->execute();
    $story_id = $stmt->insert_id;
    $stmt->close();
    
    return $story_id;
}

/**
 * Get all stories organized for the viewer (frequent contacts first)
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return array Array of all stories organized by chat frequency
 */
function getStoriesForViewer($conn, $user_id) {
    // Get stories from users you chat with most (top 50%)
    $frequentStories = getStoriesByChatFrequency($conn, $user_id, 10);
    
    // Get other stories
    $otherStories = getOtherStories($conn, $user_id, 20);
    
    // Combine and sort by creation time
    $allStories = array_merge($frequentStories, $otherStories);
    
    // Sort by created_at descending
    usort($allStories, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return $allStories;
}

/**
 * Get stories grouped by user for the viewer
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return array Array of users with their stories
 */
function getStoriesGroupedByUser($conn, $user_id) {
    $allStories = getStoriesForViewer($conn, $user_id);
    
    $groupedStories = [];
    foreach ($allStories as $story) {
        $userId = $story['user_id'];
        if (!isset($groupedStories[$userId])) {
            $groupedStories[$userId] = [
                'user_id' => $userId,
                'username' => $story['username'],
                'profile_pic' => $story['profile_pic'],
                'stories' => []
            ];
        }
        $groupedStories[$userId]['stories'][] = $story;
    }
    
    return array_values($groupedStories);
}
?>
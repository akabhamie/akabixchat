# Enhanced Story Retrieval Functions Implementation

## Database Schema Modifications

To support the new features, we need to modify the stories table:

```sql
ALTER TABLE stories ADD COLUMN is_permanent BOOLEAN DEFAULT FALSE;
ALTER TABLE stories ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE stories ADD COLUMN file_type VARCHAR(10) DEFAULT 'image'; -- 'image' or 'video'
ALTER TABLE stories ADD COLUMN file_path VARCHAR(255); -- path to the story file
```

## New Functions to Implement

### 1. getAllStories()
```php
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
    
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}
```

### 2. getStoriesByChatFrequency()
```php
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
    
    $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}
```

### 3. getOtherStories()
```php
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
    
    $stmt->bind_param("iiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $stories;
}
```

### 4. incrementStoryView()
```php
function incrementStoryView($conn, $story_id) {
    $stmt = $conn->prepare("
        UPDATE stories 
        SET view_count = view_count + 1 
        WHERE story_id = ?
    ");
    
    $stmt->bind_param("i", $story_id);
    $stmt->execute();
    $stmt->close();
}
```

### 5. createStory()
```php
function createStory($conn, $user_id, $file_path, $file_type, $is_permanent = false) {
    $expires_at = $is_permanent ? '9999-12-31 23:59:59' : date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $stmt = $conn->prepare("
        INSERT INTO stories (user_id, file_path, file_type, is_permanent, expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("isssi", $user_id, $file_path, $file_type, $is_permanent, $expires_at);
    $stmt->execute();
    $story_id = $stmt->insert_id;
    $stmt->close();
    
    return $story_id;
}
```

### 6. getStoriesForViewer()
```php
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
```

## Integration with Existing Code

These functions should be added to `includes/functions.php` or a new file `includes/story_functions.php` that can be included in `dashboard.php`.

## Usage in Dashboard

In `dashboard.php`, we would modify the story retrieval to use these new functions:

```php
// Get stories for the main dashboard (current implementation)
$stories = getActiveStories($conn, $user_id, 10);

// For the "View All Stories" feature, we would call:
// $allStories = getStoriesForViewer($conn, $user_id);
```

## Security Considerations

1. All functions use prepared statements to prevent SQL injection
2. User authentication is verified through session in dashboard.php
3. Only friends' stories are shown (through friends table join)
4. File paths should be validated to prevent directory traversal

## Performance Considerations

1. Add indexes on frequently queried columns:
   - stories.user_id
   - stories.created_at
   - stories.expires_at
   - friends.user1_id, friends.user2_id

2. Consider caching results for users with many friends
3. Limit the number of stories retrieved to prevent memory issues
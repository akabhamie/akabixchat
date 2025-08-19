<?php
// Database connection
require_once 'includes/config.php';

// SQL commands to update the stories table
$sqlCommands = [
    "ALTER TABLE stories ADD COLUMN is_permanent BOOLEAN DEFAULT FALSE",
    "ALTER TABLE stories ADD COLUMN view_count INT DEFAULT 0",
    "ALTER TABLE stories ADD COLUMN file_type VARCHAR(10) DEFAULT 'image'",
    "ALTER TABLE stories ADD COLUMN file_path VARCHAR(255)",
    "CREATE INDEX idx_stories_user_id ON stories(user_id)",
    "CREATE INDEX idx_stories_created_at ON stories(created_at)",
    "CREATE INDEX idx_stories_expires_at ON stories(expires_at)",
    "UPDATE stories SET file_type = 'image' WHERE file_type IS NULL",
    "UPDATE stories SET file_path = CONCAT('story_', story_id, '.jpg') WHERE file_path IS NULL"
];

echo "Updating stories table...\n";

foreach ($sqlCommands as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Successfully executed: " . substr($sql, 0, 50) . "...\n";
    } else {
        // Skip errors for duplicate columns or indexes
        if (strpos($conn->error, 'Duplicate column') !== false || 
            strpos($conn->error, 'Duplicate key') !== false) {
            echo "Skipped (already exists): " . substr($sql, 0, 50) . "...\n";
        } else {
            echo "Error executing: " . substr($sql, 0, 50) . "... - " . $conn->error . "\n";
        }
    }
}

echo "Database update completed.\n";
?>
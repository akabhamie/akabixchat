-- Database updates for stories feature
-- Run these SQL commands to update the stories table

-- Add new columns to stories table
ALTER TABLE stories ADD COLUMN is_permanent BOOLEAN DEFAULT FALSE;
ALTER TABLE stories ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE stories ADD COLUMN file_type VARCHAR(10) DEFAULT 'image';
ALTER TABLE stories ADD COLUMN file_path VARCHAR(255);

-- Add indexes for better performance
CREATE INDEX idx_stories_user_id ON stories(user_id);
CREATE INDEX idx_stories_created_at ON stories(created_at);
CREATE INDEX idx_stories_expires_at ON stories(expires_at);

-- Update existing stories to have file_type and file_path
-- This is a placeholder - in a real implementation, you would need to 
-- populate these fields based on your existing data structure
UPDATE stories SET file_type = 'image' WHERE file_type IS NULL;
UPDATE stories SET file_path = CONCAT('story_', story_id, '.jpg') WHERE file_path IS NULL;
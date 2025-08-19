# Detailed Stories Feature Implementation Plan

## Current Implementation Analysis

### Database Structure
Based on the `getActiveStories` function in `includes/functions.php`, the stories table has:
- story_id (primary key)
- user_id (foreign key to users table)
- content (story content)
- created_at (timestamp)
- expires_at (timestamp for expiration)

### Current Functionality
1. Stories are fetched with `getActiveStories()` function
2. Stories are displayed in dashboard.php in a horizontal scrollable list
3. Stories have an expiration time (24 hours based on the query)
4. Only friends' stories are shown

## Enhanced Implementation Plan

### 1. Database Modifications
Need to modify the stories table to support permanent storage:
```sql
ALTER TABLE stories ADD COLUMN is_permanent BOOLEAN DEFAULT FALSE;
ALTER TABLE stories ADD COLUMN view_count INT DEFAULT 0;
```

### 2. New Backend Functions (to be added to includes/functions.php)
- `getAllStories()` - Get all stories, not just active ones
- `getStoriesByChatFrequency($user_id)` - Get stories from users you chat with most
- `getOtherStories($user_id)` - Get all other stories
- `incrementStoryView($story_id)` - Track story views
- `createStory($user_id, $content, $is_permanent)` - Create a new story

### 3. Frontend Implementation

#### a. "View All Stories" Button
Add a button in dashboard.php that opens a modal with the TikTok-like stories viewer.

#### b. TikTok-like Stories Viewer
Create a full-screen modal with:
- Stories displayed one at a time
- Progress bars at the top showing story progress
- Navigation arrows (left/right)
- User avatars at the bottom for quick navigation
- Close button

#### c. Story Organization Logic
1. First show stories from users you chat with most (based on message count)
2. Then show all other stories
3. Within each group, sort by most recent

### 4. Story Creation
Add functionality to create stories:
- File upload (images/videos)
- Text stories
- Drawing tools (optional)
- Expiration options (24 hours or permanent)

## Implementation Steps

### Step 1: Database Modification
1. Add `is_permanent` column to stories table
2. Add `view_count` column to stories table

### Step 2: Backend Functions
1. Create `getAllStories()` function
2. Create `getStoriesByChatFrequency()` function
3. Create `getOtherStories()` function
4. Create `incrementStoryView()` function
5. Create `createStory()` function

### Step 3: Frontend Implementation
1. Add "View All Stories" button to dashboard.php
2. Create TikTok-like stories viewer modal
3. Implement story navigation logic
4. Add story creation interface

### Step 4: Integration
1. Connect backend functions to frontend
2. Implement story viewing tracking
3. Add persistence options

## Technical Details

### Stories Viewer Features
1. Full-screen modal
2. Progress indicators for each story
3. Auto-advance to next story
4. Manual navigation (tap left/right, swipe)
5. Pause when holding
6. User information display
7. Close functionality

### Story Organization Algorithm
1. Get all friends
2. Count messages exchanged with each friend
3. Sort friends by message count (descending)
4. Get stories from top 50% most chatted friends
5. Get remaining stories from other friends
6. Combine and sort by creation time

### Data Structure for Stories
```javascript
{
  stories: [
    {
      id: 1,
      user_id: 123,
      username: "john_doe",
      avatar: "path/to/avatar.jpg",
      content: "path/to/story.jpg",
      type: "image", // or "video"
      created_at: "2023-05-01 10:00:00",
      is_permanent: false,
      view_count: 42
    }
  ],
  current_story_index: 0,
  current_user_stories: []
}
```

## File Modifications Required

### 1. includes/functions.php
- Add new story-related functions
- Modify existing functions if needed

### 2. dashboard.php
- Add "View All Stories" button
- Include stories viewer modal
- Add JavaScript for stories functionality

### 3. CSS Files
- Add styles for stories viewer
- Add responsive design for mobile

### 4. JavaScript Files
- Add stories viewer logic
- Add story navigation functionality
- Add story creation functionality

## User Experience Flow

1. User opens dashboard
2. Sees horizontal list of active stories
3. Clicks "View All Stories" button
4. Modal opens with TikTok-like stories viewer
5. Stories from most chatted friends shown first
6. User can navigate through stories
7. Stories auto-advance or user can manually navigate
8. User can close viewer and return to dashboard
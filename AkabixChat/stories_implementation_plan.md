# Stories Feature Implementation Plan

## Current State Analysis

From examining the codebase, I can see that:

1. There is already a basic stories implementation in the dashboard.php file
2. The `getActiveStories` function in `includes/functions.php` fetches stories from friends
3. Stories are displayed in a horizontal scrollable list in the dashboard
4. There is a database structure that supports stories (based on the getActiveStories function)

## User Requirements

The user wants to:
1. Add a button to view all stories
2. Create a TikTok-like stories view when the button is clicked
3. Make stories persistent (stored permanently)
4. Show stories from users you chat with most first
5. Then show stories from other users
6. Implement this in the dashboard.php file

## Implementation Plan

### 1. Database Structure
First, I need to understand the current database structure for stories. Based on the `getActiveStories` function, there appears to be a `stories` table with:
- story_id
- user_id
- expires_at
- created_at

### 2. Backend Implementation
- Create new PHP functions to:
  - Get all stories (not just active ones)
  - Get stories from users you chat with most
  - Get all other stories
  - Handle story creation/upload
  - Handle story viewing/expiration

### 3. Frontend Implementation
- Add a "View All Stories" button
- Create a TikTok-like stories viewer modal
- Implement the logic to show stories from users you chat with most first
- Add story creation functionality

### 4. Features to Implement
- Story creation/upload
- Story viewing with TikTok-like interface
- Story persistence (stored permanently)
- Story organization by chat frequency
- Responsive design for all devices

## Technical Approach

### Backend Changes
1. Modify `includes/functions.php` to add new story-related functions
2. Create new PHP files for story handling if needed
3. Update database schema if necessary

### Frontend Changes
1. Add "View All Stories" button to dashboard.php
2. Create a modal/popup for the TikTok-like stories viewer
3. Implement JavaScript for story navigation and interaction
4. Add story creation interface

## Step-by-Step Implementation

1. Analyze current stories database structure
2. Create enhanced story retrieval functions
3. Design TikTok-like stories viewer interface
4. Implement story viewing logic
5. Add story creation functionality
6. Test and refine the implementation
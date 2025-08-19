# TikTok-like Stories Viewer Interface Design

## Overview
This document outlines the design for a TikTok-like stories viewer interface that will be implemented in the AkabixChat application. The viewer will display stories in a full-screen modal with intuitive navigation and visual indicators.

## Interface Components

### 1. Full-Screen Modal Container
```html
<div id="storiesViewerModal" class="stories-viewer-modal hidden">
  <div class="stories-viewer-content">
    <!-- Stories will be loaded here -->
  </div>
</div>
```

### 2. Progress Indicators
At the top of the screen, show progress bars for each story in the current user's story reel:
```html
<div class="stories-progress-container">
  <div class="story-progress-bars">
    <!-- Progress bars for each story -->
    <div class="progress-bar-container">
      <div class="progress-bar" style="width: 50%;"></div>
    </div>
    <!-- Repeat for each story -->
  </div>
</div>
```

### 3. Story Content Area
The main area where the story content is displayed:
```html
<div class="story-content-container">
  <img src="story-image.jpg" alt="Story" class="story-image">
  <!-- or for video -->
  <video src="story-video.mp4" class="story-video" autoplay muted></video>
</div>
```

### 4. User Information Header
Display user information at the top of the story:
```html
<div class="story-header">
  <div class="user-info">
    <img src="user-avatar.jpg" alt="User" class="user-avatar">
    <span class="username">username</span>
    <span class="time-ago">2h ago</span>
  </div>
  <button class="close-stories-btn">
    <i class="fas fa-times"></i>
  </button>
</div>
```

### 5. Navigation Controls
Interactive areas for navigation:
```html
<div class="stories-navigation">
  <div class="nav-left"></div>
  <div class="nav-right"></div>
</div>
```

### 6. User Avatars Sidebar
Vertical list of user avatars on the right side:
```html
<div class="user-avatars-sidebar">
  <!-- Current user highlighted -->
  <div class="user-avatar-item active">
    <img src="current-user.jpg" alt="User">
  </div>
  <!-- Other users -->
  <div class="user-avatar-item">
    <img src="user1.jpg" alt="User">
  </div>
  <!-- Repeat for each user -->
</div>
```

## CSS Styles

### Modal Styles
```css
.stories-viewer-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: #000;
  z-index: 10000;
  display: flex;
  justify-content: center;
  align-items: center;
}

.stories-viewer-content {
  position: relative;
  width: 100%;
  height: 100%;
  max-width: 500px;
  max-height: 90vh;
  overflow: hidden;
}
```

### Progress Indicators
```css
.stories-progress-container {
  position: absolute;
  top: 20px;
  left: 0;
  right: 0;
  padding: 0 16px;
  z-index: 100;
}

.story-progress-bars {
  display: flex;
  gap: 4px;
  align-items: center;
}

.progress-bar-container {
  flex: 1;
  height: 2px;
  background: rgba(255, 255, 255, 0.4);
  border-radius: 2px;
  overflow: hidden;
}

.progress-bar {
  height: 100%;
  background: #fff;
  border-radius: 2px;
  transition: width 0.1s linear;
}
```

### Story Content
```css
.story-content-container {
  width: 100%;
  height: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  background: #000;
}

.story-image, .story-video {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
```

### User Header
```css
.story-header {
  position: absolute;
  top: 20px;
  left: 0;
  right: 0;
  padding: 0 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  z-index: 100;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: 2px solid #fff;
}

.username {
  color: #fff;
  font-weight: 600;
  font-size: 14px;
}

.time-ago {
  color: rgba(255, 255, 255, 0.8);
  font-size: 12px;
}

.close-stories-btn {
  background: rgba(0, 0, 0, 0.4);
  border: none;
  color: #fff;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  cursor: pointer;
}
```

### Navigation
```css
.stories-navigation {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  z-index: 90;
}

.nav-left, .nav-right {
  flex: 1;
  height: 100%;
  cursor: pointer;
}

.nav-left {
  background: linear-gradient(to right, rgba(0,0,0,0.3), transparent);
}

.nav-right {
  background: linear-gradient(to left, rgba(0,0,0,0.3), transparent);
}
```

### User Avatars Sidebar
```css
.user-avatars-sidebar {
  position: absolute;
  right: 20px;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  flex-direction: column;
  gap: 16px;
  z-index: 100;
}

.user-avatar-item {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid rgba(255, 255, 255, 0.4);
  cursor: pointer;
  transition: all 0.2s ease;
}

.user-avatar-item.active {
  border-color: #fff;
  transform: scale(1.2);
}

.user-avatar-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
```

## JavaScript Functionality

### Story Navigation
```javascript
// Auto-advance to next story
let storyTimer;
let currentStoryIndex = 0;
let currentStoryUserIndex = 0;

function startStoryTimer(duration = 5000) {
  clearTimeout(storyTimer);
  storyTimer = setTimeout(() => {
    nextStory();
  }, duration);
}

function pauseStoryTimer() {
  clearTimeout(storyTimer);
}

function resumeStoryTimer() {
  startStoryTimer();
}

// Navigation functions
function nextStory() {
  // Logic to go to next story
  updateProgressBars();
}

function previousStory() {
  // Logic to go to previous story
  updateProgressBars();
}

function goToUserStory(userIndex) {
  // Logic to jump to a specific user's story
  currentStoryUserIndex = userIndex;
  updateProgressBars();
}
```

### Progress Bar Updates
```javascript
function updateProgressBars() {
  // Update the progress bars to reflect current story progress
  const progressBars = document.querySelectorAll('.progress-bar');
  progressBars.forEach((bar, index) => {
    if (index < currentStoryIndex) {
      bar.style.width = '100%';
    } else if (index === currentStoryIndex) {
      bar.style.width = '50%'; // Example progress
    } else {
      bar.style.width = '0%';
    }
  });
}
```

### Touch/Swipe Gestures
```javascript
let touchStartX = 0;
let touchEndX = 0;

function handleTouchStart(e) {
  touchStartX = e.changedTouches[0].screenX;
}

function handleTouchEnd(e) {
  touchEndX = e.changedTouches[0].screenX;
  handleSwipe();
}

function handleSwipe() {
  const swipeThreshold = 50;
  
  if (touchStartX - touchEndX > swipeThreshold) {
    // Swiped left - next story
    nextStory();
  } else if (touchEndX - touchStartX > swipeThreshold) {
    // Swiped right - previous story
    previousStory();
  }
}
```

## User Experience Flow

1. User clicks "View All Stories" button
2. Modal opens with first story displayed
3. Progress bars show at top for all stories from current user
4. User information displayed at top
5. Stories auto-advance every 5 seconds
6. User can:
   - Tap left side to go to previous story
   - Tap right side to go to next story
   - Swipe left/right to navigate
   - Click on user avatars to jump to their stories
   - Click close button to exit
7. Progress bars update in real-time
8. Stories from most-chatted friends shown first

## Responsive Design

### Mobile
- Full screen takeover
- Large touch targets for navigation
- Vertical list of user avatars on right side

### Tablet/Desktop
- Centered modal with max width
- Same navigation principles
- Possibly larger user avatars sidebar

## Accessibility Considerations

1. Keyboard navigation support
2. Screen reader compatibility
3. High contrast mode support
4. Reduced motion preferences
5. Keyboard shortcuts:
   - Arrow keys for navigation
   - Escape to close
   - Space to pause/resume

## Performance Optimization

1. Lazy loading of story content
2. Preloading of next/previous stories
3. Efficient progress bar animations
4. Memory management for large numbers of stories
5. Caching of user avatars
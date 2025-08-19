<?php
// FILE: profile_setup.php
// PURPOSE: Secure profile completion with image upload
// FEATURES: Live username validation, drag-and-drop image upload, responsive design

require_once 'includes/config.php';
require_once 'includes/advanced_security.php';

$security = new AdvancedSecurity($conn);

// Security checks
if (!isset($_SESSION['verified_phone'])) {
    header("Location: index.php");
    exit();
}

$phone = $_SESSION['verified_phone'];

// Initialize variables
$error = '';
$username = '';
$bio = '';
$profile_pic = 'default.jpg';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid form submission";
    } else {
        $username = $security->sanitizeInput($_POST['username'], 'string');
        $bio = $security->sanitizeInput($_POST['bio'], 'string');
        
        // Validate username
        if (empty($username)) {
            $error = "Username is required";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $error = "Username must be 3-20 characters (letters, numbers, _)";
        } else {
            // Check username availability
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                $error = "Username already taken";
            } else {
                // Handle file upload
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $upload_result = validateAndUploadImage(
                        $_FILES['profile_pic'],
                        'assets/uploads/profiles/',
                        ['jpg', 'jpeg', 'png', 'webp'],
                        5 * 1024 * 1024 // 5MB
                    );
                    
                    if ($upload_result['success']) {
                        $profile_pic = $upload_result['filename'];
                    } else {
                        $error = $upload_result['error'];
                    }
                }
                
                // Create user if no errors
                if (empty($error)) {
                    $stmt = $conn->prepare("INSERT INTO users 
                                          (phone_number, username, profile_pic, bio, created_at) 
                                          VALUES (?, ?, ?, ?, NOW())");
                    $stmt->bind_param("ssss", $phone, $username, $profile_pic, $bio);
                    
                    if ($stmt->execute()) {
                        $user_id = $stmt->insert_id;
                        $_SESSION['user_id'] = $user_id;
                        
                        // Cleanup session
                        unset($_SESSION['verified_phone']);
                        unset($_SESSION['register_phone']);
                        
                        // Log successful registration
                        $security->logSecurityEvent('registration_complete', [
                            'user_id' => $user_id,
                            'username' => $username
                        ]);
                        
                        header("Location: dashboard.php");
                        exit();
                    } else {
                        $error = "Error creating profile: " . $conn->error;
                    }
                }
            }
        }
    }
}

// Generate CSRF token
$csrf_token = $security->generateCSRFToken();

function validateAndUploadImage($file, $target_dir, $allowed_exts, $max_size) {
    $result = ['success' => false, 'filename' => '', 'error' => ''];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'Upload error';
        return $result;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts)) {
        $result['error'] = 'Invalid file type';
        return $result;
    }
    if ($file['size'] > $max_size) {
        $result['error'] = 'File too large';
        return $result;
    }
    $filename = uniqid('profile_', true) . '.' . $ext;
    $target_file = $target_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        $result['error'] = 'Failed to save file';
        return $result;
    }
    $result['success'] = true;
    $result['filename'] = $filename;
    return $result;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile | AkabixChat</title>
    <style>
        :root {
            --primary: #4a6bff;
            --primary-light: #f0f3ff;
            --error: #e74c3c;
            --success: #2ecc71;
            --text: #2d3748;
            --text-light: #718096;
            --border: #e2e8f0;
        }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(135deg, #f5f7fb 0%, #e4e8f0 100%);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text);
        }
        .container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            padding: 40px;
            width: 100%;
            max-width: 500px;
            margin: 20px;
        }
        .logo {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 5px;
            text-align: center;
            background: linear-gradient(90deg, var(--primary) 0%, #6a5acd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 30px;
            text-align: center;
        }
        .error {
            background: #fff0f0;
            color: var(--error);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid #ffdfdf;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s;
        }
        input[type="text"]:focus, textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        .upload-area {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px;
            border: 2px dashed var(--border);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
            text-align: center;
        }
        .upload-area:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }
        .upload-area.active {
            border-color: var(--primary);
            background: var(--primary-light);
        }
        .upload-icon {
            font-size: 40px;
            color: var(--primary);
            margin-bottom: 10px;
        }
        .upload-text {
            color: var(--text-light);
        }
        .preview-container {
            display: none;
            text-align: center;
            margin-bottom: 20px;
        }
        .preview-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }
        .username-feedback {
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }
        .username-feedback.available {
            color: var(--success);
        }
        .username-feedback.taken {
            color: var(--error);
        }
        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 14px;
            width: 100%;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #3a5bef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 107, 255, 0.3);
        }
        @media (max-width: 480px) {
            .container {
                padding: 30px;
                margin: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">AkabixChat</div>
        <div class="title">Complete Your Profile</div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" 
                       value="<?php echo htmlspecialchars($username); ?>" 
                       required pattern="[a-zA-Z0-9_]{3,20}"
                       title="3-20 characters (letters, numbers, underscores)">
                <div id="usernameFeedback" class="username-feedback"></div>
            </div>
            
            <div class="form-group">
                <label for="bio">About You (Optional)</label>
                <textarea id="bio" name="bio" placeholder="Tell others about yourself"><?php echo htmlspecialchars($bio); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Profile Picture</label>
                <div class="upload-area" id="uploadArea">
                    <div class="upload-icon">📷</div>
                    <div class="upload-text">
                        <div>Drag & drop photo here</div>
                        <small>or click to browse (JPG, PNG, WEBP)</small>
                    </div>
                    <input type="file" name="profile_pic" id="profilePic" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="preview-container" id="previewContainer">
                    <img src="" class="preview-image" id="previewImage" alt="Profile preview">
                    <div><small>Click to change photo</small></div>
                </div>
            </div>
            
            <button type="submit" class="btn">Finish Setup</button>
        </form>
    </div>

    <script>
        // Live Username Validation
        const usernameInput = document.getElementById('username');
        const usernameFeedback = document.getElementById('usernameFeedback');
        
        usernameInput.addEventListener('input', debounce(() => {
            const username = usernameInput.value.trim();
            
            if (username.length >= 3 && /^[a-zA-Z0-9_]{3,20}$/.test(username)) {
                fetch(`includes/check_username.php?username=${encodeURIComponent(username)}`)
                    .then(response => response.json())
                    .then(data => {
                        usernameFeedback.style.display = 'block';
                        usernameFeedback.className = `username-feedback ${data.available ? 'available' : 'taken'}`;
                        usernameFeedback.textContent = data.message;
                    });
            } else {
                usernameFeedback.style.display = 'none';
            }
        }, 500));
        
        function debounce(func, timeout = 300) {
            let timer;
            return (...args) => {
                clearTimeout(timer);
                timer = setTimeout(() => { func.apply(this, args); }, timeout);
            };
        }

        // Image Upload Handling
        const uploadArea = document.getElementById('uploadArea');
        const profilePic = document.getElementById('profilePic');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');
        
        // Click handler
        uploadArea.addEventListener('click', () => profilePic.click());
        
        // File selection handler
        profilePic.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    uploadArea.style.display = 'none';
                    previewContainer.style.display = 'block';
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        // Click to change image
        previewImage.addEventListener('click', () => profilePic.click());
        
        // Drag and drop handlers
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            uploadArea.classList.add('active');
        }
        
        function unhighlight() {
            uploadArea.classList.remove('active');
        }
        
        // Handle dropped files
        uploadArea.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                profilePic.files = files;
                const event = new Event('change');
                profilePic.dispatchEvent(event);
            }
        });
    </script>
</body>
</html>
<?php
// FILE: verify.php
// PURPOSE: Secure OTP verification with rate limiting
// FEATURES: Auto-OTP submission, resend cooldown, device fingerprinting

require_once 'includes/config.php';
require_once 'includes/advanced_security.php';

$security = new AdvancedSecurity($conn);

// Security checks
if (!isset($_SESSION['register_phone']) && !isset($_SESSION['login_phone'])) {
    header("Location: index.php");
    exit();
}

$phone = $_SESSION['register_phone'] ?? $_SESSION['login_phone'];
$is_new_user = isset($_SESSION['register_phone']);

// Initialize variables
$error = '';
$success = '';
$otp = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid form submission";
    } else {
        if (isset($_POST['verify'])) {
            // Verify OTP
            $otp = $security->sanitizeInput($_POST['otp'], 'string');
            
            // Get latest OTP
            $stmt = $conn->prepare("SELECT otp_code, expiry_time, is_verified 
                                   FROM otp_verifications 
                                   WHERE phone_number = ? 
                                   ORDER BY id DESC LIMIT 1");
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                
                // Check if already verified
                if ($row['is_verified']) {
                    $error = "This OTP has already been used";
                }
                // Check if expired
                elseif (strtotime($row['expiry_time']) < time()) {
                    $error = "OTP has expired. Please request a new one.";
                }
                // Check if matches
                elseif ($row['otp_code'] !== $otp) {
                    $error = "Incorrect OTP code";
                    $security->logSecurityEvent('otp_failed', [
                        'phone' => $phone,
                        'attempt' => $otp
                    ]);
                }
                // Successful verification
                else {
                    // Mark as verified
                    $conn->query("UPDATE otp_verifications SET is_verified = 1 
                                 WHERE phone_number = '$phone' AND otp_code = '$otp'");
                    
                    if ($is_new_user) {
                        // New user - redirect to profile setup
                        $_SESSION['verified_phone'] = $phone;
                        header("Location: profile_setup.php");
                        exit();
                    } else {
                        // Existing user - log them in and go to dashboard
                        $user = $conn->query("SELECT user_id FROM users WHERE phone_number = '$phone'")->fetch_assoc();
                        $_SESSION['user_id'] = $user['user_id'];
                        $security->logSecurityEvent('login_success', [
                            'phone' => $phone
                        ]);
                        header("Location: dashboard.php");
                        exit();
                    }
                }
            } else {
                $error = "OTP not found. Please request a new one.";
            }
        } 
        elseif (isset($_POST['resend'])) {
            // Resend OTP with rate limiting
            if (!$security->rateLimitRequest('otp_resend', true)) {
                $error = "Too many resend attempts. Please wait.";
            } else {
                $new_otp = rand(100000, 999999);
                $expiry = date('Y-m-d H:i:s', strtotime('+1 minutes'));
                
                // Store new OTP
                $stmt = $conn->prepare("INSERT INTO otp_verifications 
                                       (phone_number, otp_code, expiry_time, ip_address) 
                                       VALUES (?, ?, ?, ?)");
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error); // This will show the real error message
                }
                $stmt->bind_param("ssss", $phone, $new_otp, $expiry, $_SERVER['REMOTE_ADDR']);
                
                if ($stmt->execute()) {
                    // In production: Send via SMS gateway
                    // $this->sendSMS($phone, "Your new AkabixChat code: $new_otp");
                    
                    $success = "New OTP sent to your phone. DEBUG: $new_otp";
                    $_SESSION['otp_expiry'] = $expiry;
                } else {
                    $error = "Failed to resend OTP. Please try again.";
                }
            }
        }
    }
}

// Get OTP expiry time
$expiry_time = $_SESSION['otp_expiry'] ?? date('Y-m-d H:i:s', strtotime('+1 minutes'));
$expiry_iso = date('c', strtotime($expiry_time));

// Generate CSRF token
$csrf_token = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Number | AkabixChat</title>
    <style>
        :root {
            --primary: #4a6bff;
            --primary-light: #f0f3ff;
            --error: #e74c3c;
            --success: #2ecc71;
            --text: #2d3748;
            --text-light: #718096;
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
            max-width: 450px;
            margin: 20px;
            text-align: center;
        }
        .logo {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary) 0%, #6a5acd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .title {
            font-size: 18px;
            margin-bottom: 30px;
            color: var(--text-light);
        }
        .phone-display {
            background: var(--primary-light);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 30px;
            font-weight: 600;
            color: var(--primary);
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
        .success {
            background: #f0fff4;
            color: var(--success);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid #c6f6d5;
        }
        .otp-container {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .otp-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        .timer {
            color: var(--text-light);
            margin-bottom: 20px;
            font-size: 14px;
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
            margin-bottom: 15px;
        }
        .btn:hover {
            background: #3a5bef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 107, 255, 0.3);
        }
        .btn-resend {
            background: white;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        .btn-resend:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        @media (max-width: 480px) {
            .container {
                padding: 30px;
                margin: 15px;
            }
            .otp-input {
                width: 40px;
                height: 50px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">AkabixChat</div>
        <div class="title">Enter the 6-digit verification code</div>
        
        <div class="phone-display"><?php echo htmlspecialchars($phone); ?></div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="otp-container">
                <input type="text" name="otp1" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input" autofocus>
                <input type="text" name="otp2" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input">
                <input type="text" name="otp3" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input">
                <input type="text" name="otp4" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input">
                <input type="text" name="otp5" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input">
                <input type="text" name="otp6" maxlength="1" pattern="\d" inputmode="numeric" class="otp-input">
                <input type="hidden" name="otp" id="fullOtp">
            </div>
            
            <div class="timer" id="timer">
                Code expires in <span id="countdown">05:00</span>
            </div>
            
            <button type="submit" name="verify" class="btn">Verify</button>
            <button type="submit" name="resend" class="btn btn-resend" id="resendBtn" disabled>
                Resend Code
            </button>
        </form>
    </div>

    <script>
        // OTP Input Handling
        const inputs = document.querySelectorAll('.otp-input');
        const fullOtp = document.getElementById('fullOtp');
        
        // Auto-focus and move between inputs
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                if (input.value.length === 1) {
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    } else {
                        input.blur();
                    }
                }
                updateFullOtp();
            });
            
            // Handle backspace
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && input.value === '' && index > 0) {
                    inputs[index - 1].focus();
                }
                updateFullOtp();
            });
            
            // Handle paste
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasteData = e.clipboardData.getData('text');
                if (/^\d{6}$/.test(pasteData)) {
                    inputs.forEach((inp, i) => {
                        inp.value = pasteData[i] || '';
                    });
                    updateFullOtp();
                    inputs[5].focus();
                }
            });
        });
        
        function updateFullOtp() {
            fullOtp.value = Array.from(inputs).map(i => i.value).join('');
        }

        // Countdown Timer
        const expiryTime = new Date("<?php echo $expiry_iso; ?>").getTime();
        const resendBtn = document.getElementById('resendBtn');
        
        function updateTimer() {
            const now = new Date().getTime();
            const distance = expiryTime - now;
            
            if (distance < 0) {
                document.getElementById('countdown').textContent = "00:00";
                resendBtn.disabled = false;
                resendBtn.textContent = "Resend Code";
                return;
            }
            
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            document.getElementById('countdown').textContent = 
                `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            
            setTimeout(updateTimer, 1000);
        }
        
        updateTimer();

        // Auto-submit when all fields are filled
        inputs[5].addEventListener('input', (e) => {
            if (e.target.value.length === 1) {
                const allFilled = Array.from(inputs).every(i => i.value.length === 1);
                if (allFilled) {
                    document.querySelector('form').submit();
                }
            }
        });
    </script>
</body>
</html>
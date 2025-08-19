<?php
// FILE: index.php
// PURPOSE: Secure phone number entry with country code detection
// FEATURES: Automatic country detection, rate limiting, bot protection

require_once 'includes/config.php';
require_once 'includes/advanced_security.php';

$security = new AdvancedSecurity($conn);
$error = '';
$phone = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid form submission";
    } else {
        // Sanitize and validate input
        $country_code = $security->sanitizeInput($_POST['country_code'], 'string');
        $phone_number = $security->sanitizeInput($_POST['phone'], 'string');

        // Full phone number (with +)
        $phone = $country_code . $phone_number;

        // Validate phone format
        if (!preg_match('/^\+\d{10,15}$/', $phone)) {
            $error = "Invalid phone number format";
        } else {
            // Check rate limits
            if (!$security->rateLimitRequest('phone_submission', true)) {
                $error = "Too many attempts. Please wait a few minutes.";
            } else {
                // Check if user exists
                if (!$conn) {
                    die("Database connection failed: " . mysqli_connect_error());
                }
                error_log("PHONE: " . $phone); // Debug phone value

                $stmt = $conn->prepare("SELECT user_id FROM users WHERE phone_number = ?");
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error); // This will show the real error message
                }
                $stmt->bind_param("s", $phone);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    // Existing user - prepare for login
                    $_SESSION['login_phone'] = $phone;
                    header("Location: verify.php");
                    exit();
                } else {
                    // New user - prepare for registration
                    $_SESSION['register_phone'] = $phone;
                    header("Location: verify.php");
                    exit();
                }
            }
        }
    }
}

// Generate CSRF token
$csrf_token = $security->generateCSRFToken();

// Detect user's country
$user_country = "ug"; // Default to Uganda
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to AkabixChat</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.min.css">
    <style>
        :root {
            --primary: #4a6bff;
            --primary-light: #f0f3ff;
            --error: #e74c3c;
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
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(90deg, var(--primary) 0%, #6a5acd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .tagline {
            color: var(--text-light);
            margin-bottom: 30px;
            font-size: 16px;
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
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        .phone-input {
            position: relative;
        }
        .phone-input input {
            width: 100%;
            padding: 14px 16px 14px 60px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s;
        }
        .phone-input input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        .iti {
            width: 100%;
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
            margin-top: 10px;
        }
        .btn:hover {
            background: #3a5bef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 107, 255, 0.3);
        }
        .legal {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 20px;
            line-height: 1.5;
        }
        .legal a {
            color: var(--primary);
            text-decoration: none;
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
        <div class="tagline">Connect with friends securely using your phone number</div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <div class="phone-input">
                    <input type="tel" id="phone" name="phone" required>
                    <input type="hidden" id="country_code" name="country_code">
                </div>
            </div>
            
            <button type="submit" class="btn">Continue</button>
            
            <div class="legal">
                By continuing, you agree to our <a href="#">Terms of Service</a> and 
                <a href="#">Privacy Policy</a>, including our use of cookies.
            </div>
        </form>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
    <script>
        // Initialize phone input
        const phoneInput = document.querySelector("#phone");
        const countryCodeInput = document.querySelector("#country_code");
        
        const iti = window.intlTelInput(phoneInput, {
            initialCountry: "<?php echo $user_country; ?>",
            preferredCountries: ["ug", "ke", "tz", "rw", "us", "gb"],
            separateDialCode: true,
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
        });
        
        // Update hidden field with full international number
        phoneInput.addEventListener('input', function() {
            countryCodeInput.value = "+" + iti.getSelectedCountryData().dialCode;
        });
        
        // Set initial value
        countryCodeInput.value = "+" + iti.getSelectedCountryData().dialCode;
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            if (!phoneInput.value.trim()) {
                e.preventDefault();
                alert('Please enter your phone number');
                phoneInput.focus();
            }
        });
    </script>
</body>
</html>
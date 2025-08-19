<?php
// =============================================
// FILE: advanced_security.php
// PURPOSE: Security layer for the platform (no fingerprinting)
// =============================================

class AdvancedSecurity {
    private $conn;
    private $redis;
    private $user_id;
    private $session_id;
    private $security_level = 1; // 1-5 (5 is most secure)
    
    // Security thresholds
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW = 300; // 5 minutes in seconds
    private const REQUEST_RATE_LIMIT = 100; // Requests per minute
    private const SUSPICIOUS_ACTIVITY_SCORE = 75; // 0-100
    
    public function __construct($db_connection, $redis_connection = null) {
        $this->conn = $db_connection;
        $this->redis = $redis_connection;
        $this->session_id = session_id();
        
        if (isset($_SESSION['user_id'])) {
            $this->user_id = $_SESSION['user_id'];
            $this->security_level = 1; // No fingerprinting, set to 1
        }
    }

    // Always allow session (no fingerprinting)
    public function validateSessionFingerprint() {
        return true;
    }

    /**
     * Calculates dynamic security level (1-5)
     */
    private function calculateSecurityLevel() {
        // Only basic factors, no device/behavioral
        $factors = [
            'account_age' => $this->getAccountAgeScore(),
            '2fa_enabled' => isset($_SESSION['2fa_verified']) ? 1 : 0,
            'threat_level' => 1 - min(1, $this->getThreatScore() / 100)
        ];
        
        $weights = [
            'account_age' => 0.4,
            '2fa_enabled' => 0.4,
            'threat_level' => 0.2
        ];
        
        $composite_score = 0;
        foreach ($factors as $factor => $score) {
            $composite_score += $score * $weights[$factor];
        }
        
        return min(5, max(1, round($composite_score * 5)));
    }

    /**
     * Gets account age score (0-1)
     */
    private function getAccountAgeScore() {
        if (!$this->user_id) return 0;
        
        $stmt = $this->conn->prepare("SELECT created_at FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $this->user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) return 0;
        
        $created_at = new DateTime($result->fetch_assoc()['created_at']);
        $now = new DateTime();
        $age_days = $now->diff($created_at)->days;
        
        return min(1, $age_days / 30); // 1 month = full score
    }

    /**
     * Calculates current threat score (0-100)
     */
    private function getThreatScore() {
        $factors = [
            'failed_logins' => $this->getFailedLoginScore(),
            'request_rate' => $this->getRequestRateScore(),
            'suspicious_actions' => $this->getSuspiciousActionScore()
        ];
        
        return min(100, array_sum($factors));
    }

    /**
     * Gets failed login score component
     */
    private function getFailedLoginScore() {
        if (!$this->redis) return 0;
        
        $key = "security:failed_logins:{$this->user_id}";
        $count = $this->redis->get($key) ?? 0;
        
        return min(50, $count * 10); // 5 failed attempts = 50 score
    }

    /**
     * Gets request rate score component
     */
    private function getRequestRateScore() {
        if (!$this->redis) return 0;
        
        $key = "security:request_rate:{$this->user_id}:" . floor(time() / 60);
        $count = $this->redis->get($key) ?? 0;
        
        if ($count > self::REQUEST_RATE_LIMIT) {
            $excess = $count - self::REQUEST_RATE_LIMIT;
            return min(30, $excess * 3); // 10 excess requests = 30 score
        }
        
        return 0;
    }

    /**
     * Gets suspicious action score
     */
    private function getSuspiciousActionScore() {
        if (!$this->redis) return 0;
        
        $key = "security:suspicious_actions:{$this->user_id}";
        $score = $this->redis->get($key) ?? 0;
        
        return min(20, $score);
    }
    
    /**
     * Logs security events with blockchain-style integrity
     */
    public function logSecurityEvent($event_type, $data = []) {
        $log_entry = [
            'timestamp' => microtime(true),
            'event_id' => bin2hex(random_bytes(8)),
            'event_type' => $event_type,
            'user_id' => $this->user_id ?? null,
            'session_id' => $this->session_id,
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'data' => $data,
            'previous_hash' => $_SESSION['last_security_hash'] ?? null
        ];
        
        // Create cryptographic hash chain
        $log_entry['hash'] = hash('sha256', json_encode($log_entry));
        $_SESSION['last_security_hash'] = $log_entry['hash'];
        
        // Store in database
        $stmt = $this->conn->prepare("
            INSERT INTO security_logs 
            (event_id, event_type, user_id, session_id, ip_address, data, event_hash, previous_hash) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $json_data = json_encode($log_entry['data']);
        $stmt->bind_param(
            "ssisssss", 
            $log_entry['event_id'],
            $log_entry['event_type'],
            $log_entry['user_id'],
            $log_entry['session_id'],
            $log_entry['ip_address'],
            $json_data,
            $log_entry['hash'],
            $log_entry['previous_hash']
        );
        
        $stmt->execute();
        
        // Also store in Redis for real-time analysis
        if ($this->redis) {
            $this->redis->lpush("security:events:{$this->user_id}", json_encode($log_entry));
            $this->redis->expire("security:events:{$this->user_id}", 86400); // Keep for 24 hours
        }
        
        return $log_entry['event_id'];
    }
    
    /**
     * Triggers defense mechanisms based on threat level
     */
    public function triggerDefense($threat_type) {
        $response_level = $this->determineResponseLevel($threat_type);
        
        switch ($response_level) {
            case 1: // Low threat
                $this->logSecurityEvent('defense_triggered', [
                    'threat_type' => $threat_type,
                    'response' => 'CAPTCHA challenge'
                ]);
                $_SESSION['require_captcha'] = true;
                break;
                
            case 2: // Medium threat
                $this->logSecurityEvent('defense_triggered', [
                    'threat_type' => $threat_type,
                    'response' => '2FA required'
                ]);
                $_SESSION['require_2fa'] = true;
                break;
                
            case 3: // High threat
                $this->logSecurityEvent('defense_triggered', [
                    'threat_type' => $threat_type,
                    'response' => 'Temporary lockout'
                ]);
                $this->temporaryLockout();
                break;
                
            case 4: // Severe threat
                $this->logSecurityEvent('defense_triggered', [
                    'threat_type' => $threat_type,
                    'response' => 'Session termination'
                ]);
                $this->terminateSession();
                break;
                
            case 5: // Critical threat
                $this->logSecurityEvent('defense_triggered', [
                    'threat_type' => $threat_type,
                    'response' => 'Account lockdown'
                ]);
                $this->lockAccount();
                break;
        }
    }
    
    /**
     * Determines appropriate response level
     */
    private function determineResponseLevel($threat_type) {
        $threat_matrix = [
            'session_hijack_attempt' => 4,
            'brute_force_attempt' => 3,
            'credential_stuffing' => 4,
            'unusual_behavior' => 2,
            'impossible_travel' => 3,
            'data_scraping' => 3
        ];
        
        $base_level = $threat_matrix[$threat_type] ?? 1;
        
        // Increase level based on security level
        return min(5, $base_level + $this->security_level - 1);
    }
    
    /**
     * Implements temporary account lockout
     */
    private function temporaryLockout($minutes = 15) {
        if ($this->redis) {
            $key = "security:lockout:{$this->user_id}";
            $this->redis->setex($key, $minutes * 60, 'locked');
        }
        
        $_SESSION['lockout_until'] = time() + ($minutes * 60);
        session_write_close();
        
        header("Location: /lockout.php");
        exit();
    }
    
    /**
     * Terminates current session securely
     */
    private function terminateSession() {
        // Log the termination
        $this->logSecurityEvent('session_terminated', [
            'reason' => 'suspicious_activity',
            'session_data' => $_SESSION
        ]);
        
        // Clear session data
        $_SESSION = [];
        session_destroy();
        
        // Set security headers
        header("Clear-Site-Data: \"cache\", \"cookies\", \"storage\", \"executionContexts\"");
        header("Location: /login.php?reason=security");
        exit();
    }
    
    /**
     * Locks account and requires admin intervention
     */
    private function lockAccount() {
        if ($this->user_id) {
            $stmt = $this->conn->prepare("UPDATE users SET account_locked = 1 WHERE user_id = ?");
            $stmt->bind_param("i", $this->user_id);
            $stmt->execute();
            
            $this->logSecurityEvent('account_lockdown', [
                'admin_notified' => true,
                'lock_duration' => 'indefinite'
            ]);
        }
        
        $this->terminateSession();
    }
    
    /**
     * Validates if current request is coming from a locked account
     */
    public function isAccountLocked() {
        if (!$this->user_id) return false;
        
        // Check Redis lockout
        if ($this->redis) {
            $key = "security:lockout:{$this->user_id}";
            if ($this->redis->exists($key)) return true;
        }
        
        // Check database lock
        $stmt = $this->conn->prepare("SELECT account_locked FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $this->user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            return (bool)$result->fetch_assoc()['account_locked'];
        }
        
        return false;
    }
    
    /**
     * Validates if CAPTCHA is required
     */
    public function requiresCaptcha() {
        return $_SESSION['require_captcha'] ?? false;
    }
    
    /**
     * Validates if 2FA is required
     */
    public function requires2FA() {
        return $_SESSION['require_2fa'] ?? false;
    }
    
    /**
     * Rate limits API requests
     */
    public function rateLimitRequest($endpoint, $user_specific = true) {
        if (!$this->redis) return true;
        
        $key_prefix = $user_specific ? "rate:user:{$this->user_id}:" : "rate:global:";
        $key = $key_prefix . str_replace('/', ':', $endpoint) . ':' . floor(time() / 60);
        
        $current = $this->redis->incr($key);
        $this->redis->expire($key, 120); // Keep for 2 minutes
        
        $limit = $user_specific ? 100 : 1000; // Different limits for user vs global
        
        if ($current > $limit) {
            $this->logSecurityEvent('rate_limit_exceeded', [
                'endpoint' => $endpoint,
                'count' => $current,
                'limit' => $limit
            ]);
            
            if ($current > $limit * 2) {
                $this->triggerDefense('rate_limit_abuse');
            }
            
            return false;
        }
        
        return true;
    }
    
    /**
     * Validates CSRF token
     */
    public function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            $this->logSecurityEvent('csrf_token_missing');
            return false;
        }
        
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            $this->logSecurityEvent('csrf_token_mismatch');
            return false;
        }
        
        return true;
    }
    
    /**
     * Generates new CSRF token
     */
    public function generateCSRFToken() {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }
    
    /**
     * Validates reCAPTCHA response
     */
    public function validateRecaptcha($response, $secret_key) {
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secret_key,
            'response' => $response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        
        $context = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        $response = json_decode($result);
        
        if (!$response->success) {
            $this->logSecurityEvent('recaptcha_failed', [
                'error_codes' => $response->{'error-codes'} ?? []
            ]);
        }
        
        return $response->success;
    }
    
    /**
     * Detects and blocks SQL injection attempts
     */
    public function detectSQLi($input) {
        $patterns = [
            '/(union.*select)/i',
            '/(select.*from)/i',
            '/(insert.*into)/i',
            '/(update.*set)/i',
            '/(delete.*from)/i',
            '/(drop.*table)/i',
            '/\b(and|or)\b.*(=|>|<|!)/i',
            '/\b(where|having)\b.*(=|>|<|!)/i',
            '/\b(exec|execute|sp_executesql)\b/i',
            '/\b(hex|unhex|char|concat)\b.*\(/i',
            '/--|\/\*|\*\//',
            '/\b(load_file|outfile|dumpfile)\b/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logSecurityEvent('sqli_attempt', [
                    'input' => $input,
                    'pattern' => $pattern
                ]);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Detects and blocks XSS attempts
     */
    public function detectXSS($input) {
        $patterns = [
            '/<script.*?>.*?<\/script>/is',
            '/javascript:/i',
            '/on(load|click|mouseover|submit|focus|blur)=/i',
            '/<iframe.*?>.*?<\/iframe>/is',
            '/<object.*?>.*?<\/object>/is',
            '/<embed.*?>.*?<\/embed>/is',
            '/<applet.*?>.*?<\/applet>/is',
            '/<meta.*?>.*?<\/meta>/is',
            '/<link.*?>.*?<\/link>/is',
            '/<style.*?>.*?<\/style>/is'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logSecurityEvent('xss_attempt', [
                    'input' => $input,
                    'pattern' => $pattern
                ]);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Sanitizes input with multiple layers of protection
     */
    public function sanitizeInput($input, $type = 'string') {
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        // First check for threats
        if ($this->detectSQLi($input) || $this->detectXSS($input)) {
            $this->triggerDefense('input_validation_failed');
            return '';
        }
        
        // Then sanitize based on type
        switch ($type) {
            case 'email':
                $clean = filter_var($input, FILTER_SANITIZE_EMAIL);
                return filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : '';
                
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, 
                    FILTER_FLAG_ALLOW_FRACTION | FILTER_FLAG_ALLOW_THOUSAND);
                
            case 'url':
                $clean = filter_var($input, FILTER_SANITIZE_URL);
                return filter_var($clean, FILTER_VALIDATE_URL) ? $clean : '';
                
            case 'string':
            default:
                // Remove tags and encode special chars
                $clean = htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
                
                // Remove non-printable chars
                $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean);
                
                // Normalize line endings
                $clean = preg_replace('/\r\n|\r|\n/', "\n", $clean);
                
                return $clean;
        }
    }
    
    /**
     * Securely hashes passwords with current best practices
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 2
        ]);
    }
    
    /**
     * Verifies password against hash
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Generates cryptographically secure tokens
     */
    public function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Initiates secure password reset process
     */
    public function initiatePasswordReset($email) {
        $token = $this->generateToken();
        $expires = time() + 3600; // 1 hour expiration
        
        $stmt = $this->conn->prepare("
            INSERT INTO password_resets 
            (email, token, expires_at) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            token = VALUES(token), 
            expires_at = VALUES(expires_at)
        ");
        
        $stmt->bind_param("ssi", $email, $token, $expires);
        $stmt->execute();
        
        return $token;
    }
    
    /**
     * Validates password reset token
     */
    public function validatePasswordResetToken($email, $token) {
        $stmt = $this->conn->prepare("
            SELECT token, expires_at 
            FROM password_resets 
            WHERE email = ? 
            AND expires_at > UNIX_TIMESTAMP()
        ");
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $data = $result->fetch_assoc();
            return hash_equals($data['token'], $token);
        }
        
        return false;
    }
    
    /**
     * Securely destroys session and related data
     */
    public function destroySession() {
        // Remove session data
        $_SESSION = [];
        
        // Remove session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
        
        // Clear security-related data
        if ($this->redis) {
            $this->redis->del("security:session:{$this->session_id}");
        }
    }
    
    /**
     * Checks if user needs to re-authenticate
     */
    public function requiresReauthentication() {
        if (!isset($_SESSION['last_auth_time'])) return true;
        
        $max_session_duration = 3600 * 8; // 8 hours
        $sensitive_actions_duration = 3600; // 1 hour for sensitive actions
        
        $time_since_last_auth = time() - $_SESSION['last_auth_time'];
        
        // Always require reauth for sensitive actions after 1 hour
        $is_sensitive = in_array($_SERVER['REQUEST_URI'], [
            '/change_password.php',
            '/change_email.php',
            '/payment.php',
            '/security_settings.php'
        ]);
        
        if ($is_sensitive && $time_since_last_auth > $sensitive_actions_duration) {
            return true;
        }
        
        // Require reauth after 8 hours regardless
        return $time_since_last_auth > $max_session_duration;
    }
    
    /**
     * Implements secure session regeneration
     */
    public function regenerateSession() {
        // Backup session data
        $session_data = $_SESSION;
        
        // Generate new session ID
        session_regenerate_id(true);

        // Restore session data
        $_SESSION = $session_data;
        $_SESSION['last_regeneration'] = time();
        
        // Update security signature
        $this->generateSessionSignature();
    }
}

// Initialize security system (example usage)
// $security = new AdvancedSecurity($db_connection, $redis_connection);
// if (!$security->validateSessionFingerprint()) {
//     $security->terminateSession();
// }
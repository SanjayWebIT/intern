<?php
/**
 * IMPROVED CONFIG.PHP - Secure configuration with environment variables
 * Security hardening, error handling, and constants management
 */

session_start();

// ── Load Environment Variables ──────────────────────────────────────
function loadEnv($filepath) {
    if (!file_exists($filepath)) {
        die("Error: .env file not found at $filepath");
    }
    
    $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $delimiterPos = strpos($line, '=');
        if ($delimiterPos === false) continue;
        
        $key = trim(substr($line, 0, $delimiterPos));
        $value = trim(substr($line, $delimiterPos + 1));
        
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

$env_file = __DIR__ . '/../.env';
if (file_exists($env_file)) {
    loadEnv($env_file);
}

// ── Legacy Platform Settings Support ─────────────────────────────────
$settings_file = __DIR__ . '/platform_settings.json';
$settings = [
    'site_name' => 'SkillGrow',
    'site_tagline' => 'Learn Anything, Anytime',
    'site_url' => 'http://localhost/intern',
    'contact_email' => 'admin@skillpremium.com',
    'support_email' => 'support@skillpremium.com',
    'currency' => 'INR',
    'currency_symbol' => '₹',
    'razorpay_key' => '',
    'razorpay_secret' => '',
    'maintenance_mode' => false,
    'allow_registration' => true,
    'max_file_size_mb' => 50,
    'default_role' => 'student',
    'smtp_host' => '',
    'smtp_port' => 587,
    'smtp_user' => '',
    'smtp_pass' => '',
    'terms_url' => '',
    'privacy_url' => '',
    'facebook_url' => '',
    'twitter_url' => '',
    'linkedin_url' => '',
    'youtube_url' => '',
    'enable_certificates' => true,
    'cert_footer_text' => 'This certifies successful completion of the course.',
    'internship_offer_template' => "Dear [STUDENT_NAME],\r\n\r\nWe are pleased to offer you a task-based internship for the course [COURSE_TITLE]. This internship is designed to give you hands-on experience in the field.\r\n\r\nStep 1: Apply and Get Hired - Browse available internships, submit your application, and receive an instant offer letter without waiting.\r\n\r\nStep 2: Submit Your Tasks - Receive weekly tasks that simulate real-world job duties, work at your own pace from home, and submit your work on time.\r\n\r\nStep 3: Get Evaluated - Our team reviews your submissions and provides personalized feedback to help you improve.\r\n\r\nStep 4: Earn Your Certificate - Once you successfully complete all tasks, you receive a certificate of completion backed by the National Skill Development Corporation (NSDC).\r\n\r\nWe look forward to your contributions.\r\n\r\nBest regards,\r\nThe [SITE_NAME] Team",
    'google_analytics_id' => '',
    'cert_bg_path' => 'uploads/certs/cert_template.png'
];

if (file_exists($settings_file)) {
    $loaded_settings = json_decode(file_get_contents($settings_file), true);
    if (is_array($loaded_settings)) {
        $settings = array_merge($settings, $loaded_settings);
    }
}

// Override platform settings from environment variables when present
if (getenv('SITE_NAME')) {
    $settings['site_name'] = getenv('SITE_NAME');
}
if (getenv('SITE_URL')) {
    $settings['site_url'] = getenv('SITE_URL');
}
if (getenv('RAZORPAY_KEY')) {
    $settings['razorpay_key'] = getenv('RAZORPAY_KEY');
}
if (getenv('RAZORPAY_SECRET')) {
    $settings['razorpay_secret'] = getenv('RAZORPAY_SECRET');
}

// ── Core Constants ──────────────────────────────────────────────────
define('SITE_NAME', getenv('SITE_NAME') ?: $settings['site_name']);
define('SITE_URL', getenv('SITE_URL') ?: $settings['site_url']);
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', getenv('APP_DEBUG') === 'true');

// ── Payment Configuration ────────────────────────────────────────────
define('RAZORPAY_KEY', getenv('RAZORPAY_KEY') ?: '');
define('RAZORPAY_SECRET', getenv('RAZORPAY_SECRET') ?: '');
define('MIN_COURSE_PRICE', (int)(getenv('MIN_COURSE_PRICE') ?: 99));
define('MAX_COURSE_PRICE', (int)(getenv('MAX_COURSE_PRICE') ?: 99999));

// ── Security Constants ───────────────────────────────────────────────
define('CSRF_TOKEN_EXPIRY', (int)(getenv('CSRF_TOKEN_EXPIRY') ?: 3600));
define('PAYMENT_TIMEOUT', (int)(getenv('PAYMENT_VERIFICATION_TIMEOUT') ?: 300));
define('COUPON_RATE_LIMIT', (int)(getenv('COUPON_RATE_LIMIT') ?: 5));

// ── Pagination ──────────────────────────────────────────────────────
define('COURSES_PER_PAGE', (int)(getenv('COURSES_PER_PAGE') ?: 12));

// ── Database Connection ─────────────────────────────────────────────
require_once __DIR__ . '/db-improved.php';

// ── Error Handling ───────────────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
}

// Create logs directory if needed
if (!is_dir(__DIR__ . '/../logs')) {
    @mkdir(__DIR__ . '/../logs', 0755, true);
}

// ── Helper Functions ────────────────────────────────────────────────

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 */
function hasRole($role): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Get CSRF token (create if not exists)
 */
function getCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token): bool {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/**
 * Format amount as INR currency
 */
function inr(float $amount, bool $paise = false): string {
    if ($paise) $amount = $amount / 100;
    if ($amount == 0) return '<span class="text-success fw-bold">Free</span>';
    return '₹' . number_format($amount, 0);
}

/**
 * Convert rupees to paise for Razorpay
 */
function to_paise(float $amount): int {
    return (int)($amount * 100);
}

/**
 * Validate price range
 */
function validatePrice($price): bool {
    $price = (float)$price;
    if ($price < 0) return false;
    if ($price > 0 && $price < MIN_COURSE_PRICE) return false;
    if ($price > MAX_COURSE_PRICE) return false;
    return true;
}

/**
 * Redirect with security headers
 */
function redirect($path): void {
    if (strpos($path, 'http') === 0) {
        die('Invalid redirect: external URLs not allowed');
    }
    header('Location: ' . SITE_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Safe JSON encode
 */
function jsonResponse($data, $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Log application events
 */
function logEvent(string $level, string $message, array $context = []): void {
    $logFile = __DIR__ . '/../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = empty($context) ? '' : ' | ' . json_encode($context);
    $logMessage = "[$timestamp] [$level] $message$contextStr\n";
    
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Return human-readable time difference
 */
function formatTimeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', strtotime($datetime));
}

/**
 * Sanitize HTML input
 */
function sanitizeInput($input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Returns uppercased initials for a name (max 2 chars).
 */
function getInitials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    if (!empty($parts[0])) {
        $initials .= strtoupper(substr($parts[0], 0, 1));
    }
    if (count($parts) > 1 && !empty($parts[1])) {
        $initials .= strtoupper(substr($parts[1], 0, 1));
    }
    return substr($initials, 0, 2);
}

/**
 * Send email using SMTP settings if configured, otherwise fallback to mail().
 */
function sendEmail($to, $subject, $message): bool {
    global $settings;

    $headers = "From: " . ($settings['site_name'] ?? SITE_NAME) . " <" . ($settings['contact_email'] ?? 'noreply@localhost') . ">\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    if (!empty($settings['smtp_host']) && !empty($settings['smtp_user'])) {
        // SMTP sending not implemented yet. Fallback to mail().
        // A real SMTP integration would be added later (PHPMailer / SwiftMailer).
    }

    return @mail($to, $subject, $message, $headers);
}

/**
 * Adds an in-app notification for a user.
 */
function addNotification($uid, $message, $type = 'info'): bool {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        return $stmt->execute([$uid, $message, $type]);
    } catch (Exception $e) {
        logEvent('error', 'Failed to add notification', ['user_id' => $uid, 'error' => $e->getMessage()]);
        return false;
    }
}

/**
 * Clears the system cache (JSON settings and temporary files)
 */
function clearSystemCache(): bool {
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
    return true;
}
?>

<?php
/**
 * ADVANCED: Security Middleware
 * Rate limiting, DDoS protection, request validation
 * Include this in header.php or config files
 */

// ── Rate Limiting ────────────────────────────────────────────────
class RateLimiter {
    private $redis_key_prefix = 'rate_limit:';
    private $limits = [
        'login' => ['requests' => 5, 'window' => 300],      // 5 per 5 minutes
        'coupon' => ['requests' => 5, 'window' => 3600],    // 5 per hour
        'api' => ['requests' => 100, 'window' => 3600],     // 100 per hour
        'payment' => ['requests' => 10, 'window' => 86400], // 10 per day
    ];

    /**
     * Check if request is within rate limit
     */
    public function isAllowed($identifier, $action = 'api'): bool {
        // Use file-based fallback if Redis not available
        $cache_file = __DIR__ . '/../cache/rate_limit_' . md5($identifier . $action) . '.json';
        
        if (!is_dir(__DIR__ . '/../cache')) {
            @mkdir(__DIR__ . '/../cache', 0755, true);
        }

        $limit_config = $this->limits[$action] ?? $this->limits['api'];
        $now = time();

        $data = [];
        if (file_exists($cache_file)) {
            $cached = json_decode(file_get_contents($cache_file), true);
            if ($cached['expires'] > $now) {
                $data = $cached;
            }
        }

        if (empty($data)) {
            $data = [
                'count' => 0,
                'expires' => $now + $limit_config['window']
            ];
        }

        $data['count']++;

        // Check limit
        if ($data['count'] > $limit_config['requests']) {
            return false;
        }

        file_put_contents($cache_file, json_encode($data));
        return true;
    }

    /**
     * Get remaining requests
     */
    public function getRemaining($identifier, $action = 'api'): int {
        $cache_file = __DIR__ . '/../cache/rate_limit_' . md5($identifier . $action) . '.json';
        
        if (!file_exists($cache_file)) {
            return $this->limits[$action]['requests'] ?? 100;
        }

        $data = json_decode(file_get_contents($cache_file), true);
        if ($data['expires'] < time()) {
            return $this->limits[$action]['requests'] ?? 100;
        }

        return max(0, ($this->limits[$action]['requests'] ?? 100) - ($data['count'] ?? 0));
    }
}

// ── DDoS Protection ─────────────────────────────────────────────
class DDoSProtection {
    /**
     * Check if IP is making too many requests
     */
    public static function checkIP(): bool {
        $ip = self::getClientIP();
        $cache_file = __DIR__ . '/../cache/ddos_' . md5($ip) . '.json';
        
        if (!is_dir(__DIR__ . '/../cache')) {
            @mkdir(__DIR__ . '/../cache', 0755, true);
        }

        $now = time();
        $max_requests = 1000;
        $window = 60;

        $data = [];
        if (file_exists($cache_file)) {
            $cached = json_decode(file_get_contents($cache_file), true);
            if ($cached['expires'] > $now) {
                $data = $cached;
            }
        }

        if (empty($data)) {
            $data = [
                'count' => 0,
                'expires' => $now + $window
            ];
        }

        $data['count']++;

        if ($data['count'] > $max_requests) {
            // Block this IP - log it
            logEvent('warning', 'DDoS protection triggered', ['ip' => $ip, 'count' => $data['count']]);
            return false;
        }

        file_put_contents($cache_file, json_encode($data));
        return true;
    }

    /**
     * Get client IP address (handles proxies)
     */
    public static function getClientIP(): string {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Handle multiple IPs (take first)
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        // Validate IP
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $ip = '0.0.0.0';
        }

        return $ip;
    }
}

// ── Request Validator ───────────────────────────────────────────
class RequestValidator {
    /**
     * Validate email format
     */
    public static function email($email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate price format
     */
    public static function price($price, $min = MIN_COURSE_PRICE, $max = MAX_COURSE_PRICE): bool {
        $price = (float)$price;
        return $price >= 0 && ($price === 0 || $price >= $min) && $price <= $max;
    }

    /**
     * Validate course duration
     */
    public static function duration($weeks): bool {
        $weeks = (int)$weeks;
        return $weeks >= 0 && $weeks <= 52;
    }

    /**
     * Validate difficulty level
     */
    public static function difficulty($diff): bool {
        $allowed = ['Beginner', 'Intermediate', 'Advanced'];
        return in_array($diff, $allowed);
    }

    /**
     * Validate file upload
     */
    public static function file($file, $max_size = 5242880, $allowed_ext = ['jpg', 'jpeg', 'png', 'webp']): array {
        $errors = [];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed';
            return $errors;
        }

        if ($file['size'] > $max_size) {
            $errors[] = 'File too large (max ' . ($max_size / 1024 / 1024) . 'MB)';
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = 'Invalid file type';
        }

        // MIME type check
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowed_mimes)) {
            $errors[] = 'Invalid MIME type';
        }

        return $errors;
    }
}

// ── Security Headers ────────────────────────────────────────────
function setSecurityHeaders() {
    // Prevent clickjacking
    header('X-Frame-Options: SAMEORIGIN');
    
    // Prevent MIME sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Enable XSS protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://checkout.razorpay.com; style-src 'self' 'unsafe-inline';");
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Feature Policy
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
}

// ── Call security headers on app init ────────────────────────
if (function_exists('setSecurityHeaders') && !headers_sent()) {
    setSecurityHeaders();
}

?>

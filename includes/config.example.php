<?php
/**
 * Database & Application Configuration
 * Mountains of the Moon University - BIT 2103 Project
 * Platform: Custom Dynamic PHP + Native MySQL (InnoDB)
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Database credentials - Native MySQL on WampServer (Default Port 3306)
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_cpanel_db_name');
define('DB_USER', 'your_cpanel_db_user');
define('DB_PASS', 'your_db_password_here');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Site configurations
define('SITE_NAME', 'NYTIL - Southern Range Nyanza Limited');
define('SITE_URL', 'https://nytil.noscamcoin.org');
define('APP_PATH', dirname(__DIR__));

// Security: Send HTTP Security Headers via PHP
if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
}

// Security: Configure hardened session parameters before starting session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Global PDO Database Connection with Prepared Statements
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    die("A secure database connection could not be established. Please check server logs or contact the administrator.");
}

// Generate CSRF token if missing
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * XSS Protection / Output Sanitization
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Verify CSRF Token
 */
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Authentication Check Helper with Inactivity Timeout & Session Hijack Protection
 */
function is_logged_in() {
    if (empty($_SESSION['user_id'])) {
        return false;
    }

    // 30-minute inactivity timeout (1800 seconds)
    $timeout_seconds = 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_seconds)) {
        // Session has expired due to inactivity
        $_SESSION = [];
        if (session_id() !== "" || isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        @session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = time();

    // Verify browser fingerprint (User Agent hash) to detect hijacked session tokens
    $current_ua = $_SERVER['HTTP_USER_AGENT'] ?? 'standard_client';
    if (!isset($_SESSION['user_agent_hash'])) {
        $_SESSION['user_agent_hash'] = hash('sha256', $current_ua);
    } elseif (!hash_equals($_SESSION['user_agent_hash'], hash('sha256', $current_ua))) {
        // Client environment suddenly changed: drop session for security
        $_SESSION = [];
        @session_destroy();
        return false;
    }

    return true;
}

function require_auth() {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/admin/login.php?timeout=1');
        exit;
    }
}

/**
 * IP-based Rate Limiter (Protection against Brute Force & Request Flooding)
 * @param string $action_key Unique key for the action (e.g. 'admin_login', 'contact_inquiry')
 * @param int $max_attempts Maximum allowed requests in window
 * @param int $window_seconds Time window in seconds (default 300 = 5 minutes)
 * @return bool True if allowed, False if limit exceeded
 */
function check_rate_limit($action_key, $max_attempts = 5, $window_seconds = 300) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $bucket_key = 'rate_' . $action_key . '_' . md5($ip);

    $now = time();
    if (!isset($_SESSION[$bucket_key])) {
        $_SESSION[$bucket_key] = [
            'count' => 1,
            'start' => $now
        ];
        return true;
    }

    // Reset if window has elapsed
    if ($now - $_SESSION[$bucket_key]['start'] > $window_seconds) {
        $_SESSION[$bucket_key] = [
            'count' => 1,
            'start' => $now
        ];
        return true;
    }

    $_SESSION[$bucket_key]['count']++;
    if ($_SESSION[$bucket_key]['count'] > $max_attempts) {
        return false;
    }

    return true;
}

/**
 * Clear Rate Limit Counter for Action
 */
function clear_rate_limit($action_key) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $bucket_key = 'rate_' . $action_key . '_' . md5($ip);
    unset($_SESSION[$bucket_key]);
}

/**
 * Get Site Setting from DB
 */
function get_setting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return ($row && $row['setting_value'] !== null && $row['setting_value'] !== '') ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Get Admin Notification Email Address (where customer messages & quotes are delivered)
 */
function get_admin_notification_email() {
    $email = get_setting('admin_notification_email', '');
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }
    $smtp_user = get_setting('smtp_user', '');
    if (!empty($smtp_user) && filter_var($smtp_user, FILTER_VALIDATE_EMAIL)) {
        return $smtp_user;
    }
    return get_setting('email', 'mubsarphaxad@gmail.com');
}

/**
 * Get Page Section from DB
 */
function get_section($page_slug, $section_key) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_slug = ? AND section_key = ? LIMIT 1");
        $stmt->execute([$page_slug, $section_key]);
        $row = $stmt->fetch();
        if ($row) return $row;
    } catch (Exception $e) {}

    return [
        'title' => '',
        'subtitle' => '',
        'content' => '',
        'image_url' => '',
        'button_text' => '',
        'button_link' => ''
    ];
}

/**
 * Secure File Upload Helper for Images & Logos
 */
function handle_image_upload($file_input_name, $target_dir = 'images/', $max_size_bytes = 5242880) {
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$file_input_name];

    // 1. File size restriction (Default: 5 MB)
    if ($file['size'] > $max_size_bytes) {
        throw new Exception("File upload failed: File exceeds the maximum allowed size of 5 MB.");
    }

    // 2. Strict allowed extensions
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_exts)) {
        throw new Exception("Invalid file extension. Only JPG, PNG, WEBP, and GIF images are permitted.");
    }

    // 3. Deep MIME-type verification using Fileinfo
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp'
        ];
        if (!in_array($mime_type, $allowed_mimes)) {
            throw new Exception("Security Alert: File MIME type does not match a valid image.");
        }
    }

    // 4. Verify authentic image structure with getimagesize
    $img_dimensions = @getimagesize($file['tmp_name']);
    if ($img_dimensions === false) {
        throw new Exception("Security Alert: The uploaded file is corrupted or not a genuine image.");
    }

    // 5. Generate secure, cryptographically random filename
    $new_filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
    
    $full_target_dir = rtrim(APP_PATH . '/' . $target_dir, '/') . '/';
    if (!is_dir($full_target_dir)) {
        mkdir($full_target_dir, 0755, true);
    }

    $target_file = $full_target_dir . $new_filename;
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        @chmod($target_file, 0644);
        return $target_dir . $new_filename;
    }

    throw new Exception("Failed to move uploaded file to destination directory.");
}

// Include Mailer Engine
require_once __DIR__ . '/mailer.php';

/**
 * Universal NYTIL Email & Auto-Reply Dispatcher
 * Dispatches via authenticated SMTP with graceful fallback to server MTA and persistent outbox log
 */
function send_nytil_mail($to_email, $to_name, $subject, $html_body, $plain_text = '') {
    $res = NytilMailer::send($to_email, $to_name, $subject, $html_body, $plain_text);
    return $res['success'];
}


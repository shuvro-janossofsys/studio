<?php
// Session configuration for better security and compatibility
session_set_cookie_params([
    'lifetime' => 86400, // 24 hours
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
    'secure' => isset($_SERVER['HTTPS']), // Auto-detect HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Regenerate session ID periodically for security
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 1800) {
    // Regenerate session ID every 30 minutes
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Base URL configuration - UPDATE THIS TO MATCH YOUR DOMAIN
define('BASE_URL', 'https://localhost/studio');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'studio89');
define('DB_USER', 'root');
define('DB_PASS', '');

// SSLCommerz Configuration
define('SSL_MODE', 'sandbox'); // 'sandbox' or 'live'

// Sandbox Credentials - YOUR ACTUAL CREDENTIALS
define('SSL_STORE_ID', 'kinye68d6dc62863fd');
define('SSL_STORE_PASSWORD', 'kinye68d6dc62863fd@ssl');

// Live Credentials (For production)
define('SSL_LIVE_STORE_ID', 'your_live_store_id');
define('SSL_LIVE_STORE_PASSWORD', 'your_live_store_password');

// Set URLs based on mode
if (SSL_MODE == 'sandbox') {
    define('SSL_URL', 'https://sandbox.sslcommerz.com');
    define('SSL_VALIDATION_URL', 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php');
} else {
    define('SSL_URL', 'https://securepay.sslcommerz.com');
    define('SSL_VALIDATION_URL', 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php');
}

// Include database class
require_once 'database.php';

// Auto-load classes
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/../classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Initialize database connection
try {
    $database = new Database();
    $db = $database->getConnection();
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Create upload directories if they don't exist
$upload_dirs = ['resumes', 'videos', 'temp'];
foreach ($upload_dirs as $dir) {
    $path = UPLOAD_PATH . $dir;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

// Security functions
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function check_role($allowed_roles) {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('../auth/login.php');
    }
    
    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        redirect('../dashboard/user_dashboard.php');
    }
}

function format_date($date) {
    if (empty($date) || $date == '0000-00-00') {
        return 'N/A';
    }
    return date('M j, Y', strtotime($date));
}

function format_time($time) {
    if (empty($time)) {
        return 'N/A';
    }
    return date('h:i A', strtotime($time));
}

function format_datetime($datetime) {
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
        return 'N/A';
    }
    return date('M j, Y h:i A', strtotime($datetime));
}

// Get current SSL credentials based on mode
function get_ssl_credentials() {
    if (SSL_MODE == 'sandbox') {
        $credentials = [
            'store_id' => SSL_STORE_ID,
            'store_password' => SSL_STORE_PASSWORD
        ];
    } else {
        $credentials = [
            'store_id' => SSL_LIVE_STORE_ID,
            'store_password' => SSL_LIVE_STORE_PASSWORD
        ];
    }
    
    // Validate credentials
    if (empty($credentials['store_id']) || empty($credentials['store_password'])) {
        error_log("SSLCommerz credentials are empty! Store ID: " . $credentials['store_id']);
        return false;
    }
    
    // Check if using placeholder credentials
    if ($credentials['store_id'] == 'your_store_id' || $credentials['store_password'] == 'your_store_password') {
        error_log("SSLCommerz credentials are using placeholder values!");
        return false;
    }
    
    return $credentials;
}

// CSRF Protection
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// File upload validation
function validate_uploaded_file($file, $allowed_types = [], $max_size = 5242880) { // 5MB default
    $errors = [];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . $file['error'];
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $errors[] = "File size exceeds maximum allowed size of " . ($max_size / 1024 / 1024) . "MB";
    }
    
    // Check file type
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
        $errors[] = "File type not allowed. Allowed types: " . implode(', ', $allowed_types);
    }
    
    // Additional security checks
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    // Prevent executable files
    $dangerous_types = ['application/x-php', 'text/x-php', 'application/x-httpd-php'];
    if (in_array($mime_type, $dangerous_types)) {
        $errors[] = "Potentially dangerous file type detected";
    }
    
    return $errors;
}

// Password hashing
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Input validation
function validate_phone($phone) {
    // Bangladeshi phone number validation
    return preg_match('/^(?:\+88|01)?(?:\d{11}|\d{13})$/', $phone);
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Logging function
function log_activity($user_id, $action, $details = '') {
    global $db;
    
    $query = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([
        $user_id,
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);
}

// Check if user has completed payment
function has_completed_payment($user_id) {
    global $db;
    
    $query = "SELECT COUNT(*) as count FROM transactions 
              WHERE user_id = ? AND status = 'completed'";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] > 0;
}

// Check if user has approved resume
function has_approved_resume($user_id) {
    global $db;
    
    $query = "SELECT COUNT(*) as count FROM resume_data 
              WHERE user_id = ? AND status = 'approved'";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] > 0;
}

// Get user progress
function get_user_progress($user_id) {
    global $db;
    
    $progress = [
        'payment' => false,
        'resume' => false,
        'script' => false,
        'appointment' => false,
        'video' => false
    ];
    
    // Check payment
    $payment_query = "SELECT COUNT(*) as count FROM transactions 
                      WHERE user_id = ? AND status = 'completed'";
    $payment_stmt = $db->prepare($payment_query);
    $payment_stmt->execute([$user_id]);
    $progress['payment'] = $payment_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    
    // Check resume
    $resume_query = "SELECT COUNT(*) as count FROM resume_data 
                     WHERE user_id = ? AND status = 'approved'";
    $resume_stmt = $db->prepare($resume_query);
    $resume_stmt->execute([$user_id]);
    $progress['resume'] = $resume_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    
    // Check script (if resume is approved)
    if ($progress['resume']) {
        $script_query = "SELECT COUNT(*) as count FROM video_scripts 
                         WHERE user_id = ? AND status = 'delivered'";
        $script_stmt = $db->prepare($script_query);
        $script_stmt->execute([$user_id]);
        $progress['script'] = $script_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    }
    
    // Check appointment
    $appointment_query = "SELECT COUNT(*) as count FROM appointments 
                          WHERE user_id = ? AND status = 'scheduled'";
    $appointment_stmt = $db->prepare($appointment_query);
    $appointment_stmt->execute([$user_id]);
    $progress['appointment'] = $appointment_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    
    // Check video
    $video_query = "SELECT COUNT(*) as count FROM videos 
                    WHERE user_id = ? AND status = 'delivered'";
    $video_stmt = $db->prepare($video_query);
    $video_stmt->execute([$user_id]);
    $progress['video'] = $video_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    
    return $progress;
}

// Calculate progress percentage
function get_progress_percentage($user_id) {
    $progress = get_user_progress($user_id);
    $completed_steps = array_filter($progress);
    return (count($completed_steps) / count($progress)) * 100;
}

// Security headers
function set_security_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Call security headers
set_security_headers();

// Error handler
function custom_error_handler($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error_types = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Strict',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'User Deprecated'
    ];
    
    $error_type = isset($error_types[$errno]) ? $error_types[$errno] : 'Unknown Error';
    
    error_log("PHP $error_type: $errstr in $errfile on line $errline");
    
    // Don't display errors in production
    if (ini_get('display_errors')) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 5px;'>";
        echo "<strong>$error_type:</strong> $errstr in <strong>$errfile</strong> on line <strong>$errline</strong>";
        echo "</div>";
    }
    
    return true;
}

set_error_handler('custom_error_handler');

// Exception handler
function custom_exception_handler($exception) {
    error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
    
    // Don't display exceptions in production
    if (ini_get('display_errors')) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 5px;'>";
        echo "<strong>Uncaught Exception:</strong> " . $exception->getMessage() . " in <strong>" . $exception->getFile() . "</strong> on line <strong>" . $exception->getLine() . "</strong>";
        echo "</div>";
    }
}

set_exception_handler('custom_exception_handler');

// Auto-clean old sessions
function clean_old_sessions() {
    global $db;
    
    // Delete sessions older than 24 hours
    $query = "DELETE FROM sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $stmt = $db->prepare($query);
    $stmt->execute();
}

// Run cleanup occasionally (1% chance)
if (rand(1, 100) === 1) {
    clean_old_sessions();
}
?>
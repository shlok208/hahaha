<?php
// includes/functions.php
// Main utility functions for CityCare

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Multilingual Language Loader
function load_language() {
    $allowed_langs = ['en', 'gu', 'hi'];
    
    // Check if query parameter sets language
    if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs)) {
        $_SESSION['lang'] = $_GET['lang'];
        // Update language in DB if user logged in
        if (isset($_SESSION['user_id'])) {
            require_once __DIR__ . '/../db/connect.php';
            global $pdo;
            $stmt = $pdo->prepare("UPDATE users SET language = ? WHERE id = ?");
            $stmt->execute([$_SESSION['lang'], $_SESSION['user_id']]);
        }
        // Redirect to same page without ?lang parameter
        $url = strtok($_SERVER["REQUEST_URI"], '?');
        header("Location: " . $url);
        exit();
    }
    
    // Default language
    if (!isset($_SESSION['lang'])) {
        $_SESSION['lang'] = 'en';
    }
    
    // Load dict
    $lang = $_SESSION['lang'];
    $lang_file = __DIR__ . "/../lang/{$lang}.php";
    if (file_exists($lang_file)) {
        return require $lang_file;
    }
    return require __DIR__ . "/../lang/en.php";
}

// Initialize translations
$translations = load_language();

// Translation Helper Function
function t($key) {
    global $translations;
    return isset($translations[$key]) ? $translations[$key] : $key;
}

// 2. Input Sanitization & XSS Prevention
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// 3. CSRF Token System
function get_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field() {
    $token = get_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// 4. Simulated Email Logger
function log_simulated_email($pdo, $recipient, $subject, $body) {
    try {
        $stmt = $pdo->prepare("INSERT INTO mail_log (recipient, subject, body) VALUES (?, ?, ?)");
        $stmt->execute([$recipient, $subject, $body]);
        return true;
    } catch (PDOException $e) {
        // Fail silently in demo
        return false;
    }
}

// 5. System Notifications Helper
function add_notification($pdo, $user_id, $title, $message) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $title, $message]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// 6. Secure File Upload Handler
function upload_image($file, $target_dir = 'uploads/') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'error' => 'No file uploaded or upload error occurred.'];
    }

    // Size limit: 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['status' => false, 'error' => 'File size exceeds 2MB limit.'];
    }

    // Server-side MIME validation
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed_mimes = ['image/jpeg', 'image/png', 'image/pjpeg', 'image/x-png'];
    if (!in_array($mime, $allowed_mimes)) {
        return ['status' => false, 'error' => 'Invalid file format. Only JPG and PNG allowed.'];
    }

    // Determine extension
    $ext = 'jpg';
    if ($mime === 'image/png' || $mime === 'image/x-png') {
        $ext = 'png';
    }

    // Rename to UUID-style random string
    $uuid = bin2hex(random_bytes(16));
    $new_filename = $uuid . '.' . $ext;
    $target_file = $target_dir . $new_filename;

    // Ensure uploads directory exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    // Move file
    if (move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $target_file)) {
        return ['status' => true, 'path' => $target_file];
    } else {
        return ['status' => false, 'error' => 'Failed to save uploaded image file.'];
    }
}

// 7. Dynamic Ticket ID Generator
function generate_ticket_id($pdo) {
    $prefix = 'CMP-' . date('Ymd') . '-';
    try {
        // Fetch last ticket matching today's prefix
        $stmt = $pdo->prepare("SELECT ticket_id FROM complaints WHERE ticket_id LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        
        if ($last) {
            $num = (int)substr($last, -4);
            $next_num = str_pad($num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next_num = '0001';
        }
        
        return $prefix . $next_num;
    } catch (PDOException $e) {
        // Fallback random if query fails
        return $prefix . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}

// 8. Custom Time-elapsed Formatter
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

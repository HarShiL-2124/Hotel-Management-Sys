<?php
// =====================================================
// StaySync - Helper Functions (Secure)
// =====================================================

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Sanitize user input for display (XSS prevention)
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape output for HTML display
 */
function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF Token - Generate
 */
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token - HTML hidden input
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRF() . '">';
}

/**
 * CSRF Token - Validate
 */
function validateCSRF() {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!$token || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    $valid = hash_equals($_SESSION['csrf_token'], $token);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // regenerate
    return $valid;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user is staff
 */
function isStaff() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'staff';
}

/**
 * Require login or redirect
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to continue.');
        redirect(BASE_URL . 'user/login.php');
    }
}

/**
 * Require admin or redirect
 */
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        setFlash('error', 'Access denied. Admin login required.');
        redirect(BASE_URL . 'user/login.php');
    }
}

/**
 * Display flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
    return '';
}

/**
 * Format currency (INR)
 */
function formatPrice($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Format date
 */
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

/**
 * Upload image file (secure)
 */
function uploadImage($file, $targetDir) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error.'];
    }

    $fileName = bin2hex(random_bytes(8)) . '_' . time() . '.' . strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $targetPath = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Only JPG, JPEG, PNG, GIF & WEBP files allowed.'];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File size must be less than 5MB.'];
    }

    // Verify it's actually an image
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'message' => 'File is not a valid image.'];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName];
    }

    return ['success' => false, 'message' => 'Failed to upload image.'];
}

/**
 * Get user by ID (prepared statement)
 */
function getUserById($id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

/**
 * Get room by ID (prepared statement)
 */
function getRoomById($id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT * FROM rooms WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

/**
 * Count records in a table (safe - no user input in table name)
 */
function countRecords($table, $condition = '') {
    global $conn;
    $allowed = ['users','rooms','bookings','payments','staff','food_menu','food_orders','food_order_items','reviews','support_requests'];
    if (!in_array($table, $allowed)) return 0;
    $sql = "SELECT COUNT(*) as total FROM `$table`";
    if ($condition) {
        $sql .= " WHERE $condition";
    }
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

/**
 * Rate limiting helper (per session)
 */
function rateLimit($key, $maxAttempts = 5, $windowSeconds = 300) {
    $now = time();
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [];
    }
    // Clean old attempts
    $_SESSION['rate_limit'][$key] = array_filter($_SESSION['rate_limit'][$key], function($t) use ($now, $windowSeconds) {
        return ($now - $t) < $windowSeconds;
    });
    if (count($_SESSION['rate_limit'][$key]) >= $maxAttempts) {
        return false;
    }
    $_SESSION['rate_limit'][$key][] = $now;
    return true;
}

function addNotification($user_id, $message, $type = 'info', $link = null) {
    global $conn;
    $stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $message, $type, $link);
    return mysqli_stmt_execute($stmt);
}

function addAdminNotification($message, $type = 'info', $link = null) {
    global $conn;
    $admins = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin'");
    while ($admin = mysqli_fetch_assoc($admins)) {
        addNotification($admin['id'], $message, $type, $link);
    }
}


// Multi-language Support
function loadLanguage() {
    $lang = $_SESSION['lang'] ?? 'en';
    $path = __DIR__ . "/../languages/$lang.php";
    if (file_exists($path)) {
        return include $path;
    }
    return include __DIR__ . "/../languages/en.php";
}

$translations = loadLanguage();

function __($key) {
    global $translations;
    return $translations[$key] ?? $key;
}
?>

<?php
require_once __DIR__ . '/../config/config.php';

// CSRF Token generation & verification
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Redirect helper
function redirect($url) {
    header("Location: $url");
    exit;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user
function currentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        redirect(SITE_URL . 'auth/login.php');
    }
}

// Require admin role
function requireAdmin() {
    requireLogin();
    $user = currentUser();
    if ($user['role'] !== 'admin') {
        die("Access denied.");
    }
}

// Sanitize output
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function uploadImage($file, $baseName = 'pkg') {
    $targetDir = UPLOAD_DIR;   // defined in config.php, e.g., D:/xampp/htdocs/travelease/uploads/

    // Ensure the directory exists
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            error_log("uploadImage: Failed to create directory $targetDir");
            return false;
        }
    }

    // Check writable
    if (!is_writable($targetDir)) {
        error_log("uploadImage: Directory $targetDir is not writable");
        return false;
    }

    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowed)) {
        error_log("uploadImage: Invalid extension $ext");
        return false;
    }

    // Build safe filename: "base-uniqid.ext"
    $safeBase = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $baseName));
    $safeBase = trim($safeBase, '-');
    if (empty($safeBase)) {
        $safeBase = 'pkg';
    }
    $newName = $safeBase . '_' . uniqid() . '.' . $ext;
    $destination = $targetDir . $newName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $newName;
    }

    error_log("uploadImage: move_uploaded_file failed to $destination");
    return false;
}
?>
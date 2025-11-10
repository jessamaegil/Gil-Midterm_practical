<?php
require_once 'config.php';

function is_user_logged_in() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        return false;
    }
    
    // Check session timeout
    if (!isset($_SESSION['login_time']) || (time() - $_SESSION['login_time']) > SESSION_TIMEOUT) {
        logout_user();
        return false;
    }
    
    // Update login time for active session
    $_SESSION['login_time'] = time();
    
    return true;
}

function require_user_login() {
    if (!is_user_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function logout_user() {
    // Log the logout event
    $username = $_SESSION['user_id'] ?? 'unknown';
    error_log("User '$username' logged out from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}

function get_current_username() {
    return $_SESSION['user_id'] ?? null;
}

function get_current_user_role() {
    return $_SESSION['role'] ?? null;
}

function user_has_role($role) {
    return get_current_user_role() === $role;
}

function validate_user_password($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return $errors;
}

function log_security_event($event) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user = get_current_username() ?? 'anonymous';
    
    $log_message = "[$timestamp] [$ip] [$user] $event\n";
    error_log($log_message, 3, __DIR__ . '/security.log');
}
?>
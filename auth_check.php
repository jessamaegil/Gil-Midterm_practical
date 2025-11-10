<?php
require_once 'auth.php';

header('Content-Type: application/json');

echo json_encode([
    'logged_in' => is_user_logged_in(),
    'user' => get_current_username(),
    'role' => get_current_user_role(),
    'session_time_remaining' => isset($_SESSION['login_time']) ? (SESSION_TIMEOUT - (time() - $_SESSION['login_time'])) : 0
]);
?>
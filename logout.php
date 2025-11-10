<?php
require_once 'auth.php';

// Log the logout
log_security_event("User logged out via logout.php");

// Perform logout
logout_user();

// Redirect to login page
header('Location: login.php?message=logged_out');
exit;
?>
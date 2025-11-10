<?php
// API Configuration
define('ANN_API_BASE_URL', 'https://cdn.animenewsnetwork.com/encyclopedia/api.xml');
define('ANN_SEARCH_URL', 'https://cdn.animenewsnetwork.com/encyclopedia/api.xml?title=~');
define('JIKAN_API_BASE', 'https://api.jikan.moe/v4/');

// Cache Configuration
define('CACHE_DIR', __DIR__ . '/cache/');
define('CACHE_DURATION', 86400); // 24 hours in seconds

// Rate limiting for Jikan API (microseconds)
define('JIKAN_RATE_LIMIT_DELAY', 500000); // 0.5 seconds

// Security Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// User Configuration (In production, store these in a database)
$valid_users = [
    'admin' => [
        'password_hash' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
        'role' => 'admin'
    ],
    'user' => [
        'password_hash' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
        'role' => 'user'
    ]
];

// Create cache directory if it doesn't exist
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

// Start session with security settings
session_set_cookie_params([
    'lifetime' => SESSION_TIMEOUT,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

// Regenerate session ID periodically for security
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
?>
<?php
require_once 'config.php';

// Add password validation function since it's not in auth.php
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

// Function to add new user to the system
function add_new_user($username, $password, $email, $role = 'user') {
    // Hash the password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Add to global users array
    $GLOBALS['valid_users'][$username] = [
        'password_hash' => $password_hash,
        'role' => $role,
        'email' => $email
    ];
    
    // In a real application, you would save to database here
    // For this demo, we'll also update a file to persist the users
    save_users_to_file();
    
    return true;
}

// Function to save users to a file for persistence
function save_users_to_file() {
    $users_file = __DIR__ . '/users.json';
    file_put_contents($users_file, json_encode($GLOBALS['valid_users'], JSON_PRETTY_PRINT));
}

// Function to load users from file (if exists)
function load_users_from_file() {
    $users_file = __DIR__ . '/users.json';
    if (file_exists($users_file)) {
        $file_users = json_decode(file_get_contents($users_file), true);
        if (is_array($file_users)) {
            // Merge file users with default users (file users take precedence)
            $GLOBALS['valid_users'] = array_merge($GLOBALS['valid_users'], $file_users);
        }
    }
}

// Load any additional users from file
load_users_from_file();

$error = '';
$success = '';
$login_attempts = $_SESSION['login_attempts'] ?? 0;
$lockout_time = $_SESSION['lockout_time'] ?? 0;

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: index.php');
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        // Login form submitted
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Check if account is locked out
        if ($lockout_time > time()) {
            $remaining_time = $lockout_time - time();
            $error = "Too many failed login attempts. Please try again in " . ceil($remaining_time / 60) . " minutes.";
        } else {
            // Reset lockout if time has passed
            if ($lockout_time > 0 && time() > $lockout_time) {
                $login_attempts = 0;
                $lockout_time = 0;
                $_SESSION['login_attempts'] = 0;
                $_SESSION['lockout_time'] = 0;
            }
            
            // Validate credentials
            if (empty($username) || empty($password)) {
                $error = "Please enter both username and password.";
            } elseif (!isset($GLOBALS['valid_users'][$username])) {
                $error = "Invalid username or password.";
                $login_attempts++;
            } else {
                $user = $GLOBALS['valid_users'][$username];
                
                if (password_verify($password, $user['password_hash'])) {
                    // Successful login
                    $_SESSION['user_id'] = $username;
                    $_SESSION['logged_in'] = true;
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['lockout_time'] = 0;
                    
                    // Log successful login
                    error_log("Successful login for user: $username from IP: " . $_SERVER['REMOTE_ADDR']);
                    
                    header('Location: index.php');
                    exit;
                } else {
                    $error = "Invalid username or password.";
                    $login_attempts++;
                }
            }
            
            // Handle failed attempts
            if ($login_attempts >= MAX_LOGIN_ATTEMPTS) {
                $lockout_time = time() + LOCKOUT_TIME;
                $_SESSION['lockout_time'] = $lockout_time;
                $error = "Too many failed login attempts. Your account has been locked for 15 minutes.";
            }
            
            $_SESSION['login_attempts'] = $login_attempts;
        }
    } elseif (isset($_POST['register'])) {
        // Registration form submitted
        $username = trim($_POST['reg_username'] ?? '');
        $password = $_POST['reg_password'] ?? '';
        $confirm_password = $_POST['reg_confirm_password'] ?? '';
        $email = trim($_POST['reg_email'] ?? '');
        
        // Validate registration
        if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
            $error = "Please fill in all registration fields.";
        } elseif (strlen($username) < 3) {
            $error = "Username must be at least 3 characters long.";
        } elseif (isset($GLOBALS['valid_users'][$username])) {
            $error = "Username already exists. Please choose a different one.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $password_errors = validate_user_password($password);
            if (!empty($password_errors)) {
                $error = implode("<br>", $password_errors);
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                // Actually create the user account
                if (add_new_user($username, $password, $email)) {
                    $success = "Registration successful! You can now login with your credentials.";
                    
                    // Log registration
                    error_log("New user registered: $username, email: $email from IP: " . $_SERVER['REMOTE_ADDR']);
                    
                    // Auto-login after registration
                    $_SESSION['user_id'] = $username;
                    $_SESSION['logged_in'] = true;
                    $_SESSION['role'] = 'user';
                    $_SESSION['login_time'] = time();
                    
                    // Redirect to main page after 2 seconds to show success message
                    header('Refresh: 2; URL=index.php');
                    $success .= "<br>Redirecting you to the main page...";
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Register - AnimeDB</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: 
                /* Vibrant gradient overlay */
                linear-gradient(135deg, 
                    rgba(255, 107, 107, 0.3) 0%, 
                    rgba(255, 193, 7, 0.3) 25%, 
                    rgba(102, 126, 234, 0.4) 50%, 
                    rgba(118, 75, 162, 0.4) 75%, 
                    rgba(250, 112, 154, 0.3) 100%),
                /* Anime-style background pattern */
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400"><defs><linearGradient id="g1" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="%23ff6b6b" stop-opacity="0.1"/><stop offset="100%" stop-color="%23667eea" stop-opacity="0.1"/></linearGradient><linearGradient id="g2" x1="100%" y1="0%" x2="0%" y2="100%"><stop offset="0%" stop-color="%23f093fb" stop-opacity="0.1"/><stop offset="100%" stop-color="%23f5576c" stop-opacity="0.1"/></linearGradient></defs><rect width="100%" height="100%" fill="url(%23g1)"/><path d="M0,0 Q200,50 400,0 L400,400 Q200,350 0,400 Z" fill="url(%23g2)"/><circle cx="100" cy="100" r="50" fill="%23ffd93d" opacity="0.05"/><circle cx="300" cy="300" r="60" fill="%236c5ce7" opacity="0.05"/></svg>'),
                /* Base dark background */
                linear-gradient(135deg, #0f1419 0%, #1a1f2e 100%);
            background-size: cover, 400px 400px, cover;
            background-blend-mode: overlay, overlay, normal;
            padding: 20px;
            position: relative;
            overflow: hidden;
            animation: backgroundShift 15s ease-in-out infinite;
        }

        @keyframes backgroundShift {
            0%, 100% {
                background-position: 0% 0%, 0% 0%, 0% 0%;
            }
            50% {
                background-position: 100% 100%, 100px 100px, 0% 0%;
            }
        }

        .anime-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .floating-element {
            position: absolute;
            font-size: 3rem;
            opacity: 0.15;
            filter: drop-shadow(0 0 10px currentColor);
            animation: floatElement 20s ease-in-out infinite;
        }

        .element-1 { top: 10%; left: 5%; color: #ff6b6b; animation-delay: 0s; }
        .element-2 { top: 20%; right: 10%; color: #4ecdc4; animation-delay: 4s; }
        .element-3 { bottom: 15%; left: 15%; color: #45b7d1; animation-delay: 8s; }
        .element-4 { bottom: 25%; right: 5%; color: #96ceb4; animation-delay: 12s; }
        .element-5 { top: 60%; left: 20%; color: #feca57; animation-delay: 16s; }

        @keyframes floatElement {
            0%, 100% { 
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.1;
            }
            25% { 
                transform: translate(20px, -30px) rotate(90deg) scale(1.2);
                opacity: 0.2;
            }
            50% { 
                transform: translate(-15px, -50px) rotate(180deg) scale(1.1);
                opacity: 0.15;
            }
            75% { 
                transform: translate(25px, -20px) rotate(270deg) scale(1.3);
                opacity: 0.25;
            }
        }

        .sparkle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: white;
            border-radius: 50%;
            animation: sparkle 3s ease-in-out infinite;
            opacity: 0;
        }

        @keyframes sparkle {
            0%, 100% { opacity: 0; transform: scale(0) rotate(0deg); }
            50% { opacity: 1; transform: scale(1) rotate(180deg); }
        }

        .vibrant-glow {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(255, 107, 107, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(78, 205, 196, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(69, 183, 209, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 70% 70%, rgba(150, 206, 180, 0.2) 0%, transparent 50%);
            animation: glowPulse 8s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes glowPulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 0.8; }
        }

        .color-sweep {
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent 0%,
                rgba(255, 107, 107, 0.1) 25%,
                rgba(78, 205, 196, 0.1) 50%,
                rgba(102, 126, 234, 0.1) 75%,
                transparent 100%);
            animation: colorSweep 15s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes colorSweep {
            0% { left: -100%; }
            50% { left: 100%; }
            100% { left: 100%; }
        }

        .auth-box {
            background: rgba(45, 55, 72, 0.9);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 3;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            transform: perspective(1000px) rotateX(5deg);
            transition: all 0.3s ease;
        }

        .auth-box:hover {
            transform: perspective(1000px) rotateX(0deg) translateY(-5px);
            box-shadow: 
                0 35px 60px rgba(0, 0, 0, 0.6),
                0 0 0 1px rgba(255, 255, 255, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .auth-header h1 {
            font-size: 3rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #ff6b6b 0%, #4ecdc4 50%, #45b7d1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            font-weight: 800;
        }

        .auth-header p {
            color: var(--text-light);
            font-size: 1.2rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
            font-weight: 300;
        }

        .auth-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 6px;
            margin-bottom: 30px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .auth-tab {
            flex: 1;
            padding: 15px 25px;
            border: none;
            background: transparent;
            color: var(--text-light);
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            backdrop-filter: blur(5px);
            position: relative;
            overflow: hidden;
        }

        .auth-tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .auth-tab:hover::before {
            left: 100%;
        }

        .auth-tab.active {
            background: linear-gradient(135deg, #ff6b6b 0%, #4ecdc4 100%);
            color: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }

        .auth-tab:hover:not(.active) {
            background: rgba(255, 255, 255, 0.15);
            color: var(--text-primary);
            transform: translateY(-1px);
        }

        .auth-form {
            display: none;
            animation: fadeInUp 0.5s ease;
        }

        .auth-form.active {
            display: block;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 25px;
        }

        .form-group label {
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
            font-size: 1.1rem;
        }

        .form-group label::before {
            font-size: 1.3rem;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
        }

        .form-group.username label::before {
            content: '👤';
        }

        .form-group.password label::before {
            content: '🔒';
        }

        .form-group.email label::before {
            content: '📧';
        }

        .form-input {
            padding: 16px 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            font-size: 1.1rem;
            transition: all 0.3s ease;
            font-family: inherit;
            backdrop-filter: blur(10px);
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .form-input:focus {
            outline: none;
            border-color: #4ecdc4;
            box-shadow: 
                0 0 0 3px rgba(78, 205, 196, 0.3),
                inset 0 2px 4px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.15);
        }

        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .auth-btn {
            width: 100%;
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1.2rem;
            margin-top: 15px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .login-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #4ecdc4 100%);
            color: white;
        }

        .register-btn {
            background: linear-gradient(135deg, #45b7d1 0%, #96ceb4 100%);
            color: white;
        }

        .auth-btn:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 15px 30px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.3);
        }

        .auth-btn:active {
            transform: translateY(-1px);
        }

        .auth-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s ease;
        }

        .auth-btn:hover::before {
            left: 100%;
        }

        .password-requirements {
            margin-top: 25px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .password-requirements h4 {
            color: var(--text-primary);
            margin-bottom: 12px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .password-requirements ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .password-requirements li {
            color: var(--text-light);
            padding: 5px 0;
            padding-left: 20px;
            position: relative;
        }

        .password-requirements li::before {
            content: '•';
            position: absolute;
            left: 0;
            color: #4ecdc4;
            font-weight: bold;
        }

        @media (max-width: 480px) {
            .auth-box {
                padding: 30px 20px;
                transform: none;
            }
            
            .auth-box:hover {
                transform: none;
            }
            
            .auth-header h1 {
                font-size: 2.5rem;
            }
            
            .floating-element {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Vibrant Background Elements -->
        <div class="vibrant-glow"></div>
        <div class="color-sweep"></div>
        
        <!-- Floating Anime Elements -->
        <div class="anime-elements">
            <div class="floating-element element-1">🌸</div>
            <div class="floating-element element-2">⚡</div>
            <div class="floating-element element-3">🌟</div>
            <div class="floating-element element-4">🎨</div>
            <div class="floating-element element-5">💫</div>
        </div>

        <div class="auth-box">
            <div class="auth-header">
                <h1>🎬 AnimeDB 📚</h1>
                <p>Welcome to your anime & manga paradise</p>
            </div>

            <?php if ($error): ?>
                <div class="error" style="margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success" style="margin-bottom: 20px;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="auth-tabs">
                <button class="auth-tab active" onclick="switchAuthTab('login')">Login</button>
                <button class="auth-tab" onclick="switchAuthTab('register')">Register</button>
            </div>

            <!-- Login Form -->
            <form method="POST" class="auth-form active" id="login-form">
                <input type="hidden" name="login" value="1">
                
                <div class="form-group username">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                           required autofocus placeholder="Enter your username">
                </div>

                <div class="form-group password">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" 
                           required placeholder="Enter your password">
                </div>

                <button type="submit" class="auth-btn login-btn">
                    🚀 Login to AnimeDB
                </button>
            </form>

            <!-- Register Form -->
            <form method="POST" class="auth-form" id="register-form">
                <input type="hidden" name="register" value="1">
                
                <div class="form-group username">
                    <label for="reg_username">Username</label>
                    <input type="text" id="reg_username" name="reg_username" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['reg_username'] ?? ''); ?>" 
                           required placeholder="Choose a username (min. 3 characters)">
                </div>

                <div class="form-group email">
                    <label for="reg_email">Email Address</label>
                    <input type="email" id="reg_email" name="reg_email" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['reg_email'] ?? ''); ?>" 
                           required placeholder="Enter your email address">
                </div>

                <div class="form-group password">
                    <label for="reg_password">Password</label>
                    <input type="password" id="reg_password" name="reg_password" class="form-input" 
                           required placeholder="Create a strong password" onkeyup="checkPasswordStrength()">
                    <div class="password-strength">
                        <div>Password strength: <span id="strength-text">None</span></div>
                        <div class="strength-bar">
                            <div class="strength-fill" id="strength-bar"></div>
                        </div>
                    </div>
                </div>

                <div class="form-group password">
                    <label for="reg_confirm_password">Confirm Password</label>
                    <input type="password" id="reg_confirm_password" name="reg_confirm_password" class="form-input" 
                           required placeholder="Confirm your password">
                </div>

                <button type="submit" class="auth-btn register-btn">
                    ✨ Create Account
                </button>

                <div class="password-requirements">
                    <h4>Password Requirements</h4>
                    <ul>
                        <li>Minimum 8 characters</li>
                        <li>At least one uppercase letter</li>
                        <li>At least one lowercase letter</li>
                        <li>At least one number</li>
                        <li>At least one special character</li>
                    </ul>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchAuthTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.auth-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update forms
            document.querySelectorAll('.auth-form').forEach(form => {
                form.classList.remove('active');
            });
            document.getElementById(tabName + '-form').classList.add('active');
        }

        function checkPasswordStrength() {
            const password = document.getElementById('reg_password').value;
            const strengthText = document.getElementById('strength-text');
            const strengthBar = document.getElementById('strength-bar');
            
            let strength = 0;
            let feedback = '';
            
            // Length check
            if (password.length >= 8) strength += 20;
            
            // Lowercase check
            if (/[a-z]/.test(password)) strength += 20;
            
            // Uppercase check
            if (/[A-Z]/.test(password)) strength += 20;
            
            // Number check
            if (/[0-9]/.test(password)) strength += 20;
            
            // Special character check
            if (/[^A-Za-z0-9]/.test(password)) strength += 20;
            
            // Update strength bar and text
            strengthBar.className = 'strength-fill';
            
            if (strength <= 20) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Weak';
                strengthText.style.color = '#ff6b6b';
            } else if (strength <= 60) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Medium';
                strengthText.style.color = '#feca57';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Strong';
                strengthText.style.color = '#4ecdc4';
            }
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.getElementById('register-form');
            const confirmPassword = document.getElementById('reg_confirm_password');
            
            registerForm.addEventListener('submit', function(e) {
                const password = document.getElementById('reg_password').value;
                const confirm = confirmPassword.value;
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    confirmPassword.focus();
                }
            });

            // Create random sparkles
            function createSparkles() {
                const container = document.querySelector('.auth-container');
                for (let i = 0; i < 20; i++) {
                    const sparkle = document.createElement('div');
                    sparkle.className = 'sparkle';
                    sparkle.style.left = Math.random() * 100 + '%';
                    sparkle.style.top = Math.random() * 100 + '%';
                    sparkle.style.animationDelay = Math.random() * 3 + 's';
                    container.appendChild(sparkle);
                }
            }

            createSparkles();
        });

        // Add some interactive effects
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>
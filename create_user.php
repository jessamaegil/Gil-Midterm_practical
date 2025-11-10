<?php
require_once 'auth.php';

// Only allow admins to create users
if (!is_logged_in() || !has_role('admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    $errors = validate_password($password);
    
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // In production, you would save this to a database
        // For demo purposes, we'll just show the hash
        echo "<h3>User Created Successfully!</h3>";
        echo "<p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>";
        echo "<p><strong>Role:</strong> " . htmlspecialchars($role) . "</p>";
        echo "<p><strong>Password Hash:</strong> " . htmlspecialchars($password_hash) . "</p>";
        echo "<p>Add this to your config.php \$valid_users array.</p>";
    } else {
        foreach ($errors as $error) {
            echo "<div class='error'>$error</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create User</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Create New User</h1>
        <form method="POST">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" required class="search-input">
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required class="search-input">
            </div>
            <div class="form-group">
                <label>Role:</label>
                <select name="role" class="search-input">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="search-btn">Create User</button>
        </form>
    </div>
</body>
</html>
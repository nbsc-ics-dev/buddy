<?php
// 1. Turn on strict error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>1. PHP Environment OK</h2>";

// 2. Require config
require_once 'config/config.php';
echo "<h2>2. Config loaded successfully</h2>";

// 3. Test PDO Connection
try {
    $test = $pdo->query("SELECT 1");
    echo "<h2>3. Database connection is OK</h2>";
} catch (PDOException $e) {
    die("<h2 style='color:red'>3. Database connection FAILED: " . $e->getMessage() . "</h2>");
}

// 4. Check if auth functions are loaded
if (file_exists('functions/auth.php')) {
    require_once 'functions/auth.php';
    echo "<h2>4. Auth functions file loaded successfully</h2>";
} else {
    echo "<h2 style='color:orange'>4. Warning: functions/auth.php NOT FOUND.</h2>";
}

// 5. Check if mustChangePassword exists
if (function_exists('mustChangePassword')) {
    echo "<h2>5. mustChangePassword() function EXISTS</h2>";
} else {
    echo "<h2 style='color:red'>5. mustChangePassword() function DOES NOT EXIST</h2>";
}

// 6. Check if requireRole exists
if (function_exists('requireRole')) {
    echo "<h2>6. requireRole() function EXISTS</h2>";
} else {
    echo "<h2 style='color:red'>6. requireRole() function DOES NOT EXIST</h2>";
}

// 7. Check Google Client Class (since index.php uses it)
if (class_exists('Google\Client')) {
    echo "<h2>7. Google Client Class EXISTS</h2>";
} else {
    echo "<h2 style='color:orange'>7. Warning: Google Client Class DOES NOT EXIST (Is your composer autoload running?)</h2>";
}

// 8. Test the actual query for the user table
try {
    // FIXED: Changed user_must_change_password to require_password_change
    $stmt = $pdo->query("SELECT user_id, user_email, user_role, require_password_change FROM users LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        echo "<h2>8. User table query OK. Sample user: " . htmlspecialchars($user['user_email']) . "</h2>";
        echo "<pre>";
        print_r($user);
        echo "</pre>";
    } else {
        echo "<h2>8. User table query OK, but no users found.</h2>";
    }
} catch (Exception $e) {
    echo "<h2 style='color:red'>8. User table query FAILED: " . $e->getMessage() . "</h2>";
}

echo "<h2>Test Complete.</h2>";
?>
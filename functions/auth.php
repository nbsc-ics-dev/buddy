<?php

// Login
function loginUser($pdo, $login, $password)
{
    $sql = "
        SELECT
            user_id,
            user_email,
            user_username,
            user_password,
            user_role,
            user_verified,
            require_password_change  -- FIXED: Matches actual DB column
        FROM users
        WHERE user_email = :login
        OR user_username = :login
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['login' => $login]);
    $user = $stmt->fetch();

    if (!$user) return false;
    if (!password_verify($password, $user['user_password'])) return false;
    if (!$user['user_verified']) return 'unverified';
    if (hasActiveUserSession($pdo, $user['user_id'])) return 'active_session';

    // Store user information in PHP session
    $_SESSION['user_id']       = $user['user_id'];
    $_SESSION['user_email']    = $user['user_email'];
    $_SESSION['user_username'] = $user['user_username'];
    $_SESSION['user_role']     = $user['user_role'];
    
    // FIXED: Use the correct DB column to set the session flag
    $_SESSION['require_password_change'] = (int) $user['require_password_change'];

    $_SESSION['session_id'] = startUserSession($pdo);

    logActivity(
        $pdo,
        $_SESSION['user_id'],
        $_SESSION['user_email'],
        $_SESSION['user_role'] . '-login',
        'success'
    );

    return true;
}

// Authentication
function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    checkSessionTimeout();
}

function requireRole($role)
{
    requireLogin();

    // Check if the session flag is set AND is true (1)
    if (isset($_SESSION['require_password_change']) && $_SESSION['require_password_change'] === 1) {
        // Prevent infinite redirect loop if they are already on the change password page
        if (basename($_SERVER['PHP_SELF']) !== 'change-password.php') {
            header('Location: ' . BASE_URL . '/auth/change-password.php');
            exit;
        }
    }

    if ($_SESSION['user_role'] !== $role) {
        http_response_code(403);
        die('Access denied.');
    }
}

// Check if user must change password
function mustChangePassword($pdo)
{
    if (!isset($_SESSION['user_id'])) return false;
    
    if (isset($_SESSION['require_password_change'])) {
        return $_SESSION['require_password_change'] === 1;
    }

    // FIXED: Query the correct column
    $stmt = $pdo->prepare("SELECT require_password_change FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return (int) $stmt->fetchColumn() === 1;
}

// Logout
function logoutUser($pdo)
{
    if (isset($_SESSION['user_id'])) {
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['user_email'] ?? null,
            $_SESSION['user_role'] . '-logout',
            'success'
        );
    }

    endUserSession($pdo);
    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
?>
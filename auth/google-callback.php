<?php
require '../config/config.php';

$client = new Google\Client();
$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (!isset($token['error'])) {
        $client->setAccessToken($token['access_token']);

        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        
        $email = $google_account_info->email;
        $google_id = $google_account_info->id;

        $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ? OR user_email = ?");
        $stmt->execute([$google_id, $email]);
        $user = $stmt->fetch();

        if ($user) {
            if (empty($user['google_id'])) {
                $updateStmt = $pdo->prepare("UPDATE users SET google_id = ? WHERE user_id = ?");
                $updateStmt->execute([$google_id, $user['user_id']]);
            }

            if ($user['user_verified'] == 0) {
                $_SESSION['alert'] = 'Your account is not yet verified by the administration.';
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            }

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_email'] = $user['user_email'];
            $_SESSION['user_username'] = $user['user_username'];
            $_SESSION['user_role'] = $user['user_role'];
            
            // FIXED: Use the correct column name
            $_SESSION['require_password_change'] = (int) $user['require_password_change'];

            if (!empty($user['faculty_id'])) $_SESSION['faculty_id'] = $user['faculty_id'];
            if (!empty($user['student_id'])) $_SESSION['student_id'] = $user['student_id'];

            logActivity($pdo, $user['user_id'], $user['user_email'], 'login-google', 'success');

            // INTERCEPT: Force password change
            if ($_SESSION['require_password_change'] === 1) {
                header('Location: ' . BASE_URL . '/auth/change-password.php');
                exit;
            }

            if ($user['user_role'] === 'admin') {
                header('Location: ' . BASE_URL . '/app/admin/index.php');
            } else if ($user['user_role'] === 'manager') {
                header('Location: ' . BASE_URL . '/app/manager/index.php');
            } else if ($user['user_role'] === 'faculty') {
                header('Location: ' . BASE_URL . '/faculty');
            } else {
                header('Location: ' . BASE_URL . '/student');
            }
            exit;

        } else {
            $_SESSION['alert'] = 'No account found for this Google email. Please contact the administrator.';
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}

$_SESSION['alert'] = 'Google authentication failed or was cancelled.';
header('Location: ' . BASE_URL . '/index.php');
exit;
?>
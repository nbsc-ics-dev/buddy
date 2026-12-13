<?php

// Redirect
function redirect($path)
{
    header("Location: " . BASE_URL . $path);
    exit;
}

function redirectToDashboard($role) {
    switch ($role) {
        case 'admin':   header('Location: ' . BASE_URL . '/app/admin/index.php'); break;
        case 'manager': header('Location: ' . BASE_URL . '/app/manager/index.php'); break;
        case 'faculty': header('Location: ' . BASE_URL . '/faculty'); break;
        case 'student': header('Location: ' . BASE_URL . '/student'); break;
        default:        header('Location: ' . BASE_URL . '/index.php'); break;
    }
    exit;
}
?>
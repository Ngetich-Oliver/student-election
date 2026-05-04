<?php
session_start();

// Capture role from session before destroying it
$role = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Clear session data
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

// Redirect based on previous role
if ($role === 'Admin') {
    header("Location:admin_login.php");
    exit();
} elseif ($role === 'Returning Officer' || $role === 'Student') {
    header("Location:login.php");
    exit();
} else {
    // Default redirect
    header("Location:login.php");
    exit();
}
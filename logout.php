<?php
/**
 * Logout Handler
 * Destroys user session and redirects to login page
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Start session
startSession();

// Log activity if user was logged in
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'User logged out');
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Clear remember me cookie if set
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
    
    // Clear token from database
    global $db;
    $update = "UPDATE users SET remember_token = NULL WHERE remember_token = :token";
    $stmt = $db->prepare($update);
    $stmt->execute([':token' => $_COOKIE['remember_token']]);
}

// Set logout message
startSession();
$_SESSION['flash'] = [
    'type' => 'success',
    'message' => 'You have been successfully logged out.'
];

// Redirect to login page
header('Location: ' . SITE_URL . '/auth/login.php');
exit();
?>
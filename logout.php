<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Log the logout activity if user was logged in
if (isLoggedIn()) {
    $conn = getDBConnection();
    logActivity($_SESSION['user_id'], null, 'user_logout', 'User logged out');
    $conn->close();
}

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to home page
redirect(BASE_URL);
?>

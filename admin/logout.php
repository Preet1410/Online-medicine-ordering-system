<?php
require_once __DIR__ . '/../config/database.php';

// Log admin logout
if (isAdminLoggedIn() && isset($_SESSION['admin_id'])) {
    $conn = getDBConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt = $conn->prepare("INSERT INTO activity_logs (admin_id, action, description, ip_address, user_agent) VALUES (?, 'admin_logout', 'Admin logged out', ?, ?)");
    $stmt->bind_param('iss', $_SESSION['admin_id'], $ip, $userAgent);
    $stmt->execute();
    $conn->close();
}

// Clear admin session
$_SESSION = array();

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_destroy();

// Redirect to admin login
redirect(ADMIN_URL . 'login.php');
?>

<?php
// Admin Authentication Check
require_once __DIR__ . '/../../config/database.php';

if (!isAdminLoggedIn()) {
    redirect(BASE_URL . 'admin/login.php');
}

// Get admin info
function getAdminInfo() {
    if (!isset($_SESSION['admin_id'])) return null;
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $conn->close();
    return $admin;
}

// Check if admin has permission
function hasPermission($requiredRole) {
    $admin = getAdminInfo();
    if (!$admin) return false;
    
    if ($admin['role'] === 'super_admin') return true;
    return $admin['role'] === $requiredRole;
}

// Admin activity log
function logAdminActivity($action, $description = '') {
    if (!isset($_SESSION['admin_id'])) return;
    
    $conn = getDBConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (admin_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $_SESSION['admin_id'], $action, $description, $ip, $userAgent);
    $stmt->execute();
    $conn->close();
}
?>

<?php
// Add missing helper function to database.php
function logActivity($userId, $adminId, $action, $description) {
    $conn = getDBConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, admin_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iissss', $userId, $adminId, $action, $description, $ip, $userAgent);
    $stmt->execute();
    $conn->close();
}
?>

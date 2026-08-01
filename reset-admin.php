<?php
// Reset Admin Password Script
// Run this once to fix the admin password, then delete this file

require_once __DIR__ . '/config/database.php';

$conn = getDBConnection();

// Update admin password to 'admin123'
$password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = 'admin@omos.com'");
$stmt->bind_param('s', $password);

if ($stmt->execute()) {
    echo "Admin password reset successfully!<br>";
    echo "Email: admin@omos.com<br>";
    echo "Password: admin123<br>";
    echo "<br><strong>DELETE this file after use for security!</strong>";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>

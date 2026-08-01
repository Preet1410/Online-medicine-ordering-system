<?php
$pageTitle = 'Admin Login';
require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    redirect(ADMIN_URL);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($admin = $result->fetch_assoc()) {
            if ($admin['status'] !== 'active') {
                $error = 'Your account is inactive. Please contact super admin.';
            } elseif (password_verify($password, $admin['password'])) {
                // Set session variables
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];
                
                // Update last login
                $updateStmt = $conn->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $updateStmt->bind_param('i', $admin['id']);
                $updateStmt->execute();
                
                // Log activity
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $logStmt = $conn->prepare("INSERT INTO activity_logs (admin_id, action, description, ip_address, user_agent) VALUES (?, 'admin_login', 'Admin logged in', ?, ?)");
                $logStmt->bind_param('iss', $admin['id'], $ip, $userAgent);
                $logStmt->execute();
                
                $conn->close();
                redirect(ADMIN_URL);
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .login-card { background: white; border-radius: 16px; padding: 40px; max-width: 400px; margin: 50px auto; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .admin-logo { text-align: center; margin-bottom: 30px; }
        .admin-logo i { font-size: 48px; color: #667eea; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="admin-logo">
            <i class="fas fa-user-shield"></i>
            <h4 class="mt-2 mb-0">Admin Panel</h4>
            <small class="text-muted">OMOS Management System</small>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-floating mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email" required>
                <label>Email address</label>
            </div>
            <div class="form-floating mb-3">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
                <label>Password</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign In</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="<?php echo BASE_URL; ?>" class="text-muted">Back to Website</a>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

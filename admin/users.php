<?php
$pageTitle = 'Manage Users';
require_once 'includes/auth.php';

if (!hasPermission('super_admin')) {
    header('Location: index.php');
    exit;
}

$conn = getDBConnection();

// Handle block/unblock
if (isset($_GET['toggle'])) {
    $userId = intval($_GET['toggle']);
    $conn->query("UPDATE users SET status = IF(status='active', 'blocked', 'active') WHERE id = $userId");
    logAdminActivity('user_toggle', "Toggled user $userId status");
    header('Location: users.php');
    exit;
}

$users = $conn->query("SELECT u.*, COUNT(o.id) as order_count 
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    GROUP BY u.id 
    ORDER BY u.created_at DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Admin - OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar { background: #1a1a2e; min-height: 100vh; width: 260px; position: fixed; left: 0; top: 0; padding: 20px 0; }
        .admin-sidebar .nav-link { color: #a0aec0; padding: 12px 24px; }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active { background: rgba(102,126,234,0.1); color: #667eea; }
        .admin-main { margin-left: 260px; padding: 20px; background: #f7fafc; min-height: 100vh; }
        .table-container { background: white; border-radius: 12px; overflow: hidden; }
    </style>
</head>
<body>
    <nav class="admin-sidebar">
        <div class="text-center mb-4">
            <h4 class="text-white mb-0">OMOS</h4>
            <small class="text-muted">Admin Panel</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="categories.php" class="nav-link"><i class="fas fa-th-large me-2"></i>Categories</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link active"><i class="fas fa-users me-2"></i>Users</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Users</h4>
        </div>
        
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Orders</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="../assets/images/avatars/<?php echo $user['avatar'] ?: 'default-avatar.png'; ?>" 
                                     class="rounded-circle me-2" width="40" height="40">
                                <span><?php echo htmlspecialchars($user['name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></td>
                        <td><?php echo $user['order_count']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td><span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                        <td>
                            <a href="?toggle=<?php echo $user['id']; ?>" class="btn btn-sm btn-<?php echo $user['status'] === 'active' ? 'warning' : 'success'; ?>" 
                               onclick="return confirm('Are you sure?')">
                                <i class="fas fa-<?php echo $user['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

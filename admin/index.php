<?php
$pageTitle = 'Dashboard';
require_once 'includes/auth.php';

$conn = getDBConnection();

// Get statistics
$stats = [
    'total_orders' => $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'],
    'pending_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'],
    'total_products' => $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'],
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'],
    'total_revenue' => $conn->query("SELECT SUM(final_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['total'] ?? 0
];

// Get recent orders
$recentOrders = $conn->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10");

// Get top products
$topProducts = $conn->query("SELECT p.name, p.image, COUNT(oi.id) as order_count FROM products p JOIN order_items oi ON p.id = oi.product_id GROUP BY p.id ORDER BY order_count DESC LIMIT 5");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Admin - OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar { background: #1a1a2e; min-height: 100vh; width: 260px; position: fixed; left: 0; top: 0; padding: 20px 0; }
        .admin-sidebar .nav-link { color: #a0aec0; padding: 12px 24px; border-radius: 0; }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .admin-main { margin-left: 260px; padding: 20px; background: #f7fafc; min-height: 100vh; }
        .stat-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .stat-icon { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 12px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="admin-sidebar">
        <div class="text-center mb-4">
            <h4 class="text-white mb-0">OMOS</h4>
            <small class="text-muted">Admin Panel</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link active"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="categories.php" class="nav-link"><i class="fas fa-th-large me-2"></i>Categories</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link"><i class="fas fa-users me-2"></i>Users</a></li>
            <li class="nav-item"><a href="coupons.php" class="nav-link"><i class="fas fa-tag me-2"></i>Coupons</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog me-2"></i>Settings</a></li>
            <li class="nav-item mt-4"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Dashboard</h4>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" data-mdb-dropdown-init>
                    <i class="fas fa-user me-2"></i><?php echo $_SESSION['admin_name']; ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                    <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-md-4 col-lg-2">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(102, 126, 234, 0.1); color: #667eea;"><i class="fas fa-box"></i></div>
                    <h3 class="mb-1"><?php echo $stats['total_orders']; ?></h3>
                    <small class="text-muted">Total Orders</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(237, 137, 54, 0.1); color: #ed8936;"><i class="fas fa-clock"></i></div>
                    <h3 class="mb-1"><?php echo $stats['pending_orders']; ?></h3>
                    <small class="text-muted">Pending</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(72, 187, 120, 0.1); color: #48bb78;"><i class="fas fa-pills"></i></div>
                    <h3 class="mb-1"><?php echo $stats['total_products']; ?></h3>
                    <small class="text-muted">Products</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(102, 126, 234, 0.1); color: #667eea;"><i class="fas fa-users"></i></div>
                    <h3 class="mb-1"><?php echo $stats['total_users']; ?></h3>
                    <small class="text-muted">Users</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(72, 187, 120, 0.1); color: #48bb78;"><i class="fas fa-rupee-sign"></i></div>
                    <h3 class="mb-1">Rs.<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <small class="text-muted">Total Revenue</small>
                </div>
            </div>
        </div>
        
        <!-- Recent Orders -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h5 class="mb-0">Recent Orders</h5>
                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $recentOrders->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $order['order_number']; ?></td>
                            <td><?php echo htmlspecialchars($order['user_name']); ?></td>
                            <td>Rs.<?php echo number_format($order['final_amount'], 2); ?></td>
                            <td><span class="badge bg-<?php echo $order['status'] === 'delivered' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'info'); ?>"><?php echo ucfirst($order['status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td><a href="order-view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

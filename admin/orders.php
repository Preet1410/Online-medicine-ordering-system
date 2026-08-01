<?php
$pageTitle = 'Manage Orders';
require_once 'includes/auth.php';

$conn = getDBConnection();

// Handle status update
if (isset($_POST['update_status'])) {
    $orderId = intval($_POST['order_id']);
    $newStatus = sanitize($_POST['status']);
    $conn->query("UPDATE orders SET status = '$newStatus' WHERE id = $orderId");
    logAdminActivity('order_update', "Updated order $orderId status to $newStatus");
}

// Get all orders with user info
$orders = $conn->query("SELECT o.*, u.name as user_name, u.email as user_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC");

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
            <li class="nav-item"><a href="orders.php" class="nav-link active"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="categories.php" class="nav-link"><i class="fas fa-th-large me-2"></i>Categories</a></li>
            <li class="nav-item"><a href="users.php" class="nav-link"><i class="fas fa-users me-2"></i>Users</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Orders</h4>
        </div>
        
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): 
                        $statusBadge = match($order['status']) {
                            'pending' => 'warning',
                            'processing' => 'info',
                            'shipped' => 'primary',
                            'delivered' => 'success',
                            'cancelled' => 'danger',
                            default => 'secondary'
                        };
                    ?>
                    <tr>
                        <td><?php echo $order['order_number']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($order['user_name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($order['user_email']); ?></small>
                        </td>
                        <td>Rs.<?php echo number_format($order['final_amount'], 2); ?></td>
                        <td><span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>"><?php echo ucfirst($order['payment_status']); ?></span></td>
                        <td><span class="badge bg-<?php echo $statusBadge; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-mdb-modal-init data-mdb-target="#statusModal<?php echo $order['id']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="order-view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-info"><i class="fas fa-eye"></i></a>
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

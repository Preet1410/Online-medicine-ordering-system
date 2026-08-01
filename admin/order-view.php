<?php
$pageTitle = 'Order Details';
require_once 'includes/auth.php';

$conn = getDBConnection();
$orderId = intval($_GET['id'] ?? 0);

if (!$orderId) {
    header('Location: orders.php');
    exit;
}

// Get order with user info
$orderQuery = "SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?";
$stmt = $conn->prepare($orderQuery);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$itemsQuery = "SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$itemsStmt = $conn->prepare($itemsQuery);
$itemsStmt->bind_param('i', $orderId);
$itemsStmt->execute();
$orderItems = $itemsStmt->get_result();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = sanitize($_POST['status']);
    $updateStmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $updateStmt->bind_param('si', $newStatus, $orderId);
    $updateStmt->execute();
    logAdminActivity('order_update', "Updated order {$order['order_number']} status to $newStatus");
    header("Location: order-view.php?id=$orderId");
    exit;
}

$conn->close();

$statusClass = match($order['status']) {
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger',
    default => 'secondary'
};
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
    </style>
</head>
<body>
    <nav class="admin-sidebar">
        <div class="text-center mb-4"><h4 class="text-white mb-0">OMOS</h4><small class="text-muted">Admin Panel</small></div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="orders.php" class="nav-link active"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-0">Order #<?php echo $order['order_number']; ?></h4>
                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($order['status']); ?></span>
            </div>
            <a href="orders.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header bg-white"><h5 class="mb-0">Order Items</h5></div>
                    <div class="card-body">
                        <?php while ($item = $orderItems->fetch_assoc()): ?>
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <img src="../assets/images/products/<?php echo $item['image']; ?>" width="60" height="60" class="rounded">
                            <div class="ms-3 flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × Rs.<?php echo number_format($item['unit_price'], 2); ?></small>
                            </div>
                            <div class="text-end"><strong>Rs.<?php echo number_format($item['total_price'], 2); ?></strong></div>
                        </div>
                        <?php endwhile; ?>
                        
                        <div class="row mt-4">
                            <div class="col-md-6 offset-md-6">
                                <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span>Rs.<?php echo number_format($order['total_amount'], 2); ?></span></div>
                                <div class="d-flex justify-content-between mb-2"><span>Tax</span><span>Rs.<?php echo number_format($order['tax_amount'], 2); ?></span></div>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <div class="d-flex justify-content-between mb-2 text-success"><span>Discount</span><span>-Rs.<?php echo number_format($order['discount_amount'], 2); ?></span></div>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between pt-2 border-top"><h5 class="mb-0">Total</h5><h5 class="mb-0 text-primary">Rs.<?php echo number_format($order['final_amount'], 2); ?></h5></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header bg-white"><h5 class="mb-0">Customer</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong><?php echo htmlspecialchars($order['user_name']); ?></strong></p>
                        <p class="mb-1 text-muted"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($order['user_email']); ?></p>
                        <p class="mb-0 text-muted"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($order['user_phone'] ?: 'N/A'); ?></p>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-white"><h5 class="mb-0">Shipping Address</h5></div>
                    <div class="card-body">
                        <p class="mb-1"><strong><?php echo htmlspecialchars($order['shipping_name']); ?></strong></p>
                        <p class="mb-1"><?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                        <p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?><br><?php echo htmlspecialchars($order['shipping_city']); ?>, <?php echo htmlspecialchars($order['shipping_state']); ?> - <?php echo htmlspecialchars($order['shipping_pincode']); ?></p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0">Update Status</h5></div>
                    <div class="card-body">
                        <form method="POST">
                            <select name="status" class="form-select mb-3">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-primary w-100">Update Status</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

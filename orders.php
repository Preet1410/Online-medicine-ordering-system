<?php
$pageTitle = 'My Orders';
require_once 'includes/header.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'orders.php';
    redirect('login.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Get all orders
$ordersQuery = "SELECT o.*, 
                (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as total_items
                FROM orders o 
                WHERE o.user_id = ? 
                ORDER BY o.created_at DESC";
$stmt = $conn->prepare($ordersQuery);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result();

$conn->close();
?>

<section class="bg-light py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">My Orders</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item"><a href="profile.php">Profile</a></li>
                        <li class="breadcrumb-item active">Orders</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <?php if ($orders->num_rows > 0): ?>
            <?php while ($order = $orders->fetch_assoc()): 
                $statusClass = match($order['status']) {
                    'pending' => 'status-pending',
                    'processing' => 'status-processing',
                    'shipped' => 'status-shipped',
                    'delivered' => 'status-delivered',
                    'cancelled' => 'status-cancelled',
                    default => 'status-pending'
                };
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <span class="order-number"><?php echo $order['order_number']; ?></span>
                        <p class="order-date mb-0"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                    <span class="order-status <?php echo $statusClass; ?>"><?php echo ucfirst($order['status']); ?></span>
                </div>
                <div class="order-items mb-3">
                    <p class="text-muted mb-1"><?php echo $order['total_items']; ?> items</p>
                    <p class="mb-0"><strong>Total:</strong> Rs.<?php echo number_format($order['final_amount'], 2); ?></p>
                </div>
                <div class="order-footer">
                    <div>
                        <span class="text-muted">Payment: </span>
                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                    <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">
                        View Details
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-box fa-4x text-muted mb-4"></i>
                <h4>No orders yet</h4>
                <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping now!</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

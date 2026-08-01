<?php
$pageTitle = 'Order Details';
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$orderId = intval($_GET['id'] ?? 0);
if (!$orderId) {
    redirect('orders.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Get order details
$orderQuery = "SELECT o.* FROM orders o WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($orderQuery);
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    $conn->close();
    redirect('orders.php');
}

// Get order items
$itemsQuery = "SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$itemsStmt = $conn->prepare($itemsQuery);
$itemsStmt->bind_param('i', $orderId);
$itemsStmt->execute();
$orderItems = $itemsStmt->get_result();

$conn->close();

$statusClass = match($order['status']) {
    'pending' => 'status-pending',
    'processing' => 'status-processing',
    'shipped' => 'status-shipped',
    'delivered' => 'status-delivered',
    'cancelled' => 'status-cancelled',
    default => 'status-pending'
};
?>

<section class="bg-light py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">Order #<?php echo $order['order_number']; ?></h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item"><a href="orders.php">Orders</a></li>
                        <li class="breadcrumb-item active"><?php echo $order['order_number']; ?></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <!-- Order Status -->
                <div class="order-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <span class="order-status <?php echo $statusClass; ?> mb-2 d-inline-block"><?php echo ucfirst($order['status']); ?></span>
                            <p class="text-muted mb-0">Placed on <?php echo date('F d, Y h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <a href="#" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print
                        </a>
                    </div>
                    
                    <!-- Progress Tracker -->
                    <div class="position-relative mb-4">
                        <div class="progress" style="height: 4px;">
                            <?php 
                            $progress = match($order['status']) {
                                'pending' => 25,
                                'processing' => 50,
                                'shipped' => 75,
                                'delivered' => 100,
                                default => 0
                            };
                            ?>
                            <div class="progress-bar bg-primary" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between position-absolute w-100" style="top: -8px;">
                            <div class="bg-<?php echo $progress >= 25 ? 'primary' : 'light'; ?> rounded-circle" style="width: 20px; height: 20px;"></div>
                            <div class="bg-<?php echo $progress >= 50 ? 'primary' : 'light'; ?> rounded-circle" style="width: 20px; height: 20px;"></div>
                            <div class="bg-<?php echo $progress >= 75 ? 'primary' : 'light'; ?> rounded-circle" style="width: 20px; height: 20px;"></div>
                            <div class="bg-<?php echo $progress >= 100 ? 'primary' : 'light'; ?> rounded-circle" style="width: 20px; height: 20px;"></div>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <h6 class="mb-3">Order Items</h6>
                    <?php while ($item = $orderItems->fetch_assoc()): ?>
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <img src="assets/images/products/<?php echo $item['image']; ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             class="rounded" width="80" height="80" style="object-fit: cover;">
                        <div class="ms-3 flex-grow-1">
                            <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                            <p class="text-muted mb-0">Rs.<?php echo number_format($item['unit_price'], 2); ?> × <?php echo $item['quantity']; ?></p>
                        </div>
                        <div class="text-end">
                            <strong>Rs.<?php echo number_format($item['total_price'], 2); ?></strong>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <!-- Shipping Address -->
                <div class="order-card">
                    <h6 class="mb-3">Shipping Address</h6>
                    <p class="mb-1"><strong><?php echo htmlspecialchars($order['shipping_name']); ?></strong></p>
                    <p class="mb-1"><?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                    <p class="mb-0 text-muted">
                        <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?><br>
                        <?php echo htmlspecialchars($order['shipping_city']); ?>, <?php echo htmlspecialchars($order['shipping_state']); ?> - <?php echo htmlspecialchars($order['shipping_pincode']); ?>
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Order Summary -->
                <div class="cart-summary">
                    <h5 class="mb-4">Order Summary</h5>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>Rs.<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Tax</span>
                        <span>Rs.<?php echo number_format($order['tax_amount'], 2); ?></span>
                    </div>
                    
                    <?php if ($order['discount_amount'] > 0): ?>
                    <div class="summary-row text-success">
                        <span>Discount</span>
                        <span>-Rs.<?php echo number_format($order['discount_amount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>Rs.<?php echo number_format($order['final_amount'], 2); ?></span>
                    </div>
                    
                    <div class="mt-4">
                        <p class="mb-1"><strong>Payment Method</strong></p>
                        <p class="text-muted mb-0"><?php echo strtoupper($order['payment_method']); ?></p>
                    </div>
                    
                    <div class="mt-3">
                        <p class="mb-1"><strong>Payment Status</strong></p>
                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Need Help -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-question-circle me-2"></i>Need Help?</h6>
                        <p class="text-muted small mb-3">If you have any issues with your order, please contact our support team.</p>
                        <a href="contact.php" class="btn btn-outline-primary btn-sm w-100">Contact Support</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

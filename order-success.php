<?php
$pageTitle = 'Order Confirmation';
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$orderId = intval($_GET['order_id'] ?? 0);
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
    redirect('orders.php');
}

// Get order items
$itemsQuery = "SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$itemsStmt = $conn->prepare($itemsQuery);
$itemsStmt->bind_param('i', $orderId);
$itemsStmt->execute();
$orderItems = $itemsStmt->get_result();

$conn->close();
?>

<section class="section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle text-success fa-5x"></i>
                    </div>
                    <h2>Order Confirmed!</h2>
                    <p class="text-muted">Thank you for your order. We'll send you a confirmation email shortly.</p>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Order #<?php echo $order['order_number']; ?></h5>
                        <span class="badge bg-<?php echo $order['status'] === 'delivered' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Order Date</p>
                                <p class="mb-0 fw-bold"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="text-muted mb-1">Payment Status</p>
                                <p class="mb-0 fw-bold">
                                    <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <h6 class="mb-3">Order Items</h6>
                        <?php while ($item = $orderItems->fetch_assoc()): ?>
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <img src="assets/images/products/<?php echo $item['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 class="rounded" width="60" height="60" style="object-fit: cover;">
                            <div class="ms-3 flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <p class="text-muted mb-0">Qty: <?php echo $item['quantity']; ?></p>
                            </div>
                            <div class="text-end">
                                <strong>Rs.<?php echo number_format($item['total_price'], 2); ?></strong>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <div class="row mt-4">
                            <div class="col-md-6 offset-md-6">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal</span>
                                    <strong>Rs.<?php echo number_format($order['total_amount'], 2); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tax</span>
                                    <strong>Rs.<?php echo number_format($order['tax_amount'], 2); ?></strong>
                                </div>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <div class="d-flex justify-content-between mb-2 text-success">
                                    <span>Discount</span>
                                    <strong>-Rs.<?php echo number_format($order['discount_amount'], 2); ?></strong>
                                </div>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between pt-2 border-top">
                                    <h5 class="mb-0">Total</h5>
                                    <h5 class="mb-0 text-primary">Rs.<?php echo number_format($order['final_amount'], 2); ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex gap-3 justify-content-center">
                    <a href="orders.php" class="btn btn-outline-primary">
                        <i class="fas fa-box me-2"></i>View All Orders
                    </a>
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-pills me-2"></i>Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

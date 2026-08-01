<?php
$pageTitle = 'Payment';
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
$orderQuery = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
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

<section class="bg-light py-4">
    <div class="container">
        <h1 class="h3 mb-0">Complete Payment</h1>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Order #<?php echo $order['order_number']; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <h6>Order Items</h6>
                            <?php while ($item = $orderItems->fetch_assoc()): ?>
                            <div class="d-flex align-items-center mb-2">
                                <img src="assets/images/products/<?php echo $item['image']; ?>" width="50" height="50" class="rounded me-3">
                                <div>
                                    <p class="mb-0"><?php echo htmlspecialchars(substr($item['name'], 0, 30)); ?></p>
                                    <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <span>Subtotal:</span>
                            <strong>Rs.<?php echo number_format($order['total_amount'], 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Tax:</span>
                            <strong>Rs.<?php echo number_format($order['tax_amount'], 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span>Total:</span>
                            <h5 class="text-primary mb-0">Rs.<?php echo number_format($order['final_amount'], 2); ?></h5>
                        </div>
                        
                        <div id="paymentSection">
                            <button id="payBtn" class="btn btn-primary btn-lg w-100" 
                                    onclick="initiateRazorpay('<?php echo $order['order_number']; ?>', <?php echo $order['final_amount'] * 100; ?>)">
                                <i class="fas fa-credit-card me-2"></i>Pay Now
                            </button>
                        </div>
                        
                        <div id="paymentSuccess" class="d-none text-center">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <h5>Payment Successful!</h5>
                            <p class="text-muted">Your order has been confirmed.</p>
                            <a href="order-success.php?order_id=<?php echo $orderId; ?>" class="btn btn-primary">View Order</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function initiateRazorpay(orderId, amount) {
    // In production, fetch order details from server
    var options = {
        "key": "rzp_test_xxxxxxxxxxxx", // Replace with your Razorpay test key from dashboard
        "amount": amount,
        "currency": "INR",
        "name": "OMOS",
        "description": "Order " + orderId,
        "order_id": orderId,
        "handler": function (response) {
            // Handle successful payment
            document.getElementById('paymentSection').classList.add('d-none');
            document.getElementById('paymentSuccess').classList.remove('d-none');
            
            // Send payment details to server
            fetch('verify-payment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'order_id=<?php echo $orderId; ?>&payment_id=' + response.razorpay_payment_id
            });
        },
        "prefill": {
            "name": "<?php echo $_SESSION['user_name']; ?>",
            "email": "<?php echo $_SESSION['user_email']; ?>"
        },
        "theme": {
            "color": "#667eea"
        }
    };
    var rzp = new Razorpay(options);
    rzp.open();
}
</script>

<?php require_once 'includes/footer.php'; ?>

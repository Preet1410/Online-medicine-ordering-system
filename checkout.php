<?php
$pageTitle = 'Checkout';
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'checkout.php';
    redirect('login.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Check for buy now option
$buyNowProductId = isset($_GET['buy_now']) ? intval($_GET['buy_now']) : 0;

// Get cart items or buy now product
if ($buyNowProductId > 0) {
    // Single product checkout
    $productQuery = "SELECT p.*, c.name as category_name FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.id = ? AND p.status = 'active'";
    $stmt = $conn->prepare($productQuery);
    $stmt->bind_param('i', $buyNowProductId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if (!$product) {
        redirect('products.php');
    }
    
    $items = [[
        'product_id' => $product['id'],
        'name' => $product['name'],
        'image' => $product['image'],
        'unit_price' => $product['sale_price'] ?: $product['price'],
        'quantity' => 1,
        'total' => $product['sale_price'] ?: $product['price'],
        'requires_prescription' => $product['requires_prescription']
    ]];
    $isBuyNow = true;
} else {
    // Cart checkout
    $cartQuery = "SELECT c.*, p.name, p.image, p.price, p.sale_price, p.requires_prescription 
                  FROM carts c 
                  JOIN products p ON c.product_id = p.id 
                  WHERE c.user_id = ? AND p.status = 'active'";
    $stmt = $conn->prepare($cartQuery);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while ($item = $result->fetch_assoc()) {
        $itemPrice = $item['sale_price'] ?: $item['price'];
        $items[] = [
            'product_id' => $item['product_id'],
            'name' => $item['name'],
            'image' => $item['image'],
            'unit_price' => $itemPrice,
            'quantity' => $item['quantity'],
            'total' => $itemPrice * $item['quantity'],
            'requires_prescription' => $item['requires_prescription']
        ];
    }
    $isBuyNow = false;
}

// Redirect if no items
if (empty($items)) {
    redirect('cart.php');
}

// Calculate totals
$subtotal = array_sum(array_column($items, 'total'));
$taxRate = 0.18;
$tax = $subtotal * $taxRate;
$shipping = $subtotal > 500 ? 0 : 50;
$discount = 0;
$total = $subtotal + $tax + $shipping - $discount;

// Get user details for pre-filling
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get saved addresses (for future enhancement)
// For now, we'll use user profile info

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingName = sanitize($_POST['shipping_name'] ?? $user['name']);
    $shippingPhone = sanitize($_POST['shipping_phone'] ?? $user['phone']);
    $shippingAddress = sanitize($_POST['shipping_address'] ?? '');
    $shippingCity = sanitize($_POST['shipping_city'] ?? '');
    $shippingState = sanitize($_POST['shipping_state'] ?? '');
    $shippingPincode = sanitize($_POST['shipping_pincode'] ?? '');
    $paymentMethod = sanitize($_POST['payment_method'] ?? '');
    $notes = sanitize($_POST['order_notes'] ?? '');
    
    // Validation
    if (empty($shippingName)) $errors[] = 'Name is required';
    if (empty($shippingPhone) || !preg_match('/^[0-9]{10}$/', $shippingPhone)) $errors[] = 'Valid phone number is required';
    if (empty($shippingAddress)) $errors[] = 'Address is required';
    if (empty($shippingCity)) $errors[] = 'City is required';
    if (empty($shippingState)) $errors[] = 'State is required';
    if (empty($shippingPincode) || !preg_match('/^[0-9]{6}$/', $shippingPincode)) $errors[] = 'Valid 6-digit PIN code is required';
    if (empty($paymentMethod)) $errors[] = 'Please select a payment method';
    
    // Check for prescription if required
    $requiresPrescription = false;
    foreach ($items as $item) {
        if ($item['requires_prescription']) {
            $requiresPrescription = true;
            break;
        }
    }
    
    if (empty($errors)) {
        // Generate order number
        $orderNumber = 'ORD' . date('Ymd') . rand(1000, 9999);
        
        // Insert order
        $orderQuery = "INSERT INTO orders (order_number, user_id, total_amount, discount_amount, tax_amount, 
                       final_amount, status, payment_status, payment_method, shipping_name, shipping_phone, 
                       shipping_address, shipping_city, shipping_state, shipping_pincode, notes) 
                       VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($orderQuery);
        $stmt->bind_param('siddddssssssss', 
            $orderNumber, $userId, $subtotal, $discount, $tax, $total,
            $paymentMethod, $shippingName, $shippingPhone, $shippingAddress,
            $shippingCity, $shippingState, $shippingPincode, $notes
        );
        
        if ($stmt->execute()) {
            $orderId = $stmt->insert_id;
            
            // Insert order items
            $itemQuery = "INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)";
            $itemStmt = $conn->prepare($itemQuery);
            
            foreach ($items as $item) {
                $itemStmt->bind_param('iiidd', $orderId, $item['product_id'], $item['quantity'], $item['unit_price'], $item['total']);
                $itemStmt->execute();
            }
            
            // Clear cart if not buy now
            if (!$isBuyNow) {
                $clearCart = $conn->prepare("DELETE FROM carts WHERE user_id = ?");
                $clearCart->bind_param('i', $userId);
                $clearCart->execute();
            }
            
            // Log activity
            logActivity($userId, null, 'order_placed', "Order placed: $orderNumber");
            
            $conn->close();
            
            // Redirect to payment or order confirmation
            if ($paymentMethod === 'cod') {
                redirect('order-success.php?order_id=' . $orderId);
            } else {
                redirect('payment.php?order_id=' . $orderId);
            }
        } else {
            $errors[] = 'Failed to place order. Please try again.';
        }
    }
}

$conn->close();
?>

<!-- Checkout Header -->
<section class="bg-light py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">Checkout</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                        <li class="breadcrumb-item active">Checkout</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<!-- Checkout Content -->
<section class="section-padding">
    <div class="container">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="needs-validation" novalidate>
            <div class="row g-4">
                <!-- Left Column - Shipping & Payment -->
                <div class="col-lg-8">
                    <!-- Shipping Information -->
                    <div class="checkout-section">
                        <h5><i class="fas fa-map-marker-alt me-2"></i>Shipping Information</h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" name="shipping_name" id="shipping_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" placeholder="Full Name" required>
                                    <label for="shipping_name">Full Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="tel" name="shipping_phone" id="shipping_phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                           placeholder="Phone Number" required pattern="[0-9]{10}">
                                    <label for="shipping_phone">Phone Number</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea name="shipping_address" id="shipping_address" class="form-control" 
                                              placeholder="Address" style="height: 100px;" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    <label for="shipping_address">Delivery Address</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" name="shipping_city" id="shipping_city" class="form-control" 
                                           placeholder="City" required>
                                    <label for="shipping_city">City</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" name="shipping_state" id="shipping_state" class="form-control" 
                                           placeholder="State" required>
                                    <label for="shipping_state">State</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" name="shipping_pincode" id="shipping_pincode" class="form-control" 
                                           placeholder="PIN Code" required pattern="[0-9]{6}">
                                    <label for="shipping_pincode">PIN Code</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea name="order_notes" id="order_notes" class="form-control" 
                                              placeholder="Order Notes (Optional)" style="height: 80px;"></textarea>
                                    <label for="order_notes">Order Notes (Optional)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Prescription Upload (if required) -->
                    <?php 
                    $requiresPrescription = false;
                    foreach ($items as $item) {
                        if ($item['requires_prescription']) {
                            $requiresPrescription = true;
                            break;
                        }
                    }
                    ?>
                    <?php if ($requiresPrescription): ?>
                    <div class="checkout-section border-warning">
                        <h5><i class="fas fa-prescription-bottle-alt me-2 text-warning"></i>Prescription Required</h5>
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Some items in your order require a valid prescription. Please upload your prescription.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload Prescription</label>
                            <input type="file" name="prescription" class="form-control" accept="image/*,.pdf">
                            <small class="text-muted">Accepted formats: JPG, PNG, PDF (Max 5MB)</small>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Payment Methods -->
                    <div class="checkout-section">
                        <h5><i class="fas fa-credit-card me-2"></i>Payment Method</h5>
                        
                        <div class="payment-method active" onclick="selectPayment('cod')">
                            <input type="radio" name="payment_method" id="payment_cod" value="cod" checked>
                            <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="flex-grow-1">
                                <strong>Cash on Delivery</strong>
                                <p class="mb-0 small text-muted">Pay when you receive your order</p>
                            </div>
                        </div>
                        
                        <div class="payment-method" onclick="selectPayment('razorpay')">
                            <input type="radio" name="payment_method" id="payment_razorpay" value="razorpay">
                            <div class="payment-icon"><i class="fas fa-credit-card"></i></div>
                            <div class="flex-grow-1">
                                <strong>Pay Online (Card/UPI/Netbanking)</strong>
                                <p class="mb-0 small text-muted">Secure payment via Razorpay</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column - Order Summary -->
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h5 class="mb-4">Order Summary</h5>
                        
                        <!-- Order Items -->
                        <div class="mb-4">
                            <?php foreach ($items as $item): ?>
                            <div class="d-flex gap-3 mb-3">
                                <img src="assets/images/products/<?php echo $item['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     class="rounded" width="60" height="60" style="object-fit: cover;"
                                     onerror="this.src='assets/images/default-product.png'">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 small"><?php echo htmlspecialchars(substr($item['name'], 0, 40)); ?>...</h6>
                                    <p class="mb-0 text-muted small">
                                        ₹<?php echo number_format($item['unit_price'], 2); ?> × <?php echo $item['quantity']; ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <strong>₹<?php echo number_format($item['total'], 2); ?></strong>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <hr class="my-3">
                        
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>GST (18%)</span>
                            <span>₹<?php echo number_format($tax, 2); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span>
                                <?php if ($shipping > 0): ?>
                                ₹<?php echo number_format($shipping, 2); ?>
                                <?php else: ?>
                                <span class="text-success">Free</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total</span>
                            <span>₹<?php echo number_format($total, 2); ?></span>
                        </div>
                        
                        <!-- Terms -->
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label small" for="terms">
                                I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and confirm that all information is correct.
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-lock me-2"></i>Place Order
                        </button>
                        
                        <p class="text-muted small text-center mt-3 mb-0">
                            <i class="fas fa-shield-alt me-1"></i>Your data is secure and encrypted
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
function selectPayment(method) {
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('active');
    });
    document.getElementById('payment_' + method).closest('.payment-method').classList.add('active');
    document.getElementById('payment_' + method).checked = true;
}

// Form validation
document.querySelector('.needs-validation').addEventListener('submit', function(e) {
    if (!this.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
    }
    this.classList.add('was-validated');
});
</script>

<?php require_once 'includes/footer.php'; ?>

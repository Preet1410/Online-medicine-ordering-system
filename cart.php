<?php
$pageTitle = 'Shopping Cart';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'cart.php';
    redirect('login.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $cartId => $quantity) {
            $quantity = max(1, intval($quantity));
            $updateStmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ? AND user_id = ?");
            $updateStmt->bind_param('iii', $quantity, $cartId, $userId);
            $updateStmt->execute();
        }
    }
    
    if (isset($_POST['remove_item'])) {
        $cartId = intval($_POST['remove_item']);
        $removeStmt = $conn->prepare("DELETE FROM carts WHERE id = ? AND user_id = ?");
        $removeStmt->bind_param('ii', $cartId, $userId);
        $removeStmt->execute();
    }
    
    if (isset($_POST['apply_coupon'])) {
        $couponCode = sanitize($_POST['coupon_code']);
        // Coupon validation logic here
    }
}

// Get cart items
$cartQuery = "SELECT c.*, p.name, p.image, p.price, p.sale_price, p.stock_quantity 
              FROM carts c 
              JOIN products p ON c.product_id = p.id 
              WHERE c.user_id = ? AND p.status = 'active'";
$cartStmt = $conn->prepare($cartQuery);
$cartStmt->bind_param('i', $userId);
$cartStmt->execute();
$cartItems = $cartStmt->get_result();

// Calculate totals
$subtotal = 0;
$cartCount = 0;
$items = [];

while ($item = $cartItems->fetch_assoc()) {
    $itemPrice = $item['sale_price'] ?: $item['price'];
    $item['unit_price'] = $itemPrice;
    $item['total'] = $itemPrice * $item['quantity'];
    $subtotal += $item['total'];
    $cartCount += $item['quantity'];
    $items[] = $item;
}

// Tax and shipping calculation
$taxRate = 0.18; // 18% GST
$tax = $subtotal * $taxRate;
$shipping = $subtotal > 500 ? 0 : 50; // Free shipping above ₹500
$total = $subtotal + $tax + $shipping;

// Get available coupons
$couponsQuery = "SELECT * FROM coupons WHERE status = 'active' AND valid_from <= CURDATE() 
                 AND (valid_until IS NULL OR valid_until >= CURDATE())";
$coupons = $conn->query($couponsQuery);

$conn->close();
?>

<!-- Cart Header -->
<section class="bg-light py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">Shopping Cart</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">Cart</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<!-- Cart Content -->
<section class="section-padding">
    <div class="container">
        <?php if (count($items) > 0): ?>
        <form method="POST" id="cartForm">
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><?php echo $cartCount; ?> Items in Cart</h5>
                        <a href="products.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                        </a>
                    </div>
                    
                    <?php foreach ($items as $item): ?>
                    <div class="cart-item" data-cart-item="<?php echo $item['id']; ?>">
                        <div class="cart-item-image">
                            <img src="assets/images/products/<?php echo $item['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='assets/images/default-product.png'">
                        </div>
                        <div class="cart-item-details">
                            <h5 class="cart-item-title">
                                <a href="product.php?id=<?php echo $item['product_id']; ?>" class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars(substr($item['name'], 0, 50)); ?>
                                </a>
                            </h5>
                            <p class="text-muted small mb-2">
                                ₹<?php echo number_format($item['unit_price'], 2); ?> per unit
                            </p>
                            
                            <!-- Quantity Selector -->
                            <div class="quantity-selector" style="max-width: 140px;">
                                <button type="button" class="btn-minus" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                                <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="1" max="<?php echo min($item['stock_quantity'], 10); ?>"
                                       class="cart-quantity" data-cart-id="<?php echo $item['id']; ?>"
                                       onchange="this.form.submit()">
                                <button type="button" class="btn-plus" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="cart-item-price mb-2">
                                ₹<?php echo number_format($item['total'], 2); ?>
                            </p>
                            <button type="submit" name="remove_item" value="<?php echo $item['id']; ?>" 
                                    class="btn btn-link text-danger p-0 btn-remove-cart" data-cart-id="<?php echo $item['id']; ?>">
                                <i class="fas fa-trash-alt me-1"></i>Remove
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" name="update_cart" class="d-none">Update</button>
                </div>
                
                <!-- Cart Summary -->
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h5 class="mb-4">Order Summary</h5>
                        
                        <!-- Coupon Code -->
                        <div class="mb-4">
                            <label class="form-label">Have a coupon?</label>
                            <div class="input-group">
                                <input type="text" name="coupon_code" class="form-control" placeholder="Enter code">
                                <button type="submit" name="apply_coupon" class="btn btn-outline-primary">
                                    Apply
                                </button>
                            </div>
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
                            <span><?php echo $shipping > 0 ? '₹' . number_format($shipping, 2) : '<span class="text-success">Free</span>'; ?></span>
                        </div>
                        
                        <?php if (isset($discount) && $discount > 0): ?>
                        <div class="summary-row text-success">
                            <span>Discount</span>
                            <span>-₹<?php echo number_format($discount, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="summary-row total">
                            <span>Total</span>
                            <span class="cart-total-amount">₹<?php echo number_format($total, 2); ?></span>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-primary btn-lg w-100 mt-4">
                            <i class="fas fa-shopping-bag me-2"></i>Proceed to Checkout
                        </a>
                        
                        <p class="text-muted small text-center mt-3 mb-0">
                            <i class="fas fa-shield-alt me-1"></i>Secure checkout
                        </p>
                    </div>
                    
                    <!-- Available Coupons -->
                    <?php if ($coupons->num_rows > 0): ?>
                    <div class="card mt-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-tag me-2"></i>Available Coupons</h6>
                        </div>
                        <div class="card-body">
                            <?php while ($coupon = $coupons->fetch_assoc()): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                <div>
                                    <code class="fw-bold text-primary"><?php echo strtoupper($coupon['code']); ?></code>
                                    <p class="mb-0 small text-muted">
                                        <?php echo $coupon['type'] === 'percentage' ? $coupon['value'] . '% off' : '₹' . $coupon['value'] . ' off'; ?>
                                    </p>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        onclick="document.querySelector('input[name=coupon_code]').value='<?php echo $coupon['code']; ?>'">
                                    Copy
                                </button>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
        
        <script>
        function updateQuantity(cartId, change) {
            const input = document.querySelector(`input[name="quantity[${cartId}]"]`);
            const newValue = parseInt(input.value) + change;
            const max = parseInt(input.max);
            
            if (newValue >= 1 && newValue <= max) {
                input.value = newValue;
                input.form.submit();
            }
        }
        </script>
        
        <?php else: ?>
        <!-- Empty Cart -->
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fas fa-shopping-cart fa-5x text-muted"></i>
            </div>
            <h3>Your cart is empty</h3>
            <p class="text-muted mb-4">Looks like you haven't added any products to your cart yet.</p>
            <a href="products.php" class="btn btn-primary btn-lg">
                <i class="fas fa-pills me-2"></i>Start Shopping
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

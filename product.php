<?php
$pageTitle = 'Product Details';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get product ID
$productId = intval($_GET['id'] ?? 0);

if (!$productId) {
    redirect('products.php');
}

// Get product details
$productQuery = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                 FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.id = ? AND p.status = 'active'";
$stmt = $conn->prepare($productQuery);
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    redirect('products.php');
}

// Get related products
$relatedQuery = "SELECT p.*, c.name as category_name FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
                 ORDER BY RAND() LIMIT 4";
$relatedStmt = $conn->prepare($relatedQuery);
$relatedStmt->bind_param('ii', $product['category_id'], $productId);
$relatedStmt->execute();
$relatedProducts = $relatedStmt->get_result();

// Get reviews
$reviewsQuery = "SELECT r.*, u.name as user_name, u.avatar as user_avatar 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 WHERE r.product_id = ? AND r.status = 'approved' 
                 ORDER BY r.created_at DESC LIMIT 5";
$reviewsStmt = $conn->prepare($reviewsQuery);
$reviewsStmt->bind_param('i', $productId);
$reviewsStmt->execute();
$reviews = $reviewsStmt->get_result();

// Calculate average rating
$avgRatingQuery = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                   FROM reviews WHERE product_id = ? AND status = 'approved'";
$avgStmt = $conn->prepare($avgRatingQuery);
$avgStmt->bind_param('i', $productId);
$avgStmt->execute();
$ratingData = $avgStmt->get_result()->fetch_assoc();
$avgRating = round($ratingData['avg_rating'], 1);
$totalReviews = $ratingData['total_reviews'];

$conn->close();

// Calculate discount percentage
$discountPercent = 0;
if ($product['sale_price'] && $product['price'] > $product['sale_price']) {
    $discountPercent = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
}
?>

<!-- Breadcrumb -->
<section class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                <li class="breadcrumb-item"><a href="products.php?category=<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars(substr($product['name'], 0, 30)); ?>...</li>
            </ol>
        </nav>
    </div>
</section>

<!-- Product Details -->
<section class="section-padding">
    <div class="container">
        <div class="row g-5">
            <!-- Product Gallery -->
            <div class="col-lg-5">
                <div class="product-gallery">
                    <div class="main-image product-image-zoom">
                        <img src="assets/images/products/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             id="mainProductImage" class="img-fluid rounded"
                             onerror="this.src='assets/images/default-product.png'">
                    </div>
                    <?php if (!empty($product['gallery'])): 
                        $galleryImages = explode(',', $product['gallery']);
                    ?>
                    <div class="thumbnail-list mt-3">
                        <div class="thumbnail active" data-mdb-toggle="tooltip" title="Main Image">
                            <img src="assets/images/products/<?php echo $product['image']; ?>" 
                                 alt="Main"
                                 onerror="this.src='assets/images/default-product.png'">
                        </div>
                        <?php foreach ($galleryImages as $img): ?>
                        <div class="thumbnail">
                            <img src="assets/images/products/<?php echo trim($img); ?>" 
                                 alt="Gallery"
                                 onerror="this.src='assets/images/default-product.png'">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Share Buttons -->
                <div class="mt-4 text-center">
                    <p class="text-muted mb-2">Share this product:</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(BASE_URL . 'product.php?id=' . $productId); ?>" 
                           target="_blank" class="btn btn-sm btn-primary" style="background: #3b5998;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($product['name']); ?>&url=<?php echo urlencode(BASE_URL . 'product.php?id=' . $productId); ?>" 
                           target="_blank" class="btn btn-sm btn-primary" style="background: #1da1f2;">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://wa.me/?text=<?php echo urlencode($product['name'] . ' - ' . BASE_URL . 'product.php?id=' . $productId); ?>" 
                           target="_blank" class="btn btn-sm btn-primary" style="background: #25d366;">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-7">
                <div class="product-details">
                    <!-- Category & Rating -->
                    <div class="product-meta">
                        <span class="badge bg-primary">
                            <?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?>
                        </span>
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star<?php echo $i <= $avgRating ? '' : '-o'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="reviews"><?php echo $totalReviews; ?> Reviews</span>
                        <span class="stock <?php echo $product['stock_quantity'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                            <?php echo $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                        </span>
                    </div>
                    
                    <!-- Title -->
                    <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <!-- Manufacturer -->
                    <?php if ($product['manufacturer']): ?>
                    <p class="text-muted">
                        <i class="fas fa-industry me-2"></i>Manufacturer: 
                        <strong><?php echo htmlspecialchars($product['manufacturer']); ?></strong>
                    </p>
                    <?php endif; ?>
                    
                    <!-- Price -->
                    <div class="product-price-large mb-4">
                        ₹<?php echo number_format($product['sale_price'] ?: $product['price'], 2); ?>
                        <?php if ($product['sale_price']): ?>
                        <span class="original">₹<?php echo number_format($product['price'], 2); ?></span>
                        <span class="badge bg-danger ms-2">-<?php echo $discountPercent; ?>%</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Prescription Warning -->
                    <?php if ($product['requires_prescription']): ?>
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="fas fa-prescription-bottle-alt fa-lg me-3"></i>
                        <div>
                            <strong>Prescription Required</strong>
                            <p class="mb-0 small">This medicine requires a valid prescription. Please upload during checkout.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Description -->
                    <div class="mb-4">
                        <h5>Description</h5>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description available.')); ?></p>
                    </div>
                    
                    <!-- Dosage -->
                    <?php if ($product['dosage']): ?>
                    <div class="mb-4">
                        <h5><i class="fas fa-clock me-2"></i>Dosage</h5>
                        <p class="text-muted"><?php echo htmlspecialchars($product['dosage']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Quantity Selector -->
                    <?php if ($product['stock_quantity'] > 0): ?>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Quantity</label>
                        <div class="quantity-selector">
                            <button type="button" class="btn-minus">-</button>
                            <input type="number" id="productQuantity" value="1" min="1" max="<?php echo min($product['stock_quantity'], 10); ?>" data-max="<?php echo min($product['stock_quantity'], 10); ?>">
                            <button type="button" class="btn-plus">+</button>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="product-actions-large">
                        <button class="btn btn-primary btn-lg" id="addToCartBtn" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                        </button>
                        <a href="checkout.php?buy_now=<?php echo $product['id']; ?>" class="btn btn-buy-now btn-lg">
                            <i class="fas fa-bolt me-2"></i>Buy Now
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        This product is currently out of stock. Please check back later.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Product Tabs -->
        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="description-tab" data-mdb-toggle="tab" data-mdb-target="#description" type="button" role="tab">
                            Description
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-mdb-toggle="tab" data-mdb-target="#reviews" type="button" role="tab">
                            Reviews (<?php echo $totalReviews; ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="shipping-tab" data-mdb-toggle="tab" data-mdb-target="#shipping" type="button" role="tab">
                            Shipping Info
                        </button>
                    </li>
                </ul>
                <div class="tab-content mt-4" id="productTabContent">
                    <!-- Description Tab -->
                    <div class="tab-pane fade show active" id="description" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <h5>Product Description</h5>
                                <p><?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description available.')); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 text-center border-end">
                                        <h2 class="display-4 fw-bold text-primary mb-2"><?php echo $avgRating; ?></h2>
                                        <div class="rating mb-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= $avgRating ? '' : '-o'; ?> fa-lg"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <p class="text-muted">Based on <?php echo $totalReviews; ?> reviews</p>
                                    </div>
                                    <div class="col-md-8">
                                        <?php if ($reviews->num_rows > 0): ?>
                                            <?php while ($review = $reviews->fetch_assoc()): ?>
                                            <div class="mb-4 pb-4 border-bottom">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="d-flex align-items-center">
                                                        <img src="assets/images/avatars/<?php echo $review['user_avatar'] ?: 'default-avatar.png'; ?>" 
                                                             class="rounded-circle me-3" width="48" height="48" alt="<?php echo htmlspecialchars($review['user_name']); ?>">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                            <div class="rating">
                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?> small"></i>
                                                                <?php endfor; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                                </div>
                                                <p class="mt-2 mb-0 text-muted"><?php echo htmlspecialchars($review['comment']); ?></p>
                                            </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <p class="text-muted text-center py-4">No reviews yet. Be the first to review this product!</p>
                                        <?php endif; ?>
                                        
                                        <?php if (isLoggedIn()): ?>
                                        <button class="btn btn-outline-primary" data-mdb-toggle="modal" data-mdb-target="#reviewModal">
                                            <i class="fas fa-star me-2"></i>Write a Review
                                        </button>
                                        <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-primary">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Write a Review
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shipping Tab -->
                    <div class="tab-pane fade" id="shipping" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <h5>Shipping Information</h5>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex align-items-center">
                                        <i class="fas fa-truck text-primary me-3"></i>
                                        <div>
                                            <strong>Standard Delivery</strong>
                                            <p class="mb-0 small text-muted">3-5 business days</p>
                                        </div>
                                    </li>
                                    <li class="list-group-item d-flex align-items-center">
                                        <i class="fas fa-shipping-fast text-primary me-3"></i>
                                        <div>
                                            <strong>Express Delivery</strong>
                                            <p class="mb-0 small text-muted">1-2 business days</p>
                                        </div>
                                    </li>
                                    <li class="list-group-item d-flex align-items-center">
                                        <i class="fas fa-money-bill-wave text-primary me-3"></i>
                                        <div>
                                            <strong>Cash on Delivery</strong>
                                            <p class="mb-0 small text-muted">Available for orders below ₹5000</p>
                                        </div>
                                    </li>
                                    <li class="list-group-item d-flex align-items-center">
                                        <i class="fas fa-undo text-primary me-3"></i>
                                        <div>
                                            <strong>Return Policy</strong>
                                            <p class="mb-0 small text-muted">7-day return for damaged/defective items</p>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if ($relatedProducts->num_rows > 0): ?>
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="mb-4">Related Products</h3>
                <div class="row g-4">
                    <?php while ($related = $relatedProducts->fetch_assoc()): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="product-card">
                            <div class="product-image">
                                <img src="assets/images/products/<?php echo $related['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>"
                                     onerror="this.src='assets/images/default-product.png'">
                            </div>
                            <div class="product-info">
                                <h6 class="product-title">
                                    <a href="product.php?id=<?php echo $related['id']; ?>">
                                        <?php echo htmlspecialchars(substr($related['name'], 0, 35)); ?>...
                                    </a>
                                </h6>
                                <div class="product-footer">
                                    <span class="price-current">
                                        ₹<?php echo number_format($related['sale_price'] ?: $related['price'], 2); ?>
                                    </span>
                                    <button class="btn-add-cart" data-product-id="<?php echo $related['id']; ?>">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Write a Review</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form action="submit-review.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <div class="rating-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" class="d-none" required>
                            <label for="star<?php echo $i; ?>" class="star-label" style="cursor: pointer; font-size: 24px; color: #ddd;">
                                <i class="fas fa-star"></i>
                            </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Your Review</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience with this product..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Star rating interaction
const starLabels = document.querySelectorAll('.star-label');
starLabels.forEach((label, index) => {
    label.addEventListener('click', () => {
        starLabels.forEach((l, i) => {
            l.style.color = i <= index ? '#ffc107' : '#ddd';
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>

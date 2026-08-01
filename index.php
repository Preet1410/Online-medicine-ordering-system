<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

// Get featured products
$conn = getDBConnection();
$featuredQuery = "SELECT p.*, c.name as category_name FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.status = 'active' AND p.featured = 1 
                ORDER BY p.created_at DESC LIMIT 6";
$featuredProducts = $conn->query($featuredQuery);

// Get all categories
$categoriesQuery = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$categories = $conn->query($categoriesQuery);

// Get popular products
$popularQuery = "SELECT p.*, c.name as category_name FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.status = 'active' 
                 ORDER BY p.popularity DESC LIMIT 8";
$popularProducts = $conn->query($popularQuery);

$conn->close();
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content fade-in">
                    <h1 class="hero-title">Your Health, Delivered to Your Doorstep</h1>
                    <p class="hero-subtitle">Order medicines online with ease. Get genuine healthcare products delivered within 24-48 hours. Safe, secure, and hassle-free.</p>
                    <div class="hero-cta">
                        <a href="products.php" class="btn btn-primary">
                            <i class="fas fa-pills me-2"></i>Explore Products
                        </a>
                        <a href="categories.php" class="btn btn-outline-light">
                            <i class="fas fa-th-large me-2"></i>Browse Categories
                        </a>
                    </div>
                    <div class="mt-4 d-flex gap-4">
                        <div class="text-white">
                            <h4 class="mb-0 fw-bold">50,000+</h4>
                            <small>Products</small>
                        </div>
                        <div class="text-white">
                            <h4 class="mb-0 fw-bold">100,000+</h4>
                            <small>Happy Customers</small>
                        </div>
                        <div class="text-white">
                            <h4 class="mb-0 fw-bold">24/7</h4>
                            <small>Support</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-image text-center">
                    <img src="assets/images/hero-medicine.png" alt="Medicine Delivery" class="img-fluid" 
                         onerror="this.src='https://cdn-icons-png.flaticon.com/512/2936/2936886.png'">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="section-title">Why Choose OMOS?</h2>
                <p class="section-subtitle">We provide the best healthcare shopping experience with quality assurance and convenience</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h5 class="feature-title">100% Genuine</h5>
                    <p class="feature-desc">All products are sourced directly from authorized distributors</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h5 class="feature-title">Fast Delivery</h5>
                    <p class="feature-desc">Get your medicines delivered within 24-48 hours</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h5 class="feature-title">Secure Payment</h5>
                    <p class="feature-desc">Multiple payment options with 100% secure transactions</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h5 class="feature-title">24/7 Support</h5>
                    <p class="feature-desc">Our healthcare experts are always here to help you</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section-padding">
    <div class="container">
        <div class="row align-items-center mb-5">
            <div class="col-md-6">
                <h2 class="section-title mb-0">Shop by Category</h2>
                <p class="section-subtitle mb-0">Browse through our wide range of healthcare categories</p>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="categories.php" class="btn btn-outline-primary">
                    View All Categories <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
        <div class="row g-4">
            <?php while ($category = $categories->fetch_assoc()): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="products.php?category=<?php echo $category['slug']; ?>" class="category-card">
                    <div class="category-icon">
                        <i class="fas fa-<?php echo $category['icon'] ?: 'pills'; ?>"></i>
                    </div>
                    <h6 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h6>
                    <span class="category-count">Shop Now</span>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="row align-items-center mb-5">
            <div class="col-md-6">
                <h2 class="section-title mb-0">Featured Products</h2>
                <p class="section-subtitle mb-0">Handpicked healthcare essentials for you</p>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="products.php?featured=1" class="btn btn-outline-primary">
                    View All Featured <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
        <div class="row g-4">
            <?php while ($product = $featuredProducts->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="product-card">
                    <div class="product-image">
                        <img src="assets/images/products/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='assets/images/default-product.png'">
                        <?php if ($product['sale_price']): ?>
                        <span class="product-badge sale">Sale</span>
                        <?php endif; ?>
                        <span class="product-badge featured">Featured</span>
                        <div class="product-actions">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="action-icon" data-mdb-toggle="tooltip" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button class="action-icon btn-add-cart" data-product-id="<?php echo $product['id']; ?>" data-mdb-toggle="tooltip" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?></span>
                        <h5 class="product-title">
                            <a href="product.php?id=<?php echo $product['id']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                        </h5>
                        <p class="product-description">
                            <?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 100)) . '...'; ?>
                        </p>
                        <div class="product-footer">
                            <div class="product-price">
                                <span class="price-current">
                                    ₹<?php echo number_format($product['sale_price'] ?: $product['price'], 2); ?>
                                </span>
                                <?php if ($product['sale_price']): ?>
                                <span class="price-original">₹<?php echo number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-cart-plus me-1"></i> Add
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Popular Products Section -->
<section class="section-padding">
    <div class="container">
        <div class="row align-items-center mb-5">
            <div class="col-md-6">
                <h2 class="section-title mb-0">Popular Products</h2>
                <p class="section-subtitle mb-0">Most loved healthcare products by our customers</p>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="products.php?sort=popular" class="btn btn-outline-primary">
                    View All Popular <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
        <div class="row g-4">
            <?php while ($product = $popularProducts->fetch_assoc()): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-card">
                    <div class="product-image">
                        <img src="assets/images/products/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='assets/images/default-product.png'">
                        <?php if ($product['sale_price']): ?>
                        <span class="product-badge sale">Sale</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?></span>
                        <h5 class="product-title">
                            <a href="product.php?id=<?php echo $product['id']; ?>">
                                <?php echo htmlspecialchars(substr($product['name'], 0, 40)) . (strlen($product['name']) > 40 ? '...' : ''); ?>
                            </a>
                        </h5>
                        <div class="product-footer">
                            <div class="product-price">
                                <span class="price-current">
                                    ₹<?php echo number_format($product['sale_price'] ?: $product['price'], 2); ?>
                                </span>
                            </div>
                            <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="section-padding" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 text-white">
                <h2 class="mb-3">Need Prescription Medicines?</h2>
                <p class="mb-0 fs-5">Upload your prescription and our team will verify and process your order. Safe and confidential.</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <a href="upload-prescription.php" class="btn btn-light btn-lg">
                    <i class="fas fa-upload me-2"></i>Upload Prescription
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="section-title">What Our Customers Say</h2>
                <p class="section-subtitle">Real experiences from our valued customers</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-content">"OMOS has made getting my monthly medicines so easy! The delivery is always on time and the products are 100% genuine. Highly recommended!"</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/women/1.jpg" alt="Sarah Johnson">
                        <div class="author-info">
                            <h6>Sarah Johnson</h6>
                            <span>Regular Customer</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-content">"Amazing service! I was skeptical about ordering medicines online, but OMOS exceeded my expectations. Great discounts and fast delivery."</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/men/2.jpg" alt="Michael Chen">
                        <div class="author-info">
                            <h6>Michael Chen</h6>
                            <span>Verified Buyer</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-content">"The prescription upload feature is a game changer. No more waiting in pharmacy queues. Customer support is also very helpful!"</p>
                    <div class="testimonial-author">
                        <img src="https://randomuser.me/api/portraits/women/3.jpg" alt="Priya Sharma">
                        <div class="author-info">
                            <h6>Priya Sharma</h6>
                            <span>Monthly Subscriber</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- App Download Section (Mobile Only) -->
<section class="section-padding d-lg-none">
    <div class="container">
        <div class="card bg-primary text-white">
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-8">
                        <h5 class="mb-2">Download Our App</h5>
                        <p class="mb-0 small">Get exclusive app-only offers and faster ordering experience.</p>
                    </div>
                    <div class="col-4 text-end">
                        <button class="btn btn-light btn-sm">Get App</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

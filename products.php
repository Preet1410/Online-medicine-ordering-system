<?php
$pageTitle = 'Products';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$minPrice = floatval($_GET['min_price'] ?? 0);
$maxPrice = floatval($_GET['max_price'] ?? 10000);
$sort = sanitize($_GET['sort'] ?? 'newest');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;

// Build query
$whereConditions = ["p.status = 'active'"];
$params = [];
$types = '';

if (!empty($search)) {
    $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if (!empty($category)) {
    $whereConditions[] = "c.slug = ?";
    $params[] = $category;
    $types .= 's';
}

if ($minPrice > 0) {
    $whereConditions[] = "COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $minPrice;
    $types .= 'd';
}

if ($maxPrice < 10000) {
    $whereConditions[] = "COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $maxPrice;
    $types .= 'd';
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $whereClause";
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalProducts = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalProducts / $perPage);

// Sort order
$orderBy = match($sort) {
    'price_low' => 'COALESCE(p.sale_price, p.price) ASC',
    'price_high' => 'COALESCE(p.sale_price, p.price) DESC',
    'popular' => 'p.popularity DESC',
    'name' => 'p.name ASC',
    default => 'p.created_at DESC'
};

// Get products
$offset = ($page - 1) * $perPage;
$productsQuery = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE $whereClause 
                  ORDER BY $orderBy 
                  LIMIT ? OFFSET ?";

$productsStmt = $conn->prepare($productsQuery);
$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';
$productsStmt->bind_param($types, ...$params);
$productsStmt->execute();
$products = $productsStmt->get_result();

// Get categories for filter
$categoriesQuery = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$categories = $conn->query($categoriesQuery);

// Get current category info if filtering by category
$currentCategory = null;
if (!empty($category)) {
    $catStmt = $conn->prepare("SELECT * FROM categories WHERE slug = ?");
    $catStmt->bind_param('s', $category);
    $catStmt->execute();
    $currentCategory = $catStmt->get_result()->fetch_assoc();
}

$conn->close();
?>

<!-- Page Header -->
<section class="bg-light py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-2">
                    <?php echo $currentCategory ? htmlspecialchars($currentCategory['name']) : (empty($search) ? 'All Products' : 'Search Results'); ?>
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">
                            <?php echo $currentCategory ? htmlspecialchars($currentCategory['name']) : 'Products'; ?>
                        </li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <p class="text-muted mb-0">Showing <?php echo (($page - 1) * $perPage) + 1; ?> - 
                    <?php echo min($page * $perPage, $totalProducts); ?> of <?php echo $totalProducts; ?> products</p>
            </div>
        </div>
    </div>
</section>

<!-- Products Section -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <!-- Mobile Filter Toggle -->
            <div class="col-12 d-lg-none mb-3">
                <button class="btn btn-outline-primary w-100" data-mdb-toggle="collapse" data-mdb-target="#mobileFilters">
                    <i class="fas fa-filter me-2"></i>Filters & Sort
                </button>
            </div>
            
            <!-- Sidebar Filters -->
            <div class="col-lg-3 collapse d-lg-block" id="mobileFilters">
                <div class="card mb-4 sticky-top" style="top: 100px; z-index: 100;">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                    </div>
                    <div class="card-body">
                        <form id="productFilters" method="GET" action="">
                            <!-- Search -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search products...">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Categories -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Categories</label>
                                <div class="list-group list-group-flush">
                                    <a href="products.php" class="list-group-item list-group-item-action <?php echo empty($category) ? 'active' : ''; ?>">
                                        All Categories
                                    </a>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                    <a href="products.php?category=<?php echo $cat['slug']; ?>" 
                                       class="list-group-item list-group-item-action <?php echo $category === $cat['slug'] ? 'active' : ''; ?>">
                                        <i class="fas fa-<?php echo $cat['icon'] ?: 'pills'; ?> me-2"></i>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </a>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            
                            <!-- Price Range -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Price Range</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="min_price" class="form-control" 
                                               value="<?php echo $minPrice; ?>" placeholder="Min">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="max_price" class="form-control" 
                                               value="<?php echo $maxPrice; ?>" placeholder="Max">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Sort -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Sort By</label>
                                <select name="sort" class="form-select">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                                    <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name: A-Z</option>
                                </select>
                            </div>
                            
                            <!-- Apply Filters Button -->
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-check me-2"></i>Apply Filters
                            </button>
                            
                            <?php if (!empty($search) || !empty($category) || $minPrice > 0 || $maxPrice < 10000): ?>
                            <a href="products.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fas fa-times me-2"></i>Clear All
                            </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div class="col-lg-9">
                <!-- Sort and View Options (Desktop) -->
                <div class="d-none d-lg-flex justify-content-between align-items-center mb-4">
                    <p class="text-muted mb-0"><?php echo $totalProducts; ?> products found</p>
                    <div class="d-flex align-items-center gap-3">
                        <label class="mb-0">Sort by:</label>
                        <select class="form-select form-select-sm" style="width: auto;" onchange="window.location.href='?<?php echo http_build_query(array_merge($_GET, ['sort' => ''])); ?>&sort=' + this.value">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low-High</option>
                            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High-Low</option>
                            <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Popular</option>
                        </select>
                    </div>
                </div>
                
                <!-- Products -->
                <?php if ($products->num_rows > 0): ?>
                <div class="row g-4" id="productsGrid">
                    <?php while ($product = $products->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="product-card h-100">
                            <div class="product-image">
                                <img src="assets/images/products/<?php echo $product['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     onerror="this.src='assets/images/default-product.png'">
                                <?php if ($product['sale_price']): ?>
                                <span class="product-badge sale">
                                    -<?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>%
                                </span>
                                <?php endif; ?>
                                <?php if ($product['featured']): ?>
                                <span class="product-badge featured">Featured</span>
                                <?php endif; ?>
                                <?php if ($product['requires_prescription']): ?>
                                <span class="product-badge bg-info">Rx Required</span>
                                <?php endif; ?>
                                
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
                                        <?php echo htmlspecialchars(substr($product['name'], 0, 50)) . (strlen($product['name']) > 50 ? '...' : ''); ?>
                                    </a>
                                </h5>
                                <p class="product-description">
                                    <?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 80)) . '...'; ?>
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
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <?php else: ?>
                <!-- No Products -->
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h4>No products found</h4>
                    <p class="text-muted">Try adjusting your search or filters to find what you're looking for.</p>
                    <a href="products.php" class="btn btn-primary mt-3">
                        <i class="fas fa-times me-2"></i>Clear Filters
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

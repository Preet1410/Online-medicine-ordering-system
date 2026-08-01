<?php
$pageTitle = 'Categories';
require_once 'includes/header.php';

$conn = getDBConnection();
$categories = $conn->query("SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY c.name");
$conn->close();
?>

<section class="bg-light py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h1 class="h3 mb-0">Browse Categories</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">Categories</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row g-4">
            <?php while ($category = $categories->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <a href="products.php?category=<?php echo $category['slug']; ?>" class="text-decoration-none">
                    <div class="card h-100 border-0 shadow-sm hover-shadow">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="bg-primary bg-opacity-10 rounded p-3">
                                        <i class="fas fa-<?php echo $category['icon'] ?: 'pills'; ?> text-primary fa-2x"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($category['name']); ?></h5>
                                    <p class="text-muted mb-0"><?php echo $category['product_count']; ?> Products</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="fas fa-arrow-right text-muted"></i>
                                </div>
                            </div>
                            <?php if ($category['description']): ?>
                            <p class="text-muted mt-3 mb-0"><?php echo htmlspecialchars(substr($category['description'], 0, 100)); ?>...</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<style>
.hover-shadow { transition: box-shadow 0.3s ease; }
.hover-shadow:hover { box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
</style>

<?php require_once 'includes/footer.php'; ?>

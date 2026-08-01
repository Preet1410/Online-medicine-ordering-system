<?php
$pageTitle = 'Manage Products';
require_once 'includes/auth.php';

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE products SET status = 'inactive' WHERE id = $id");
    logAdminActivity('product_delete', "Deleted product ID: $id");
    header('Location: products.php');
    exit;
}

// Get all products
$products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Admin - OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar { background: #1a1a2e; min-height: 100vh; width: 260px; position: fixed; left: 0; top: 0; padding: 20px 0; }
        .admin-sidebar .nav-link { color: #a0aec0; padding: 12px 24px; }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active { background: rgba(102,126,234,0.1); color: #667eea; }
        .admin-main { margin-left: 260px; padding: 20px; background: #f7fafc; min-height: 100vh; }
        .table-container { background: white; border-radius: 12px; overflow: hidden; }
    </style>
</head>
<body>
    <nav class="admin-sidebar">
        <div class="text-center mb-4">
            <h4 class="text-white mb-0">OMOS</h4>
            <small class="text-muted">Admin Panel</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link active"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="categories.php" class="nav-link"><i class="fas fa-th-large me-2"></i>Categories</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Products</h4>
            <a href="product-add.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Product</a>
        </div>
        
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products->fetch_assoc()): ?>
                    <tr>
                        <td><img src="../assets/images/products/<?php echo $product['image']; ?>" width="50" height="50" class="rounded"></td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                        <td>Rs.<?php echo number_format($product['sale_price'] ?: $product['price'], 2); ?></td>
                        <td><?php echo $product['stock_quantity']; ?></td>
                        <td><span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($product['status']); ?></span></td>
                        <td>
                            <a href="product-edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                            <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

<?php
$pageTitle = 'Edit Product';
require_once 'includes/auth.php';

$conn = getDBConnection();
$id = intval($_GET['id'] ?? 0);
$errors = [];

if (!$id) {
    header('Location: products.php');
    exit;
}

// Get product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header('Location: products.php');
    exit;
}

// Get categories
$categories = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9\-]/', '', $name)));
    $description = sanitize($_POST['description']);
    $shortDesc = sanitize($_POST['short_description']);
    $price = floatval($_POST['price']);
    $salePrice = floatval($_POST['sale_price'] ?? 0) ?: null;
    $categoryId = intval($_POST['category_id']);
    $stock = intval($_POST['stock_quantity']);
    $manufacturer = sanitize($_POST['manufacturer']);
    $requiresPrescription = isset($_POST['requires_prescription']) ? 1 : 0;
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = sanitize($_POST['status']);
    
    if (empty($name)) $errors[] = 'Product name is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';
    
    // Handle image upload
    $image = $product['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['image']['type'], $allowed)) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = 'prod_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../assets/images/products/' . $image);
        }
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE products SET name = ?, slug = ?, description = ?, short_description = ?, price = ?, sale_price = ?, category_id = ?, image = ?, stock_quantity = ?, manufacturer = ?, requires_prescription = ?, featured = ?, status = ? WHERE id = ?");
        $stmt->bind_param('ssssddisissisi', $name, $slug, $description, $shortDesc, $price, $salePrice, $categoryId, $image, $stock, $manufacturer, $requiresPrescription, $featured, $status, $id);
        
        if ($stmt->execute()) {
            logAdminActivity('product_update', "Updated product: $name");
            header('Location: products.php');
            exit;
        } else {
            $errors[] = 'Failed to update product';
        }
    }
}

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
    </style>
</head>
<body>
    <nav class="admin-sidebar">
        <div class="text-center mb-4"><h4 class="text-white mb-0">OMOS</h4><small class="text-muted">Admin Panel</small></div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link active"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Edit Product</h4>
            <a href="products.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
        </div>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label">Product Name *</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $product['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                    <div class="col-md-4"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">Select</option><?php while ($c = $categories->fetch_assoc()): ?><option value="<?php echo $c['id']; ?>" <?php echo $product['category_id'] == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option><?php endwhile; ?></select></div>
                    <div class="col-12"><label class="form-label">Short Description</label><input type="text" name="short_description" class="form-control" value="<?php echo htmlspecialchars($product['short_description']); ?>" maxlength="500"></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea></div>
                    <div class="col-md-4"><label class="form-label">Price (Rs.) *</label><input type="number" name="price" class="form-control" step="0.01" value="<?php echo $product['price']; ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Sale Price</label><input type="number" name="sale_price" class="form-control" step="0.01" value="<?php echo $product['sale_price']; ?>"></div>
                    <div class="col-md-4"><label class="form-label">Stock</label><input type="number" name="stock_quantity" class="form-control" value="<?php echo $product['stock_quantity']; ?>"></div>
                    <div class="col-md-6"><label class="form-label">Manufacturer</label><input type="text" name="manufacturer" class="form-control" value="<?php echo htmlspecialchars($product['manufacturer']); ?>"></div>
                    <div class="col-md-6"><label class="form-label">Image</label><input type="file" name="image" class="form-control" accept="image/*"><small class="text-muted">Current: <?php echo $product['image']; ?></small></div>
                    <div class="col-12">
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="requires_prescription" value="1" id="rxCheck" <?php echo $product['requires_prescription'] ? 'checked' : ''; ?>><label class="form-check-label" for="rxCheck">Prescription Required</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="featured" value="1" id="featCheck" <?php echo $product['featured'] ? 'checked' : ''; ?>><label class="form-check-label" for="featCheck">Featured</label></div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4"><i class="fas fa-save me-2"></i>Update Product</button>
            </div>
        </form>
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

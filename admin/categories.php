<?php
$pageTitle = 'Manage Categories';
require_once 'includes/auth.php';

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE categories SET status = 'inactive' WHERE id = $id");
    logAdminActivity('category_delete', "Deleted category ID: $id");
    header('Location: categories.php');
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $name = sanitize($_POST['name']);
    $slug = strtolower(str_replace(' ', '-', $name));
    $description = sanitize($_POST['description'] ?? '');
    $icon = sanitize($_POST['icon'] ?? 'pills');
    
    if ($id) {
        $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, icon = ? WHERE id = ?");
        $stmt->bind_param('ssssi', $name, $slug, $description, $icon, $id);
        $action = 'Updated';
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, icon) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $name, $slug, $description, $icon);
        $action = 'Added';
    }
    
    if ($stmt->execute()) {
        logAdminActivity('category_' . ($id ? 'update' : 'add'), "$action category: $name");
    }
    header('Location: categories.php');
    exit;
}

$categories = $conn->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id ORDER BY c.name");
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
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="categories.php" class="nav-link active"><i class="fas fa-th-large me-2"></i>Categories</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Categories</h4>
            <button class="btn btn-primary" data-mdb-modal-init data-mdb-target="#categoryModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Add Category
            </button>
        </div>
        
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr><th>Icon</th><th>Name</th><th>Products</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                    <tr>
                        <td><i class="fas fa-<?php echo $cat['icon']; ?> text-primary fa-lg"></i></td>
                        <td><?php echo htmlspecialchars($cat['name']); ?></td>
                        <td><?php echo $cat['product_count']; ?></td>
                        <td><span class="badge bg-<?php echo $cat['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($cat['status']); ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)"><i class="fas fa-edit"></i></button>
                            <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <!-- Category Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Category</h5>
                    <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="catId">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" id="catName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Icon (Font Awesome class)</label>
                            <input type="text" name="icon" id="catIcon" class="form-control" value="pills">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="catDesc" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    <script>
    function resetForm() {
        document.getElementById('catId').value = '';
        document.getElementById('catName').value = '';
        document.getElementById('catIcon').value = 'pills';
        document.getElementById('catDesc').value = '';
        document.querySelector('.modal-title').textContent = 'Add Category';
    }
    
    function editCategory(cat) {
        document.getElementById('catId').value = cat.id;
        document.getElementById('catName').value = cat.name;
        document.getElementById('catIcon').value = cat.icon;
        document.getElementById('catDesc').value = cat.description || '';
        document.querySelector('.modal-title').textContent = 'Edit Category';
        
        const modal = new mdb.Modal(document.getElementById('categoryModal'));
        modal.show();
    }
    </script>
</body>
</html>

<?php
$pageTitle = 'Manage Coupons';
require_once 'includes/auth.php';

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE coupons SET status = 'inactive' WHERE id = $id");
    logAdminActivity('coupon_delete', "Deleted coupon ID: $id");
    header('Location: coupons.php');
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $code = strtoupper(sanitize($_POST['code']));
    $type = sanitize($_POST['type']);
    $value = floatval($_POST['value']);
    $minOrder = floatval($_POST['min_order'] ?? 0);
    $usageLimit = intval($_POST['usage_limit'] ?? 0) ?: null;
    $validFrom = sanitize($_POST['valid_from']);
    $validUntil = sanitize($_POST['valid_until']) ?: null;
    
    if ($id) {
        $stmt = $conn->prepare("UPDATE coupons SET code = ?, type = ?, value = ?, min_order_amount = ?, usage_limit = ?, valid_from = ?, valid_until = ? WHERE id = ?");
        $stmt->bind_param('ssdiissi', $code, $type, $value, $minOrder, $usageLimit, $validFrom, $validUntil, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO coupons (code, type, value, min_order_amount, usage_limit, valid_from, valid_until) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssdiiss', $code, $type, $value, $minOrder, $usageLimit, $validFrom, $validUntil);
    }
    
    $stmt->execute();
    header('Location: coupons.php');
    exit;
}

$coupons = $conn->query("SELECT * FROM coupons ORDER BY created_at DESC");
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
            <li class="nav-item"><a href="coupons.php" class="nav-link active"><i class="fas fa-tag me-2"></i>Coupons</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Coupons</h4>
            <button class="btn btn-primary" data-mdb-modal-init data-mdb-target="#couponModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Add Coupon
            </button>
        </div>
        
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Usage</th><th>Valid</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php while ($coupon = $coupons->fetch_assoc()): ?>
                    <tr>
                        <td><code><?php echo strtoupper($coupon['code']); ?></code></td>
                        <td><?php echo ucfirst($coupon['type']); ?></td>
                        <td><?php echo $coupon['type'] === 'percentage' ? $coupon['value'] . '%' : 'Rs.' . $coupon['value']; ?></td>
                        <td>Rs.<?php echo $coupon['min_order_amount']; ?></td>
                        <td><?php echo $coupon['usage_count']; ?>/<?php echo $coupon['usage_limit'] ?: '∞'; ?></td>
                        <td><?php echo date('M d', strtotime($coupon['valid_from'])); ?> - <?php echo $coupon['valid_until'] ? date('M d', strtotime($coupon['valid_until'])) : '∞'; ?></td>
                        <td><span class="badge bg-<?php echo $coupon['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($coupon['status']); ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" onclick='editCoupon(<?php echo json_encode($coupon); ?>)'><i class="fas fa-edit"></i></button>
                            <a href="?delete=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <!-- Coupon Modal -->
    <div class="modal fade" id="couponModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Coupon</h5><button type="button" class="btn-close" data-mdb-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="couponId">
                        <div class="mb-3"><label class="form-label">Code</label><input type="text" name="code" id="couponCode" class="form-control text-uppercase" required></div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label">Type</label><select name="type" id="couponType" class="form-select"><option value="percentage">Percentage</option><option value="flat">Flat Amount</option></select></div>
                            <div class="col-6 mb-3"><label class="form-label">Value</label><input type="number" name="value" id="couponValue" class="form-control" required step="0.01"></div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label">Min Order</label><input type="number" name="min_order" id="couponMin" class="form-control" value="0" step="0.01"></div>
                            <div class="col-6 mb-3"><label class="form-label">Usage Limit</label><input type="number" name="usage_limit" id="couponLimit" class="form-control" placeholder="Unlimited"></div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label">Valid From</label><input type="date" name="valid_from" id="couponFrom" class="form-control" required></div>
                            <div class="col-6 mb-3"><label class="form-label">Valid Until</label><input type="date" name="valid_until" id="couponUntil" class="form-control"></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    <script>
    function resetForm() {
        document.getElementById('couponId').value = '';
        document.getElementById('couponCode').value = '';
        document.getElementById('couponType').value = 'percentage';
        document.getElementById('couponValue').value = '';
        document.getElementById('couponMin').value = '0';
        document.getElementById('couponLimit').value = '';
        document.getElementById('couponFrom').value = new Date().toISOString().split('T')[0];
        document.getElementById('couponUntil').value = '';
    }
    
    function editCoupon(c) {
        document.getElementById('couponId').value = c.id;
        document.getElementById('couponCode').value = c.code;
        document.getElementById('couponType').value = c.type;
        document.getElementById('couponValue').value = c.value;
        document.getElementById('couponMin').value = c.min_order_amount;
        document.getElementById('couponLimit').value = c.usage_limit || '';
        document.getElementById('couponFrom').value = c.valid_from;
        document.getElementById('couponUntil').value = c.valid_until || '';
        new mdb.Modal(document.getElementById('couponModal')).show();
    }
    </script>
</body>
</html>

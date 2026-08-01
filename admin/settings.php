<?php
$pageTitle = 'Settings';
require_once 'includes/auth.php';

$conn = getDBConnection();
$success = '';

// Update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = substr($key, 8);
            $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->bind_param('ss', $value, $settingKey);
            $stmt->execute();
        }
    }
    $success = 'Settings updated successfully!';
    logAdminActivity('settings_update', 'Updated system settings');
}

// Get all settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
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
        <div class="text-center mb-4">
            <h4 class="text-white mb-0">OMOS</h4>
            <small class="text-muted">Admin Panel</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="index.php" class="nav-link"><i class="fas fa-home me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="orders.php" class="nav-link"><i class="fas fa-box me-2"></i>Orders</a></li>
            <li class="nav-item"><a href="products.php" class="nav-link"><i class="fas fa-pills me-2"></i>Products</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link active"><i class="fas fa-cog me-2"></i>Settings</a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
    </nav>
    
    <main class="admin-main">
        <h4 class="mb-4">System Settings</h4>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <!-- General Settings -->
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">General Settings</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Site Name</label><input type="text" name="setting_site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>"></div>
                        <div class="col-md-6"><label class="form-label">Contact Email</label><input type="email" name="setting_contact_email" class="form-control" value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>"></div>
                        <div class="col-md-6"><label class="form-label">Contact Phone</label><input type="text" name="setting_contact_phone" class="form-control" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea name="setting_address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea></div>
                    </div>
                </div>
            </div>
            
            <!-- Payment Settings -->
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Payment Settings</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Currency</label><select name="setting_currency" class="form-select"><option value="INR" <?php echo ($settings['currency'] ?? '') === 'INR' ? 'selected' : ''; ?>>INR</option><option value="USD" <?php echo ($settings['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD</option></select></div>
                        <div class="col-md-6"><label class="form-label">Tax Percentage</label><input type="number" name="setting_tax_percentage" class="form-control" value="<?php echo htmlspecialchars($settings['tax_percentage'] ?? '18'); ?>"></div>
                        <div class="col-12"><label class="form-label">Razorpay Key ID</label><input type="text" name="setting_razorpay_key_id" class="form-control" value="<?php echo htmlspecialchars($settings['razorpay_key_id'] ?? ''); ?>"></div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Settings</button>
        </form>
    </main>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
</body>
</html>

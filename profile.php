<?php
$pageTitle = 'My Profile';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'profile.php';
    redirect('login.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Get user details
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$success = '';
$errors = [];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    
    if (empty($name) || strlen($name) < 3) {
        $errors[] = 'Name must be at least 3 characters long';
    }
    
    if (empty($errors)) {
        $updateQuery = "UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param('sssi', $name, $phone, $address, $userId);
        
        if ($updateStmt->execute()) {
            $_SESSION['user_name'] = $name;
            $success = 'Profile updated successfully!';
            
            // Refresh user data
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        } else {
            $errors[] = 'Failed to update profile. Please try again.';
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPassword)) {
        $errors[] = 'Current password is required';
    } elseif (!password_verify($currentPassword, $user['password'])) {
        $errors[] = 'Current password is incorrect';
    }
    
    if (empty($newPassword) || strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters long';
    }
    
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match';
    }
    
    if (empty($errors)) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $passUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $passUpdate->bind_param('si', $hashedPassword, $userId);
        
        if ($passUpdate->execute()) {
            $success = 'Password changed successfully!';
        } else {
            $errors[] = 'Failed to change password. Please try again.';
        }
    }
}

// Get order statistics
$orderStatsQuery = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END) as pending_orders
    FROM orders WHERE user_id = ?";
$statsStmt = $conn->prepare($orderStatsQuery);
$statsStmt->bind_param('i', $userId);
$statsStmt->execute();
$orderStats = $statsStmt->get_result()->fetch_assoc();

$conn->close();
?>

<section class="profile-header">
    <div class="container text-center text-white">
        <img src="assets/images/avatars/<?php echo $user['avatar'] ?: 'default-avatar.png'; ?>" 
             alt="Profile" class="profile-avatar">
        <h2 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h2>
        <p class="mb-0 opacity-75"><?php echo htmlspecialchars($user['email']); ?></p>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon primary"><i class="fas fa-box"></i></div>
                    <div class="stat-info"><h3><?php echo $orderStats['total_orders']; ?></h3><span>Total Orders</span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info"><h3><?php echo $orderStats['completed_orders']; ?></h3><span>Completed</span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
                    <div class="stat-info"><h3><?php echo $orderStats['pending_orders']; ?></h3><span>Pending</span></div>
                </div>
            </div>
        </div>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?><p class="mb-1"><?php echo $error; ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-lg-4">
                <div class="profile-card">
                    <ul class="profile-nav">
                        <li><a href="#profile" class="active" data-bs-toggle="tab"><i class="fas fa-user"></i> Profile Info</a></li>
                        <li><a href="orders.php"><i class="fas fa-box"></i> My Orders</a></li>
                        <li><a href="#password" data-bs-toggle="tab"><i class="fas fa-lock"></i> Change Password</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="profile">
                        <div class="profile-card">
                            <h5 class="mb-4">Profile Information</h5>
                            <form method="POST">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="password">
                        <div class="profile-card">
                            <h5 class="mb-4">Change Password</h5>
                            <form method="POST">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="8">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

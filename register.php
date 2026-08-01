<?php
$pageTitle = 'Register';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $agreeTerms = isset($_POST['agree_terms']);
    
    // Validation
    if (empty($name) || strlen($name) < 3) {
        $errors[] = 'Name must be at least 3 characters long';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit phone number';
    }
    
    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }
    
    if (!$agreeTerms) {
        $errors[] = 'You must agree to the terms and conditions';
    }
    
    if (empty($errors)) {
        $conn = getDBConnection();
        
        // Check if email already exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $errors[] = 'Email address is already registered';
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $phone, $hashedPassword);
            
            if ($stmt->execute()) {
                $userId = $stmt->insert_id;
                
                // Log activity
                logActivity($userId, null, 'user_register', 'New user registered');
                
                // Set session
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_avatar'] = 'default-avatar.png';
                
                $conn->close();
                
                // Show success and redirect
                $_SESSION['success_message'] = 'Registration successful! Welcome to OMOS.';
                redirect(BASE_URL);
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="<?php echo isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true' ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo ASSETS_URL; ?>css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card" style="max-width: 500px;">
            <div class="auth-logo">
                <i class="fas fa-heartbeat"></i>
                <h3>Create Account</h3>
                <p class="text-muted">Join OMOS for a healthier tomorrow</p>
            </div>
            
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="needs-validation" novalidate>
                <!-- Name input -->
                <div class="form-floating mb-3">
                    <input type="text" id="name" name="name" class="form-control" 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                           placeholder="Full Name" required minlength="3">
                    <label for="name"><i class="fas fa-user me-2"></i>Full Name</label>
                </div>
                
                <!-- Email input -->
                <div class="form-floating mb-3">
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Email address" required>
                    <label for="email"><i class="fas fa-envelope me-2"></i>Email address</label>
                </div>
                
                <!-- Phone input -->
                <div class="form-floating mb-3">
                    <input type="tel" id="phone" name="phone" class="form-control" 
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                           placeholder="Phone Number" required pattern="[0-9]{10}">
                    <label for="phone"><i class="fas fa-phone me-2"></i>Phone Number</label>
                </div>
                
                <!-- Password input -->
                <div class="form-floating mb-3">
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Password" required minlength="8" data-strength="passwordStrength">
                    <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                </div>
                <div id="passwordStrength" class="mb-3 small"></div>
                
                <!-- Confirm Password input -->
                <div class="form-floating mb-3">
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                           placeholder="Confirm Password" required data-confirm-password="#password">
                    <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirm Password</label>
                </div>
                
                <!-- Terms checkbox -->
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="agree_terms" name="agree_terms" required>
                    <label class="form-check-label" for="agree_terms">
                        I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                        <a href="privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>
                
                <!-- Submit button -->
                <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
                
                <!-- Divider -->
                <div class="auth-divider">
                    <span>OR</span>
                </div>
                
                <!-- Social login -->
                <div class="social-login mb-4">
                    <button type="button" class="btn btn-outline-dark">
                        <i class="fab fa-google"></i> Google
                    </button>
                    <button type="button" class="btn btn-outline-primary">
                        <i class="fab fa-facebook-f"></i> Facebook
                    </button>
                </div>
                
                <!-- Login link -->
                <div class="text-center">
                    <p class="mb-0">Already have an account? 
                        <a href="login.php" class="text-decoration-none fw-bold">Sign In</a>
                    </p>
                </div>
            </form>
            
            <!-- Back to home -->
            <div class="text-center mt-4">
                <a href="<?php echo BASE_URL; ?>" class="text-muted text-decoration-none">
                    <i class="fas fa-arrow-left me-2"></i>Back to Home
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    <script src="<?php echo ASSETS_URL; ?>js/main.js"></script>
    <script>
        // Form validation
        document.querySelector('.needs-validation').addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        });
        
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            const texts = ['Weak', 'Fair', 'Good', 'Strong'];
            const colors = ['#f56565', '#ed8936', '#48bb78', '#38a169'];
            
            if (password.length > 0) {
                strengthDiv.innerHTML = `Password strength: <span style="color: ${colors[strength - 1]}">${texts[strength - 1]}</span>`;
            } else {
                strengthDiv.innerHTML = '';
            }
        });
    </script>
</body>
</html>

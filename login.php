<?php
$pageTitle = 'Login';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $conn = getDBConnection();
        
        // Check in users table
        $stmt = $conn->prepare("SELECT id, name, email, password, avatar, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if ($user['status'] === 'blocked') {
                $error = 'Your account has been blocked. Please contact support.';
            } elseif (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_avatar'] = $user['avatar'];
                
                // Remember me functionality
                if ($remember) {
                    setcookie('remember_email', $email, time() + 30 * 24 * 60 * 60, '/');
                } else {
                    setcookie('remember_email', '', time() - 3600, '/');
                }
                
                // Log activity
                logActivity($user['id'], null, 'user_login', 'User logged in successfully');
                
                $conn->close();
                
                // Redirect to intended page or home
                $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL;
                unset($_SESSION['redirect_after_login']);
                redirect($redirect);
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
        
        $conn->close();
    }
}

$rememberedEmail = $_COOKIE['remember_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="<?php echo isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true' ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | OMOS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo ASSETS_URL; ?>css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="fas fa-heartbeat"></i>
                <h3>Welcome Back</h3>
                <p class="text-muted">Sign in to your OMOS account</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="needs-validation" novalidate>
                <!-- Email input -->
                <div class="form-floating mb-4">
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($rememberedEmail); ?>" 
                           placeholder="Email address" required>
                    <label for="email"><i class="fas fa-envelope me-2"></i>Email address</label>
                </div>
                
                <!-- Password input -->
                <div class="form-floating mb-4">
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Password" required>
                    <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                </div>
                
                <!-- Remember me & Forgot password -->
                <div class="row mb-4">
                    <div class="col-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember"
                                   <?php echo $rememberedEmail ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                    </div>
                    <div class="col-6 text-end">
                        <a href="forgot-password.php" class="text-decoration-none">Forgot password?</a>
                    </div>
                </div>
                
                <!-- Submit button -->
                <button type="submit" class="btn btn-primary btn-lg w-100 mb-4">
                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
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
                
                <!-- Register link -->
                <div class="text-center">
                    <p class="mb-0">Don't have an account? 
                        <a href="register.php" class="text-decoration-none fw-bold">Sign Up</a>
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
    <script>
        // Form validation
        document.querySelector('.needs-validation').addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        });
    </script>
</body>
</html>

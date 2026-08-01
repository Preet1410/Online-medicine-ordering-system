<?php
require_once __DIR__ . '/../config/database.php';

// Get current theme preference
$darkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Get cart count if user is logged in
$cartCount = 0;
if (isLoggedIn()) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT SUM(quantity) as count FROM carts WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $cartCount = $row['count'] ?: 0;
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en" data-mdb-theme="<?php echo $darkMode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="OMOS - Your trusted online medicine ordering system">
    <meta name="theme-color" content="<?php echo $darkMode ? '#1a1a2e' : '#667eea'; ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>OMOS</title>
    
    <!-- MDB Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>css/style.css" rel="stylesheet">
</head>
<body class="<?php echo $darkMode ? 'dark-mode' : ''; ?>">

    <!-- Desktop Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm d-none d-lg-block desktop-nav">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>">
                <i class="fas fa-heartbeat text-primary me-2"></i>
                <span class="fw-bold">OMOS</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-mdb-toggle="collapse" data-mdb-target="#desktopNavbar">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="desktopNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'products' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>products.php">
                            <i class="fas fa-pills me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'categories' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>categories.php">
                            <i class="fas fa-th-large me-1"></i>Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'about' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>about.php">
                            <i class="fas fa-info-circle me-1"></i>About
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <!-- Search -->
                    <form class="input-group w-auto" action="<?php echo BASE_URL; ?>products.php" method="GET">
                        <input type="search" name="search" class="form-control rounded" placeholder="Search medicines..." aria-label="Search">
                        <button class="btn btn-primary rounded ms-1" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                    
                    <!-- Dark Mode Toggle -->
                    <button class="btn btn-link text-dark p-2" id="themeToggle" title="Toggle Dark Mode">
                        <i class="fas <?php echo $darkMode ? 'fa-sun' : 'fa-moon'; ?>"></i>
                    </button>
                    
                    <!-- Cart -->
                    <a href="<?php echo BASE_URL; ?>cart.php" class="btn btn-link text-dark position-relative p-2">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cartCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-badge">
                            <?php echo $cartCount; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-link text-dark dropdown-toggle d-flex align-items-center p-2" data-mdb-dropdown-init>
                            <img src="<?php echo ASSETS_URL; ?>images/avatars/<?php echo $_SESSION['user_avatar'] ?? 'default-avatar.svg'; ?>" 
                                 onerror="this.src='<?php echo ASSETS_URL; ?>images/avatars/default-avatar.svg'"
                                 class="rounded-circle me-2" width="32" height="32" alt="Avatar" style="object-fit:cover;">
                            <span class="d-none d-xl-inline"><?php echo $_SESSION['user_name'] ?? 'User'; ?></span>
                            <i class="fas fa-chevron-down ms-2 small"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>orders.php"><i class="fas fa-box me-2"></i>My Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                    <?php else: ?>
                    <!-- Login/Register -->
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-primary btn-sm">Login</a>
                    <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-primary btn-sm">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile AppBar -->
    <header class="mobile-appbar d-lg-none">
        <div class="appbar-content">
            <button class="menu-btn" data-mdb-toggle="offcanvas" data-mdb-target="#mobileMenu">
                <i class="fas fa-bars"></i>
            </button>
            <a href="<?php echo BASE_URL; ?>" class="appbar-logo">
                <i class="fas fa-heartbeat"></i>
                <span>OMOS</span>
            </a>
            <div class="appbar-actions">
                <button class="action-btn" id="mobileSearchBtn">
                    <i class="fas fa-search"></i>
                </button>
                <a href="<?php echo BASE_URL; ?>cart.php" class="action-btn position-relative">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cartCount > 0): ?>
                    <span class="badge rounded-pill bg-danger cart-badge-mobile"><?php echo $cartCount; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Mobile Search Overlay -->
    <div class="mobile-search-overlay" id="mobileSearchOverlay">
        <div class="search-container">
            <form action="<?php echo BASE_URL; ?>products.php" method="GET">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="search" name="search" class="form-control border-start-0" placeholder="Search medicines..." autofocus>
                    <button type="button" class="btn btn-link" id="closeMobileSearch">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mobile Side Menu -->
    <div class="offcanvas offcanvas-start" id="mobileMenu" tabindex="-1">
        <div class="offcanvas-header">
            <div class="user-info">
                <?php if (isLoggedIn()): ?>
                <img src="<?php echo ASSETS_URL; ?>images/avatars/<?php echo $_SESSION['user_avatar'] ?? 'default-avatar.png'; ?>" 
                     class="rounded-circle mb-2" width="64" height="64" alt="Avatar">
                <h6 class="mb-0"><?php echo $_SESSION['user_name'] ?? 'User'; ?></h6>
                <small class="text-muted"><?php echo $_SESSION['user_email'] ?? ''; ?></small>
                <?php else: ?>
                <div class="guest-info">
                    <i class="fas fa-user-circle fa-3x text-muted mb-2"></i>
                    <div>
                        <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-primary btn-sm me-2">Login</a>
                        <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-outline-primary btn-sm">Register</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-close" data-mdb-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <ul class="list-group list-group-flush">
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>" class="d-flex align-items-center py-2">
                        <i class="fas fa-home me-3 text-primary"></i>Home
                    </a>
                </li>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>products.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-pills me-3 text-primary"></i>Products
                    </a>
                </li>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>categories.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-th-large me-3 text-primary"></i>Categories
                    </a>
                </li>
                <?php if (isLoggedIn()): ?>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>profile.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-user me-3 text-primary"></i>My Profile
                    </a>
                </li>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>orders.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-box me-3 text-primary"></i>My Orders
                    </a>
                </li>
                <?php endif; ?>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>about.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-info-circle me-3 text-primary"></i>About Us
                    </a>
                </li>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>contact.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-envelope me-3 text-primary"></i>Contact
                    </a>
                </li>
                <li class="list-group-item">
                    <a href="<?php echo BASE_URL; ?>faq.php" class="d-flex align-items-center py-2">
                        <i class="fas fa-question-circle me-3 text-primary"></i>FAQ
                    </a>
                </li>
            </ul>
            
            <div class="mt-4 px-3">
                <button class="btn btn-outline-dark w-100" id="mobileThemeToggle">
                    <i class="fas <?php echo $darkMode ? 'fa-sun' : 'fa-moon'; ?> me-2"></i>
                    <?php echo $darkMode ? 'Light Mode' : 'Dark Mode'; ?>
                </button>
            </div>
            
            <?php if (isLoggedIn()): ?>
            <div class="mt-3 px-3">
                <a href="<?php echo BASE_URL; ?>logout.php" class="btn btn-danger w-100">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content Container -->
    <main class="main-content">

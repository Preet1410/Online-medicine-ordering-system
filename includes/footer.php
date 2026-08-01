<?php
$darkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';
?>
    </main>

    <!-- Desktop Footer -->
    <footer class="footer d-none d-lg-block <?php echo $darkMode ? 'bg-dark text-white' : 'bg-light text-dark'; ?>">
        <div class="container py-5">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-heartbeat text-primary me-2"></i>OMOS
                    </h5>
                    <p class="text-muted">Your trusted online medicine ordering system. We deliver quality healthcare products to your doorstep with care and convenience.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>products.php">Products</a></li>
                        <li><a href="<?php echo BASE_URL; ?>categories.php">Categories</a></li>
                        <li><a href="<?php echo BASE_URL; ?>about.php">About Us</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Support</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?php echo BASE_URL; ?>contact.php">Contact</a></li>
                        <li><a href="<?php echo BASE_URL; ?>faq.php">FAQ</a></li>
                        <li><a href="<?php echo BASE_URL; ?>privacy.php">Privacy Policy</a></li>
                        <li><a href="<?php echo BASE_URL; ?>terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h6 class="fw-bold mb-3">Contact Us</h6>
                    <ul class="list-unstyled contact-info">
                        <li class="mb-2">
                            <i class="fas fa-map-marker-alt text-primary me-2"></i>
                            <span>123 Health Street, Medical City, India</span>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-phone text-primary me-2"></i>
                            <span>+91 9876543210</span>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope text-primary me-2"></i>
                            <span>support@omos.com</span>
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> OMOS. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0 text-muted">
                        <i class="fas fa-shield-alt text-success me-1"></i>Secure & Trusted Platform
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav d-lg-none">
        <a href="<?php echo BASE_URL; ?>" class="nav-item <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="<?php echo BASE_URL; ?>products.php" class="nav-item <?php echo $currentPage === 'products' ? 'active' : ''; ?>">
            <i class="fas fa-pills"></i>
            <span>Products</span>
        </a>
        <a href="<?php echo BASE_URL; ?>cart.php" class="nav-item <?php echo $currentPage === 'cart' ? 'active' : ''; ?>">
            <div class="cart-icon-wrapper">
                <i class="fas fa-shopping-cart"></i>
                <?php if ($cartCount > 0): ?>
                <span class="badge bg-danger"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </div>
            <span>Cart</span>
        </a>
        <a href="<?php echo isLoggedIn() ? BASE_URL . 'profile.php' : BASE_URL . 'login.php'; ?>" 
           class="nav-item <?php echo in_array($currentPage, ['profile', 'orders', 'login']) ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            <span><?php echo isLoggedIn() ? 'Profile' : 'Login'; ?></span>
        </a>
    </nav>

    <!-- Toast Notifications -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
        <div id="notificationToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="fas fa-bell text-primary me-2"></i>
                <strong class="me-auto">OMOS</strong>
                <button type="button" class="btn-close" data-mdb-dismiss="toast"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Notification message
            </div>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" class="btn btn-primary btn-floating back-to-top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- MDB Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_URL; ?>js/main.js"></script>
    
    <script>
        // Dark Mode Toggle
        document.getElementById('themeToggle')?.addEventListener('click', function() {
            toggleDarkMode();
        });
        
        document.getElementById('mobileThemeToggle')?.addEventListener('click', function() {
            toggleDarkMode();
        });
        
        function toggleDarkMode() {
            const isDark = document.documentElement.getAttribute('data-mdb-theme') === 'dark';
            const newMode = isDark ? 'light' : 'dark';
            document.documentElement.setAttribute('data-mdb-theme', newMode);
            document.body.classList.toggle('dark-mode', !isDark);
            document.cookie = 'darkMode=' + (!isDark) + '; path=/; max-age=31536000';
            location.reload();
        }
        
        // Mobile Search
        document.getElementById('mobileSearchBtn')?.addEventListener('click', function() {
            document.getElementById('mobileSearchOverlay').classList.add('active');
        });
        
        document.getElementById('closeMobileSearch')?.addEventListener('click', function() {
            document.getElementById('mobileSearchOverlay').classList.remove('active');
        });
        
        // Back to Top
        const backToTopBtn = document.getElementById('backToTop');
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                backToTopBtn?.classList.add('show');
            } else {
                backToTopBtn?.classList.remove('show');
            }
        });
        
        backToTopBtn?.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        
        // Show Toast Notification
        function showToast(message, type = 'info') {
            const toast = document.getElementById('notificationToast');
            const toastBody = document.getElementById('toastMessage');
            if (toast && toastBody) {
                toastBody.textContent = message;
                const bsToast = new mdb.Toast(toast);
                bsToast.show();
            }
        }
    </script>
</body>
</html>

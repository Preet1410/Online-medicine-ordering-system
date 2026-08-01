<?php
$pageTitle = 'About Us';
require_once 'includes/header.php';
?>

<section class="bg-light py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h1 class="h3 mb-0">About OMOS</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">About</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h2 class="mb-4">Your Trusted Healthcare Partner</h2>
                <p class="text-muted mb-4">OMOS (Online Medicine Ordering System) is a comprehensive platform designed to make healthcare accessible and convenient. We connect you with quality medicines and healthcare products from the comfort of your home.</p>
                <p class="text-muted mb-4">Our mission is to ensure that every individual has access to genuine medicines and healthcare products with just a few clicks. With our robust network of verified suppliers and distributors, we guarantee 100% authentic products delivered to your doorstep.</p>
                
                <div class="row g-4 mt-2">
                    <div class="col-6">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 rounded p-3 me-3">
                                <i class="fas fa-shipping-fast text-primary fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">Fast Delivery</h6>
                                <small class="text-muted">24-48 Hours</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 rounded p-3 me-3">
                                <i class="fas fa-certificate text-primary fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">Certified</h6>
                                <small class="text-muted">100% Genuine</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <img src="https://img.freepik.com/free-vector/online-pharmacy-concept-illustration_114360-3005.jpg" 
                     alt="About OMOS" class="img-fluid rounded-4 shadow">
            </div>
        </div>
    </div>
</section>

<section class="section-padding bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="mb-3">Why Choose Us</h2>
            <p class="text-muted">We are committed to providing the best healthcare experience</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-shield-alt text-primary fa-2x"></i>
                    </div>
                    <h5>Safe & Secure</h5>
                    <p class="text-muted">All products are sourced from authorized distributors and verified for authenticity.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-headset text-primary fa-2x"></i>
                    </div>
                    <h5>24/7 Support</h5>
                    <p class="text-muted">Our dedicated support team is always ready to assist you with your healthcare needs.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-tags text-primary fa-2x"></i>
                    </div>
                    <h5>Best Prices</h5>
                    <p class="text-muted">Competitive pricing with regular discounts and special offers for our customers.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

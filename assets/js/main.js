/**
 * OMOS - Online Medicine Ordering System
 * Main JavaScript File
 */

// Initialize MDB components when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all MDB components
    initMDBComponents();
    
    // Initialize custom features
    initMobileMenu();
    initCartActions();
    initProductGallery();
    initFormValidation();
    initQuantitySelector();
    initLazyLoading();
    initSmoothScroll();
});

// Initialize MDB UI Kit components
function initMDBComponents() {
    // Tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-mdb-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => {
        new mdb.Tooltip(el);
    });
    
    // Popovers
    const popoverTriggerList = document.querySelectorAll('[data-mdb-toggle="popover"]');
    popoverTriggerList.forEach(el => {
        new mdb.Popover(el);
    });
    
    // Dropdowns
    const dropdownElementList = document.querySelectorAll('[data-mdb-dropdown-init]');
    dropdownElementList.forEach(el => {
        new mdb.Dropdown(el);
    });
    
    // Modals
    const modalElementList = document.querySelectorAll('[data-mdb-modal-init]');
    modalElementList.forEach(el => {
        new mdb.Modal(el);
    });
    
    // Toasts
    const toastElList = document.querySelectorAll('.toast');
    toastElList.forEach(el => {
        new mdb.Toast(el);
    });
}

// Mobile Menu Enhancement
function initMobileMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const menuBtn = document.querySelector('.menu-btn');
    
    if (mobileMenu && menuBtn) {
        menuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('show');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !menuBtn.contains(e.target)) {
                mobileMenu.classList.remove('show');
            }
        });
    }
}

// Cart Actions (Add to Cart, Update Quantity, Remove)
function initCartActions() {
    // Add to Cart buttons
    document.querySelectorAll('.btn-add-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            const quantity = this.dataset.quantity || 1;
            
            if (productId) {
                addToCart(productId, quantity);
            }
        });
    });
    
    // Remove from cart
    document.querySelectorAll('.btn-remove-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const cartId = this.dataset.cartId;
            if (cartId) {
                removeFromCart(cartId);
            }
        });
    });
    
    // Update cart quantity
    document.querySelectorAll('.cart-quantity').forEach(input => {
        input.addEventListener('change', function() {
            const cartId = this.dataset.cartId;
            const quantity = parseInt(this.value);
            
            if (cartId && quantity > 0) {
                updateCartQuantity(cartId, quantity);
            }
        });
    });
}

// Add item to cart via AJAX
function addToCart(productId, quantity = 1) {
    showLoading();
    
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            updateCartBadge(data.cartCount);
            showToast('Product added to cart!', 'success');
            
            // Animate cart icon
            const cartIcon = document.querySelector('.fa-shopping-cart');
            if (cartIcon) {
                cartIcon.classList.add('bounce');
                setTimeout(() => cartIcon.classList.remove('bounce'), 500);
            }
        } else {
            showToast(data.message || 'Failed to add to cart', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showToast('Something went wrong. Please try again.', 'error');
    });
}

// Update cart quantity
function updateCartQuantity(cartId, quantity) {
    showLoading();
    
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update&cart_id=${cartId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            updateCartBadge(data.cartCount);
            updateCartTotal(data.total);
            showToast('Cart updated!', 'success');
        } else {
            showToast(data.message || 'Failed to update cart', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Something went wrong. Please try again.', 'error');
    });
}

// Remove item from cart
function removeFromCart(cartId) {
    if (!confirm('Are you sure you want to remove this item?')) return;
    
    showLoading();
    
    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove&cart_id=${cartId}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            updateCartBadge(data.cartCount);
            // Remove the cart item element
            const cartItem = document.querySelector(`[data-cart-item="${cartId}"]`);
            if (cartItem) {
                cartItem.style.opacity = '0';
                setTimeout(() => cartItem.remove(), 300);
            }
            updateCartTotal(data.total);
            showToast('Item removed from cart', 'success');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Something went wrong. Please try again.', 'error');
    });
}

// Update cart badge count
function updateCartBadge(count) {
    const badges = document.querySelectorAll('.cart-badge, .cart-badge-mobile');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
        }
    });
}

// Update cart total
function updateCartTotal(total) {
    const totalElements = document.querySelectorAll('.cart-total-amount');
    totalElements.forEach(el => {
        el.textContent = formatPrice(total);
    });
}

// Format price with currency
function formatPrice(price) {
    const currency = document.documentElement.dataset.currency || '₹';
    return currency + parseFloat(price).toFixed(2);
}

// Product Gallery (Thumbnail switching)
function initProductGallery() {
    const mainImage = document.getElementById('mainProductImage');
    const thumbnails = document.querySelectorAll('.thumbnail');
    
    if (mainImage && thumbnails.length) {
        thumbnails.forEach(thumb => {
            thumb.addEventListener('click', function() {
                const imgSrc = this.querySelector('img').src;
                mainImage.src = imgSrc;
                
                // Update active state
                thumbnails.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            });
        });
    }
    
    // Image zoom on hover
    const zoomContainer = document.querySelector('.product-image-zoom');
    if (zoomContainer) {
        zoomContainer.addEventListener('mousemove', function(e) {
            const img = this.querySelector('img');
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width * 100;
            const y = (e.clientY - rect.top) / rect.height * 100;
            
            img.style.transformOrigin = `${x}% ${y}%`;
            img.style.transform = 'scale(2)';
        });
        
        zoomContainer.addEventListener('mouseleave', function() {
            const img = this.querySelector('img');
            img.style.transform = 'scale(1)';
        });
    }
}

// Quantity Selector
function initQuantitySelector() {
    const quantityContainers = document.querySelectorAll('.quantity-selector');
    
    quantityContainers.forEach(container => {
        const minusBtn = container.querySelector('.btn-minus');
        const plusBtn = container.querySelector('.btn-plus');
        const input = container.querySelector('input');
        
        if (minusBtn && plusBtn && input) {
            minusBtn.addEventListener('click', function() {
                let value = parseInt(input.value);
                if (value > 1) {
                    input.value = value - 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
            
            plusBtn.addEventListener('click', function() {
                let value = parseInt(input.value);
                const max = parseInt(input.dataset.max) || 99;
                if (value < max) {
                    input.value = value + 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
}

// Form Validation
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Password strength indicator
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            checkPasswordStrength(this);
        });
    });
    
    // Confirm password matching
    const confirmInputs = document.querySelectorAll('input[data-confirm-password]');
    confirmInputs.forEach(input => {
        input.addEventListener('input', function() {
            const password = document.querySelector(this.dataset.confirmPassword);
            if (password && this.value !== password.value) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    });
}

// Check password strength
function checkPasswordStrength(input) {
    const password = input.value;
    const strengthIndicator = document.getElementById(input.dataset.strength);
    
    if (!strengthIndicator) return;
    
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/\d/)) strength++;
    if (password.match(/[^a-zA-Z\d]/)) strength++;
    
    const classes = ['weak', 'fair', 'good', 'strong'];
    const texts = ['Weak', 'Fair', 'Good', 'Strong'];
    const colors = ['#f56565', '#ed8936', '#48bb78', '#38a169'];
    
    strengthIndicator.className = 'password-strength ' + classes[strength - 1];
    strengthIndicator.textContent = texts[strength - 1] || '';
    strengthIndicator.style.color = colors[strength - 1] || '';
}

// Lazy Loading for images
function initLazyLoading() {
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        lazyImages.forEach(img => {
            img.src = img.dataset.src;
        });
    }
}

// Smooth Scroll
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Show Loading Overlay
function showLoading() {
    let overlay = document.querySelector('.loading-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = `
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        `;
        document.body.appendChild(overlay);
    }
    overlay.classList.add('active');
}

// Hide Loading Overlay
function hideLoading() {
    const overlay = document.querySelector('.loading-overlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

// Toast Notification
function showToast(message, type = 'info') {
    const toastContainer = document.querySelector('.toast-container');
    
    const icons = {
        success: 'check-circle',
        error: 'times-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    
    const colors = {
        success: 'success',
        error: 'danger',
        warning: 'warning',
        info: 'primary'
    };
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${colors[type]} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="fas fa-${icons[type]} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-mdb-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new mdb.Toast(toast);
    bsToast.show();
    
    // Remove toast from DOM after hiding
    toast.addEventListener('hidden.mdb.toast', function() {
        toast.remove();
    });
}

// Apply Coupon
function applyCoupon() {
    const code = document.getElementById('couponCode').value.trim();
    if (!code) {
        showToast('Please enter a coupon code', 'warning');
        return;
    }
    
    showLoading();
    
    fetch('ajax/coupon.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `code=${encodeURIComponent(code)}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showToast(`Coupon applied! You saved ${data.discount}`, 'success');
            document.getElementById('discountAmount').textContent = data.discount;
            document.getElementById('finalTotal').textContent = data.total;
        } else {
            showToast(data.message || 'Invalid coupon code', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to apply coupon. Please try again.', 'error');
    });
}

// Payment Gateway Integration Placeholder
function initiatePayment(orderId, amount) {
    showLoading();
    
    // This is a placeholder - integrate with actual payment gateway
    fetch('ajax/payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=${orderId}&amount=${amount}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.gateway === 'razorpay') {
            // Initialize Razorpay
            initializeRazorpay(data.options);
        } else if (data.gateway === 'stripe') {
            // Initialize Stripe
            initializeStripe(data.clientSecret);
        } else if (data.gateway === 'paypal') {
            // Initialize PayPal
            initializePayPal(data.orderID);
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Payment initialization failed. Please try again.', 'error');
    });
}

// Razorpay Integration
function initializeRazorpay(options) {
    const rzp = new Razorpay({
        key: options.key,
        amount: options.amount,
        currency: options.currency,
        name: options.name,
        description: options.description,
        order_id: options.order_id,
        handler: function(response) {
            verifyPayment(response);
        },
        prefill: options.prefill,
        theme: {
            color: '#667eea'
        }
    });
    
    rzp.open();
}

// Verify Payment
function verifyPayment(response) {
    showLoading();
    
    fetch('ajax/verify-payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `razorpay_payment_id=${response.razorpay_payment_id}&razorpay_order_id=${response.razorpay_order_id}&razorpay_signature=${response.razorpay_signature}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            window.location.href = `order-success.php?order_id=${data.order_id}`;
        } else {
            showToast('Payment verification failed. Please contact support.', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Something went wrong. Please contact support.', 'error');
    });
}

// Search Suggestions
function initSearchSuggestions() {
    const searchInput = document.getElementById('searchInput');
    const suggestionsContainer = document.getElementById('searchSuggestions');
    
    if (!searchInput || !suggestionsContainer) return;
    
    let debounceTimer;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        
        if (query.length < 2) {
            suggestionsContainer.style.display = 'none';
            return;
        }
        
        debounceTimer = setTimeout(() => {
            fetchSuggestions(query);
        }, 300);
    });
    
    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
            suggestionsContainer.style.display = 'none';
        }
    });
}

// Fetch search suggestions
function fetchSuggestions(query) {
    fetch(`ajax/search-suggestions.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            displaySuggestions(data);
        })
        .catch(error => console.error('Error:', error));
}

// Display search suggestions
function displaySuggestions(suggestions) {
    const container = document.getElementById('searchSuggestions');
    
    if (!suggestions.length) {
        container.style.display = 'none';
        return;
    }
    
    container.innerHTML = suggestions.map(item => `
        <a href="product.php?id=${item.id}" class="suggestion-item">
            <img src="${item.image}" alt="${item.name}">
            <div class="suggestion-info">
                <span class="suggestion-name">${item.name}</span>
                <span class="suggestion-price">${formatPrice(item.price)}</span>
            </div>
        </a>
    `).join('');
    
    container.style.display = 'block';
}

// Infinite Scroll for products
function initInfiniteScroll() {
    const loadMoreBtn = document.getElementById('loadMoreProducts');
    if (!loadMoreBtn) return;
    
    let page = 1;
    let loading = false;
    
    loadMoreBtn.addEventListener('click', function() {
        if (loading) return;
        loading = true;
        
        page++;
        loadMoreBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
        
        fetch(`ajax/load-products.php?page=${page}`)
            .then(response => response.json())
            .then(data => {
                if (data.products.length) {
                    appendProducts(data.products);
                }
                
                if (!data.hasMore) {
                    loadMoreBtn.style.display = 'none';
                }
            })
            .catch(error => console.error('Error:', error))
            .finally(() => {
                loading = false;
                loadMoreBtn.innerHTML = 'Load More Products';
            });
    });
}

// Append products to grid
function appendProducts(products) {
    const grid = document.getElementById('productsGrid');
    
    products.forEach(product => {
        const card = createProductCard(product);
        grid.insertAdjacentHTML('beforeend', card);
    });
}

// Create product card HTML
function createProductCard(product) {
    return `
        <div class="col-lg-4 col-md-6">
            <div class="product-card h-100">
                <div class="product-image">
                    <img src="${product.image}" alt="${product.name}" loading="lazy">
                    ${product.sale_price ? '<span class="product-badge sale">Sale</span>' : ''}
                    <div class="product-actions">
                        <a href="product.php?id=${product.id}" class="action-icon" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                        <button class="action-icon btn-add-cart" data-product-id="${product.id}" title="Add to Cart">
                            <i class="fas fa-shopping-cart"></i>
                        </button>
                    </div>
                </div>
                <div class="product-info">
                    <span class="product-category">${product.category}</span>
                    <h5 class="product-title">
                        <a href="product.php?id=${product.id}">${product.name}</a>
                    </h5>
                    <p class="product-description">${product.short_description}</p>
                    <div class="product-footer">
                        <div class="product-price">
                            <span class="price-current">${formatPrice(product.sale_price || product.price)}</span>
                            ${product.sale_price ? `<span class="price-original">${formatPrice(product.price)}</span>` : ''}
                        </div>
                        <button class="btn-add-cart" data-product-id="${product.id}">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Initialize filters
function initFilters() {
    const filterForm = document.getElementById('productFilters');
    if (!filterForm) return;
    
    filterForm.addEventListener('change', function() {
        applyFilters();
    });
    
    // Price range slider
    const priceRange = document.getElementById('priceRange');
    if (priceRange) {
        priceRange.addEventListener('input', function() {
            document.getElementById('priceValue').textContent = formatPrice(this.value);
        });
    }
}

// Apply filters
function applyFilters() {
    const formData = new FormData(document.getElementById('productFilters'));
    const params = new URLSearchParams(formData);
    
    showLoading();
    
    fetch(`ajax/filter-products.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            updateProductGrid(data.products);
            updateActiveFilters(params);
        })
        .catch(error => {
            hideLoading();
            showToast('Failed to apply filters', 'error');
        });
}

// Export functions for global access
window.OMOS = {
    showToast,
    addToCart,
    updateCartQuantity,
    removeFromCart,
    applyCoupon,
    initiatePayment,
    formatPrice,
    showLoading,
    hideLoading
};

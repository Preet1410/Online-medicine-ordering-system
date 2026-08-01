# OMOS - Online Medicine Ordering System

A complete, responsive PHP-based medicine ordering system with user and admin panels.

## Features

### User Side
- User Registration/Login with password reset
- Product browsing with categories and search
- Shopping cart with quantity management
- Secure checkout with address management
- Payment integration (Razorpay ready)
- Order tracking and history
- User profile management
- Dark/Light mode toggle
- Mobile-responsive design

### Admin Side
- Secure admin login with role-based access
- Dashboard with statistics
- Product management (CRUD)
- Order management and status updates
- User management
- Category management
- Coupon management
- Settings and configuration

## Tech Stack
- **Frontend:** HTML5, CSS3, JavaScript, MDB Bootstrap
- **Backend:** PHP 8.x
- **Database:** MySQL
- **Icons:** Font Awesome

## Installation

1. **Database Setup**
   - Create a MySQL database named `omos_db`
   - Import the schema from `database/schema.sql`
   - Default admin: admin@omos.com / admin123

2. **Configuration**
   - Update `config/database.php` with your database credentials
   - For production, update BASE_URL constant

3. **File Permissions**
   - Ensure `assets/images/products/` and `assets/images/avatars/` are writable

4. **Access**
   - User site: http://localhost/OMOS_1/
   - Admin panel: http://localhost/OMOS_1/admin/

## Directory Structure
```
OMOS_1/
├── admin/              # Admin panel
├── ajax/               # AJAX handlers
├── assets/             # CSS, JS, images
├── config/             # Configuration files
├── database/           # Database schema
├── includes/           # Shared components
└── *.php              # User-facing pages
```

## Default Credentials
- **Admin:** admin@omos.com / admin123
- **Database:** Update in config/database.php

## Payment Gateway Setup
1. Update Razorpay keys in admin settings
2. Or modify `payment.php` to use Stripe/PayPal

## Security Features
- Password hashing with bcrypt
- CSRF token protection
- SQL injection prevention (prepared statements)
- XSS protection (output escaping)
- Session security

## Customization
- Edit CSS in `assets/css/style.css`
- Modify colors in CSS variables
- Update logo in `assets/images/`

## Support
For issues or questions, check the FAQ page or contact support.

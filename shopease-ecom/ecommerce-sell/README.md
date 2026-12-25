# ShopEase — PHP E-Commerce Project

## Setup Instructions

### 1. Database
1. Open **phpMyAdmin** or any MySQL client
2. Import `database.sql` — it creates the `ecommerce_db` database with all tables and sample data

### 2. Configuration
Edit `config/db.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // your MySQL username
define('DB_PASS', '');          // your MySQL password
define('SITE_URL', 'http://localhost/ecommerce'); // your project URL
```

### 3. Place in web server
Copy the `ecommerce/` folder to:
- **XAMPP:** `C:/xampp/htdocs/ecommerce`
- **WAMP:** `C:/wamp64/www/ecommerce`
- **Laragon:** `C:/laragon/www/ecommerce`

### 4. Access the site
- **Home/Login:** `http://localhost/ecommerce`
- **Admin Login:** `http://localhost/ecommerce/login.php?mode=admin`

---

## Default Credentials

### Admin
- **Email:** admin@ecommerce.com
- **Password:** password

### User
Register a new account at `http://localhost/ecommerce/register.php`

---

## Features

### User Side
- Toggle Login (User / Admin) with CAPTCHA verification
- User Registration with password strength meter
- Product browsing with search, category filter, sort
- Product detail page
- Add to cart, update quantity, remove items
- Checkout with shipping address + payment method
- Order history
- Profile management + password change

### Admin Panel
- Dashboard with stats (revenue, orders, users, products)
- Revenue chart (Chart.js, last 6 months)
- **Products:** Full CRUD — add/edit/delete with image upload, toggle status, featured flag
- **Categories:** Add/edit/delete categories
- **Orders:** List with filters, view detail, update order/payment status
- **Users:** List with filters, view profile, change status (active/inactive/banned), delete

---

## Project Structure
```
ecommerce/
├── config/
│   └── db.php              # DB connection + helpers
├── includes/
│   ├── auth_user.php       # User session guard
│   ├── auth_admin.php      # Admin session guard
│   ├── header.php          # HTML head
│   ├── navbar.php          # User navbar
│   └── footer.php          # Site footer
├── user/
│   ├── dashboard.php       # User home
│   ├── products.php        # Shop / browse
│   ├── product.php         # Product detail
│   ├── cart.php            # Shopping cart
│   ├── cart_action.php     # Cart AJAX/POST handler
│   ├── checkout.php        # Checkout page
│   ├── orders.php          # Order history
│   └── profile.php         # User profile
├── admin/
│   ├── includes/           # Admin sidebar, topbar, footer, header
│   ├── dashboard.php       # Admin home with stats + chart
│   ├── products.php        # Product list
│   ├── add_product.php     # Add product
│   ├── edit_product.php    # Edit product
│   ├── categories.php      # Category CRUD
│   ├── orders.php          # Order list
│   ├── view_order.php      # Order detail + status update
│   ├── users.php           # User list + management
│   └── view_user.php       # User detail + edit
├── assets/
│   ├── css/style.css       # Main stylesheet
│   └── images/no-image.png
├── uploads/products/       # Product image uploads
├── captcha.php             # CAPTCHA generator
├── login.php               # Toggle login (user/admin)
├── register.php            # User registration
├── logout.php              # Session destroy
├── index.php               # Root redirect
└── database.sql            # DB schema + seed data
```

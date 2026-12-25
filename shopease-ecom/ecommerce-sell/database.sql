-- E-Commerce Database
CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    status ENUM('active','inactive','banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2),
    stock INT DEFAULT 0,
    image VARCHAR(255),
    images TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Cart table
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    address TEXT NOT NULL,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    subtotal DECIMAL(10,2) NOT NULL,
    shipping DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cod','online') DEFAULT 'cod',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    order_status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(200) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Insert default admin
INSERT INTO admins (full_name, email, password, role) VALUES
('Super Admin', 'admin@ecommerce.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');
-- Default admin password: password

-- Insert sample categories
INSERT INTO categories (name, slug, description, image, status) VALUES
('Electronics', 'electronics', 'Electronic gadgets and devices', 'cat-electronics.jpg', 'active'),
('Clothing', 'clothing', 'Fashion and apparel', 'cat-clothing.jpg', 'active'),
('Books', 'books', 'Books and stationery', 'cat-books.jpg', 'active'),
('Home & Kitchen', 'home-kitchen', 'Home and kitchen products', 'cat-home.jpg', 'active'),
('Sports', 'sports', 'Sports and fitness equipment', 'cat-sports.jpg', 'active');

-- Insert sample products
INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, status, featured) VALUES
(1, 'Wireless Headphones', 'wireless-headphones', 'High quality wireless headphones with noise cancellation', 2999.00, 2499.00, 50, 'wireless-headphones.jpg', 'active', 1),
(1, 'Smart Watch', 'smart-watch', 'Feature-packed smartwatch with health monitoring', 4999.00, 3999.00, 30, 'smart-watch.jpg', 'active', 1),
(1, 'Bluetooth Speaker', 'bluetooth-speaker', 'Portable bluetooth speaker with deep bass', 1999.00, 1499.00, 75, 'bluetooth-speaker.jpg', 'active', 0),
(2, 'Cotton T-Shirt', 'cotton-tshirt', 'Comfortable 100% cotton t-shirt', 499.00, 399.00, 100, 'cotton-tshirt.jpg', 'active', 1),
(2, 'Denim Jeans', 'denim-jeans', 'Stylish denim jeans for everyday wear', 1299.00, 999.00, 60, 'denim-jeans.jpg', 'active', 0),
(3, 'PHP Programming Book', 'php-book', 'Complete guide to PHP programming', 599.00, NULL, 40, 'php-book.jpg', 'active', 0),
(4, 'Coffee Maker', 'coffee-maker', 'Automatic drip coffee maker', 2499.00, 1999.00, 25, 'coffee-maker.jpg', 'active', 1),
(5, 'Yoga Mat', 'yoga-mat', 'Non-slip premium yoga mat', 899.00, 699.00, 80, 'yoga-mat.jpg', 'active', 0),
(1, 'iPhone 18 Pro Max', 'iphone-18-pro-max', 'Next-gen flagship mobile phone featuring A20 Pro Bionic chip, Quantum OLED display, and Titanium design', 149999.00, 139999.00, 40, 'iphone-18-pro-max.jpg', 'active', 1),
(1, 'MacBook Pro M7', 'macbook-pro-m7', 'Ultimate pro laptop powered by M7 Max silicon chip, Liquid Retina XDR display, and 36GB unified memory', 249999.00, 229999.00, 20, 'macbook-pro-m7.jpg', 'active', 1);

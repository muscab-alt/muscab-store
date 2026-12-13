
-- ==========================================
-- MUSCAB FASHION STORE DATABASE
-- ==========================================

CREATE DATABASE IF NOT EXISTS muscap_store
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE muscap_store;

-- 1. USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. ADMINS
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. CATEGORIES
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. PRODUCTS
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) DEFAULT NULL,
    sizes VARCHAR(100) DEFAULT 'S,M,L,XL,XXL',
    colors VARCHAR(255) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. PRODUCT IMAGES
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    is_main TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. CART
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    size VARCHAR(20) DEFAULT '',
    color VARCHAR(40) DEFAULT '',
    qty INT NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_item (user_id, product_id, size, color),
    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. ORDERS
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    city VARCHAR(80) NOT NULL,
    address VARCHAR(255) NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    status ENUM(
        'Pending',
        'Confirmed',
        'Processing',
        'Shipped',
        'Delivered',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. ORDER ITEMS
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    size VARCHAR(20) DEFAULT '',
    color VARCHAR(40) DEFAULT '',
    qty INT NOT NULL,
    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. PAYMENTS
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    method VARCHAR(40) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Paid','Failed')
        NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. MESSAGES
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. SETTINGS
CREATE TABLE settings (
    `key` VARCHAR(60) PRIMARY KEY,
    `value` VARCHAR(255) NOT NULL
) ENGINE=InnoDB;


-- ==========================================
-- DEFAULT ADMIN
-- ==========================================

INSERT INTO admins (name, email, password)
VALUES (
    'Administrator',
    'admin@muscab.com',
    '$2y$10$sl56TLBbIIUYXz3wPH.qVeQGNS/DYUZbqaOvNDRezlx/SjcwtohCm'
);


-- ==========================================
-- 8 STORE CATEGORIES
-- ==========================================

INSERT INTO categories (name, slug) VALUES
('Men''s Clothing', 'men'),
('Women''s Clothing', 'women'),
('Shoes', 'shoes'),
('Accessories', 'accessories'),
('Bags', 'bags'),
('Watches', 'watches'),
('Hoodies', 'hoodies'),
('Perfumes', 'perfumes');


-- ==========================================
-- STORE SETTINGS
-- ==========================================

INSERT INTO settings (`key`, `value`) VALUES
('store_name', 'Muscab Fashion Store'),
('tagline', 'Dress well. Live better.'),
('email', 'info@muscabstore.com'),
('phone', '+252 61 234 5678'),
('address', 'Bakaaro Market, Mogadishu, Somalia'),
('shipping_fee', '3.00'),
('free_shipping_over', '50.00');


-- ==========================================
-- STARTER PRODUCTS
-- ==========================================

INSERT INTO products
(category_id, name, description, price, discount_price,
 sizes, colors, stock, featured)
VALUES

(1, 'Classic Cotton Shirt',
 'Breathable pure-cotton shirt with a clean modern cut.',
 29.00, 24.00, 'S,M,L,XL,XXL',
 'White,Blue,Black', 40, 1),

(1, 'Slim Fit Chinos',
 'Stretch chinos for work and weekends.',
 39.00, NULL, 'S,M,L,XL',
 'Khaki,Navy,Black', 30, 1),

(2, 'Floral Abaya Dress',
 'Elegant lightweight dress with gold-trim detail.',
 59.00, 49.00, 'S,M,L,XL',
 'Green,Black,Beige', 25, 1),

(2, 'Hijab Silk Scarf',
 'Soft silk scarf, easy to style.',
 12.00, NULL, '',
 'Gold,Green,Pink', 80, 0),

(3, 'Urban Running Sneakers',
 'Lightweight daily sneakers with cushioned sole.',
 65.00, 55.00, 'S,M,L,XL',
 'Black,White', 20, 1),

(4, 'Leather Belt',
 'Genuine leather belt with brushed gold buckle.',
 18.00, NULL, '',
 'Brown,Black', 50, 0);

-- ==========================================
-- END DATABASE
-- ==========================================

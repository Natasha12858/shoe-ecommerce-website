-- ══════════════════════════════════════════════
--  KickOn DB Schema v2 — with image_path support
--  Run once in phpMyAdmin or MySQL CLI
-- ══════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS kickon_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kickon_db;

-- ── USERS ──
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    first_name  VARCHAR(80)  NOT NULL,
    last_name   VARCHAR(80)  NOT NULL,
    email       VARCHAR(160) NOT NULL UNIQUE,
    mobile      VARCHAR(25),
    address     VARCHAR(300),
    password    VARCHAR(255) NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── PRODUCTS ──
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(160) NOT NULL,
    brand       VARCHAR(80)  NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    image_path  VARCHAR(255) DEFAULT NULL,   -- filename stored in uploads/products/
    stock       INT DEFAULT 100,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── CART ──
CREATE TABLE IF NOT EXISTS cart (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    quantity    INT DEFAULT 1,
    added_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ── ORDERS ──
CREATE TABLE IF NOT EXISTS orders (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    order_code     VARCHAR(30) NOT NULL UNIQUE,
    user_id        INT NOT NULL,
    total          DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(60),
    status         ENUM('processing','transit','delivered','cancelled') DEFAULT 'processing',
    address        TEXT,
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── ORDER ITEMS ──
CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    product_id  INT NOT NULL,
    quantity    INT DEFAULT 1,
    unit_price  DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ── CONTACT MESSAGES ──
CREATE TABLE IF NOT EXISTS contact_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    subject     VARCHAR(200),
    message     TEXT NOT NULL,
    sent_at     DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── SEED PRODUCTS (image_path = NULL until uploaded) ──
INSERT IGNORE INTO products (id, name, brand, description, price,gender,image_path) VALUES
(1,  'Air Max Pro',      'NovaSole',   'Engineered for performance with responsive cushioning.',          8499, 'men', 'BLACK shoes.webp', NULL),
(2,  'Urban Glide',      'CityStep',   'Sleek city sneakers built for daily commute and casual outings.', 4999,'women', 'download (5).jpg'  NULL),
(3,  'Summit Hike',      'TerraPeak',  'Trail-ready boots with superior grip for any terrain.',           6299, 'women','download (9).jpg'),
(4,  'Classic Canvas',   'Retrokix',   'Timeless canvas design that pairs with everything.',              2999,  'women', 'download (10).jpg'),
(5,  'RunFast Elite',    'SpeedX',     'Professional running shoes with carbon-fibre sole plate.',        11999, 'women','download (11).jpg'),
(6,  'Slip-On Luxe',     'Comfort+',   'Premium slip-ons with memory foam insole.',                      3499, 'men','download (4).jpg'),
(7,  'Court Legend',     'Baseline',   'Iconic court sneakers from the golden age of basketball.',        5799,'men','download (3).jpg' ),
(8,  'Trek Pro 2.0',     'WildStep',   'Waterproof trekking boots for serious adventurers.',              4299,'men','download (1).jpg' ),
(9,  'Loafer Lux',       'GenteelMen', 'Handcrafted leather loafers for the modern professional.',       5499, 'women','images (12).jpg' ),
(10, 'Drift Sandal',     'SunKix',     'Premium leather sandals for beach and resort wear.',              2299, 'men','download.jpg' ),
(11, 'FlexKnit Runner',  'KnitRun',    'Ultra-light knit runners that adapt to your foot shape.',         5499,  'women','download (6).jpg'),
(12, 'Heeled Mule',      'ElevateHer', 'Block-heeled mules combining comfort with sophistication.',       4299,  'men','images (10).jpg');

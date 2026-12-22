-- ============================================================
-- Name:       Dang Minh Tam
-- Student ID: 24070614
-- Assignment: Homework 12/13 - Product Management + Cookies and Sessions (auth)
-- Date:       2026-12-06
--
-- Creates product_app with users, categories, products and sample data.
-- Demo login: username `demo` (or demo@example.com), password `Demo@12345`.
-- Safe to re-run: drops and recreates the tables (existing rows are reset).
-- ============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS product_app
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE product_app;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Homework 13: accounts. password = password_hash() output; remember_token = SHA-256 of the remember-me cookie token.
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(200)   NOT NULL,
    description TEXT,
    price       DECIMAL(10, 2) NOT NULL,
    category_id INT,
    image       VARCHAR(255),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_products_name (name),
    -- deleting a category keeps its products, they just become "Uncategorized"
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    CHECK (price >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO users (username, email, password, created_at) VALUES
    ('demo', 'demo@example.com', '$2y$10$ktf..R3MN.QGaOjmOsjrbOfaRDCu6yTz33NO0pw1rZuOIRbj9lXYu', '2026-12-01 08:00:00');

INSERT INTO categories (id, name, description) VALUES
    (1, 'Laptops',     'Máy tính xách tay cho học tập và làm việc.'),
    (2, 'Phones',      'Điện thoại thông minh.'),
    (3, 'Accessories', 'Chuột, bàn phím, tai nghe và phụ kiện khác.'),
    (4, 'Books',       'Sách lập trình và cơ sở dữ liệu.'),
    (5, 'Monitors',    'Màn hình máy tính.');

-- 24 products => 3 pages of 10. created_at is spread out so "newest first" is deterministic.
INSERT INTO products (name, description, price, category_id, created_at) VALUES
    ('Dell Inspiron 14',          'Core i5, 16GB RAM, SSD 512GB.',            15990000.00, 1, '2026-11-01 09:00:00'),
    ('MacBook Air M3',            '13 inch, 8GB RAM, 256GB.',                 26490000.00, 1, '2026-11-01 10:00:00'),
    ('Lenovo ThinkPad E14',       'Bàn phím tốt, bền, phù hợp sinh viên.',    18500000.00, 1, '2026-11-02 09:00:00'),
    ('ASUS Vivobook 15',          'Màn hình 15.6 inch Full HD.',              12990000.00, 1, '2026-11-02 10:00:00'),
    ('HP Pavilion 14',            'Core i7, 16GB RAM.',                       19990000.00, 1, '2026-11-03 09:00:00'),
    ('iPhone 15',                 '128GB, màu đen.',                          19990000.00, 2, '2026-11-03 10:00:00'),
    ('Samsung Galaxy S24',        '256GB, camera 50MP.',                      18990000.00, 2, '2026-11-04 09:00:00'),
    ('Xiaomi Redmi Note 13',      'Pin 5000mAh, sạc nhanh 33W.',               4890000.00, 2, '2026-11-04 10:00:00'),
    ('OPPO Reno 11',              'Thiết kế mỏng nhẹ.',                         9990000.00, 2, '2026-11-05 09:00:00'),
    ('Google Pixel 8',            'Android thuần, camera AI.',                15490000.00, 2, '2026-11-05 10:00:00'),
    ('Logitech MX Master 3S',     'Chuột không dây, cuộn siêu nhanh.',         2490000.00, 3, '2026-11-06 09:00:00'),
    ('Keychron K2',               'Bàn phím cơ không dây 75%.',                1990000.00, 3, '2026-11-06 10:00:00'),
    ('Sony WH-1000XM5',           'Tai nghe chống ồn.',                        7490000.00, 3, '2026-11-07 09:00:00'),
    ('Anker PowerCore 20000',     'Sạc dự phòng 20000mAh.',                     990000.00, 3, '2026-11-07 10:00:00'),
    ('Ugreen USB-C Hub 6-in-1',   'HDMI 4K, USB 3.0, đọc thẻ SD.',              690000.00, 3, '2026-11-08 09:00:00'),
    ('Clean Code',                'Robert C. Martin.',                          350000.00, 4, '2026-11-08 10:00:00'),
    ('Database System Concepts',  'Silberschatz, Korth, Sudarshan.',            520000.00, 4, '2026-11-09 09:00:00'),
    ('PHP & MySQL',               'Jon Duckett, sách nhiều hình minh họa.',     480000.00, 4, '2026-11-09 10:00:00'),
    ('Head First Design Patterns','Freeman & Robson.',                          410000.00, 4, '2026-11-10 09:00:00'),
    ('The Pragmatic Programmer',  'Hunt & Thomas, 20th anniversary.',           390000.00, 4, '2026-11-10 10:00:00'),
    ('Dell UltraSharp U2424H',    '24 inch IPS, 120Hz.',                       5490000.00, 5, '2026-11-11 09:00:00'),
    ('LG 27GP850',                '27 inch QHD, 165Hz.',                       8990000.00, 5, '2026-11-11 10:00:00'),
    ('Samsung Odyssey G5',        '32 inch cong, 144Hz.',                      7290000.00, 5, '2026-11-12 09:00:00'),
    ('Sổ tay lập trình',          'Sản phẩm chưa phân loại (không có danh mục).', 45000.00, NULL, '2026-11-12 10:00:00');

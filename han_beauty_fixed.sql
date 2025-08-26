-- Create database
CREATE DATABASE IF NOT EXISTS han_beauty;
USE han_beauty;

-- Admins table
DROP TABLE IF EXISTS admin;
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Insert 3 admins with bcrypt hash of "12345"
INSERT INTO admin (username, password) VALUES
('admin1', '$2b$12$q6MyAK1XbsegFjuaLtckUuhHxN4jhv8ONnGPP.gVy/7dI3pSGE8Q6'),
('admin2', '$2b$12$q6MyAK1XbsegFjuaLtckUuhHxN4jhv8ONnGPP.gVy/7dI3pSGE8Q6'),
('admin3', '$2b$12$q6MyAK1XbsegFjuaLtckUuhHxN4jhv8ONnGPP.gVy/7dI3pSGE8Q6');

-- Categories
DROP TABLE IF EXISTS product_category;
CREATE TABLE product_category (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL
);

-- Products
DROP TABLE IF EXISTS products;
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    brand_name VARCHAR(100),
    stock INT DEFAULT 0,
    category_id INT,
    CONSTRAINT fk_category FOREIGN KEY (category_id) REFERENCES product_category(category_id)
);

-- Orders
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    quantity INT DEFAULT 1,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- Sample categories
INSERT INTO product_category (category_name) VALUES 
('Beverages'), ('Snacks'), ('Household');

-- Sample products
INSERT INTO products (product_name, brand_name, stock, category_id) VALUES
('Cola 330ml', 'FizzCo', 2, 1),
('Orange Juice', 'SunFarm', 5, 1),
('Potato Chips', 'Crunchy', 1, 2),
('Dish Soap', 'Sparkle', 0, 3);

-- Sample orders
INSERT INTO orders (product_id, quantity) VALUES
(1, 3),
(2, 1),
(3, 2);

CREATE DATABASE IF NOT EXISTS newchic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE newchic;

CREATE TABLE product_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_type_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (product_type_id) REFERENCES product_types(id) ON DELETE CASCADE
);

CREATE TABLE products (
    id INT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    price_min DECIMAL(10,2) NOT NULL,
    price_max DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    discount_percent INT NOT NULL,
    stock_quantity INT NOT NULL,
    is_available BOOLEAN NOT NULL DEFAULT TRUE,
    brand VARCHAR(100),
    product_url VARCHAR(500),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE colors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    color_name VARCHAR(50) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_list_url VARCHAR(500),
    image_view_url VARCHAR(500),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insérer les types dans l’ordre exact du script Python
INSERT INTO product_types (name) VALUES
('accessories'), ('bags'), ('beauty'), ('house'), ('jewelry'),
('kids'), ('men'), ('shoes'), ('women');

-- Vue : produits populaires (forte réduction + disponibles)
CREATE VIEW popular_products AS
SELECT 
    p.id,
    p.name AS product_name,
    c.name AS category,
    t.name AS product_type,
    p.price_min,
    p.discount_percent,
    p.stock_quantity
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
WHERE p.discount_percent >= 40 AND p.is_available = 1;
-- =====================================================
-- BASE E-COMMERCE CLUB AFRICAIN
-- Création complète
-- =====================================================

DROP DATABASE IF EXISTS `e-commerce`;
CREATE DATABASE `e-commerce`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `e-commerce`;

-- =======================
-- TABLE USERS
-- =======================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone VARCHAR(20),
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =======================
-- TABLE ADDRESSES
-- =======================
CREATE TABLE addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'Tunisie',
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =======================
-- TABLE CATEGORIES
-- =======================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =======================
-- TABLE PRODUCTS
-- =======================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =======================
-- TABLE ORDERS
-- =======================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =======================
-- TABLE ORDER ITEMS
-- =======================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =======================
-- TABLE CART
-- =======================
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id VARCHAR(255),
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- DONNÉES INITIALES
-- =====================================================

-- Admin
INSERT INTO users (username, email, password, first_name, last_name, is_admin) VALUES
('admin','admin@clubafricain.com.tn',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Admin','CA',1);

-- Catégories
INSERT INTO categories (name, slug, description, image) VALUES
('Maillots','maillots','Maillots officiels CA','maillots.jpg'),
('Équipement Sportif','equipement-sportif','Équipement sportif CA','equipement.jpg'),
('Collection Dodgers','collection-dodgers','Collection Dodgers officielle','dodgers.jpg');

-- Produits (12)
INSERT INTO products (category_id,name,slug,description,price,stock,image,featured) VALUES
(1,'Maillot Domicile CA 2024/2025','maillot-domicile-ca-2024','Maillot officiel domicile CA',89.99,150,'maillot-domicile.png',1),
(1,'Maillot Extérieur CA 2024/2025','maillot-exterieur-ca-2024','Maillot officiel extérieur CA',89.99,120,'maillot-ext.png',1),
(1,'Maillot Rétro CA 1991','maillot-retro-ca-1991','Maillot rétro 1991',99.99,80,'maillot-1991.jpg',1),
(1,'Maillot Third CA 2024','maillot-third-ca-2024','Maillot third CA',94.99,60,'maillot-third.png',1),

(2,'Short Officiel CA','short-officiel-ca','Short officiel CA',34.99,200,'short.png',0),
(2,'Survêtement CA Pro','survetement-ca-pro','Survêtement CA',119.99,100,'survetement.png',1),
(2,'Chaussettes CA Officielles','chaussettes-ca-officielles','Chaussettes CA',12.99,300,'chausette.png',0),
(2,'Polo Entraînement CA','polo-entrainement-ca','Polo entraînement CA',44.99,150,'polo.png',0),
(2,'Pantalon Échauffement CA','pantalon-echauffement-ca','Pantalon échauffement CA',54.99,120,'pantalon.png',0),
(2,'Veste Coupe-Vent CA','veste-coupe-vent-ca','Veste coupe-vent CA',64.99,90,'veste.png',1),
(2,'Boots CA Football','boots-ca-football','Boots CA',89.99,70,'boots.png',1),

(3,'Écharpe Dodgers Premium','echarpe-dodgers-premium','Écharpe Dodgers premium',29.99,250,'echarpe.jpg',1);

-- =====================================================
-- FIN DU FICHIER
-- =====================================================
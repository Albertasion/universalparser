-- Создание базы данных
CREATE DATABASE IF NOT EXISTS universal_parser CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE universal_parser;

-- Таблица товаров
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(500) NOT NULL,
    price DECIMAL(10, 2) DEFAULT NULL,
    url VARCHAR(750) NOT NULL,
    image VARCHAR(1000) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    category VARCHAR(255) DEFAULT NULL,
    sku VARCHAR(255) DEFAULT NULL,
    availability VARCHAR(100) DEFAULT NULL,
    rating DECIMAL(3, 2) DEFAULT NULL,
    additional_data JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_url (url(191)),
    INDEX idx_sku (sku),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица отзывов
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    author VARCHAR(255) DEFAULT NULL,
    text TEXT DEFAULT NULL,
    rating DECIMAL(3, 2) DEFAULT NULL,
    date VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица логов парсинга
CREATE TABLE IF NOT EXISTS parse_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_name VARCHAR(255) NOT NULL,
    status ENUM('success', 'error', 'partial') DEFAULT 'success',
    items_parsed INT DEFAULT 0,
    errors TEXT DEFAULT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_config_name (config_name),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


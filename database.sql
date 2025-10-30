-- Создание базы данных
CREATE DATABASE IF NOT EXISTS universal_parser CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE universal_parser;

-- Таблиця товарів (двомовна)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Українська мова
    name_ua VARCHAR(500) DEFAULT NULL,
    description_ua TEXT DEFAULT NULL,
    category_ua VARCHAR(255) DEFAULT NULL,
    availability_ua VARCHAR(100) DEFAULT NULL,
    
    -- Російська мова
    name_ru VARCHAR(500) DEFAULT NULL,
    description_ru TEXT DEFAULT NULL,
    category_ru VARCHAR(255) DEFAULT NULL,
    availability_ru VARCHAR(100) DEFAULT NULL,
    
    -- Загальні поля (без мови)
    price DECIMAL(12, 2) DEFAULT NULL,
    price_old DECIMAL(12, 2) DEFAULT NULL,
    price_sale DECIMAL(12, 2) DEFAULT NULL,
    url_ua VARCHAR(750) DEFAULT NULL,
    url_ru VARCHAR(750) DEFAULT NULL,
    image VARCHAR(1000) DEFAULT NULL,
    sku VARCHAR(255) DEFAULT NULL,
    rating DECIMAL(3, 2) DEFAULT NULL,
    additional_data JSON DEFAULT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_sku (sku),
    INDEX idx_url_ua (url_ua(191)),
    INDEX idx_url_ru (url_ru(191)),
    INDEX idx_category_ua (category_ua),
    INDEX idx_category_ru (category_ru)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця відгуків (двомовна)
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    author VARCHAR(255) DEFAULT NULL,
    text_ua TEXT DEFAULT NULL,
    text_ru TEXT DEFAULT NULL,
    rating DECIMAL(3, 2) DEFAULT NULL,
    date VARCHAR(100) DEFAULT NULL,
    lang ENUM('ua', 'ru') DEFAULT 'ua',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця логів парсингу
CREATE TABLE IF NOT EXISTS parse_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_name VARCHAR(255) NOT NULL,
    status ENUM('running', 'success', 'error', 'partial') DEFAULT 'running',
    items_parsed INT DEFAULT 0,
    items_parsed_ua INT DEFAULT 0,
    items_parsed_ru INT DEFAULT 0,
    errors TEXT DEFAULT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_config_name (config_name),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


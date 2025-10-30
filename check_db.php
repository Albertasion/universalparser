#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

use UniversalParser\Database\Database;

try {
    $db = Database::getInstance();
    
    echo "\n========================================\n";
    echo "Перевірка даних в базі\n";
    echo "========================================\n\n";
    
    // Отримуємо останні 3 товари
    $sql = "SELECT id, name_ua, name_ru, description_ua, description_ru, sku, url_ua, url_ru 
            FROM products 
            ORDER BY id DESC 
            LIMIT 3";
    
    $stmt = $db->query($sql);
    $products = $stmt->fetchAll();
    
    if (empty($products)) {
        echo "❌ Товарів не знайдено в базі даних\n\n";
        exit(0);
    }
    
    echo "Знайдено товарів: " . count($products) . "\n\n";
    
    foreach ($products as $product) {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "ID: {$product['id']}\n";
        echo "SKU: {$product['sku']}\n";
        echo "─────────────────────────────────────\n";
        
        echo "🇺🇦 УКРАЇНСЬКОЮ:\n";
        echo "  Назва: " . ($product['name_ua'] ?? 'NULL') . "\n";
        echo "  Опис: " . (isset($product['description_ua']) ? mb_substr($product['description_ua'], 0, 80) : 'NULL') . "...\n";
        echo "  URL: " . ($product['url_ua'] ?? 'NULL') . "\n";
        
        echo "\n🇷🇺 РОСІЙСЬКОЮ:\n";
        echo "  Назва: " . ($product['name_ru'] ?? 'NULL') . "\n";
        echo "  Опис: " . (isset($product['description_ru']) ? mb_substr($product['description_ru'], 0, 80) : 'NULL') . "...\n";
        echo "  URL: " . ($product['url_ru'] ?? 'NULL') . "\n";
        
        echo "\n";
        
        // Перевірка чи однакові дані
        if ($product['name_ua'] === $product['name_ru']) {
            echo "⚠️  УВАГА: Назви українською та російською ОДНАКОВІ!\n";
        }
        
        if (!empty($product['description_ua']) && !empty($product['description_ru']) && $product['description_ua'] === $product['description_ru']) {
            echo "⚠️  УВАГА: Описи українською та російською ОДНАКОВІ!\n";
        }
        
        echo "\n";
    }
    
    // Статистика
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "СТАТИСТИКА:\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    
    $sql = "SELECT 
                COUNT(*) as total,
                COUNT(name_ua) as has_name_ua,
                COUNT(name_ru) as has_name_ru,
                COUNT(description_ua) as has_desc_ua,
                COUNT(description_ru) as has_desc_ru
            FROM products";
    
    $stmt = $db->query($sql);
    $stats = $stmt->fetch();
    
    echo "Всього товарів: {$stats['total']}\n";
    echo "Назва UA заповнена: {$stats['has_name_ua']} (" . round($stats['has_name_ua'] / max($stats['total'], 1) * 100, 1) . "%)\n";
    echo "Назва RU заповнена: {$stats['has_name_ru']} (" . round($stats['has_name_ru'] / max($stats['total'], 1) * 100, 1) . "%)\n";
    echo "Опис UA заповнений: {$stats['has_desc_ua']} (" . round($stats['has_desc_ua'] / max($stats['total'], 1) * 100, 1) . "%)\n";
    echo "Опис RU заповнений: {$stats['has_desc_ru']} (" . round($stats['has_desc_ru'] / max($stats['total'], 1) * 100, 1) . "%)\n";
    
    echo "\n";
    
} catch (\Exception $e) {
    echo "\n❌ Помилка: " . $e->getMessage() . "\n\n";
    exit(1);
}


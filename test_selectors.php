#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

use UniversalParser\Config\ConfigLoader;
use UniversalParser\Parser\HttpClient;
use UniversalParser\Parser\Crawler;
use UniversalParser\Logger\Logger;

// Перевірка запуску з CLI
if (php_sapi_name() !== 'cli') {
    die("Цей скрипт може бути запущений тільки з командного рядка\n");
}

// Кольори
$colors = [
    'reset' => "\033[0m",
    'green' => "\033[0;32m",
    'blue' => "\033[0;34m",
    'cyan' => "\033[0;36m",
    'yellow' => "\033[0;33m",
    'red' => "\033[0;31m",
    'bold' => "\033[1m",
];

function printHeader($text, $colors) {
    echo "\n" . $colors['cyan'] . str_repeat('=', 70) . $colors['reset'] . "\n";
    echo $colors['green'] . $colors['bold'] . $text . $colors['reset'] . "\n";
    echo $colors['cyan'] . str_repeat('=', 70) . $colors['reset'] . "\n\n";
}

printHeader("🔍 ТЕСТУВАННЯ СЕЛЕКТОРІВ", $colors);

// Ініціалізація
$configLoader = new ConfigLoader();
$httpClient = new HttpClient();
$logger = new Logger();

// Вибір конфігурації
$configs = $configLoader->listConfigs();

if (empty($configs)) {
    echo $colors['red'] . "❌ Конфігураційні файли не знайдені в config/parsers/\n" . $colors['reset'];
    exit(1);
}

echo $colors['blue'] . "Доступні конфігурації:\n" . $colors['reset'];
foreach ($configs as $index => $config) {
    echo "  " . ($index + 1) . ". {$config}\n";
}

echo "\n" . $colors['yellow'] . "Оберіть конфігурацію (номер): " . $colors['reset'];
$configChoice = (int) trim(fgets(STDIN));

if ($configChoice < 1 || $configChoice > count($configs)) {
    echo $colors['red'] . "❌ Неправильний вибір\n" . $colors['reset'];
    exit(1);
}

$selectedConfig = $configs[$configChoice - 1];

try {
    // Завантаження конфігурації
    echo "\n" . $colors['blue'] . "⏳ Завантаження конфігурації...\n" . $colors['reset'];
    $config = $configLoader->load($selectedConfig);
    echo $colors['green'] . "✅ Конфігурація: " . $config['name'] . "\n" . $colors['reset'];

    // Визначення URL для тестування
    $isMultilang = isset($config['multilang']) && $config['multilang'] === true;
    
    if ($isMultilang) {
        echo "\n" . $colors['cyan'] . "📌 Режим: Двомовний\n" . $colors['reset'];
        echo "Виберіть мову для тестування:\n";
        echo "  1. Українська\n";
        echo "  2. Російська\n";
        echo "  3. Обидві\n";
        echo $colors['yellow'] . "Ваш вибір: " . $colors['reset'];
        $langChoice = (int) trim(fgets(STDIN));
        
        $testUA = in_array($langChoice, [1, 3]);
        $testRU = in_array($langChoice, [2, 3]);
        
        $urlUA = $testUA ? $config['languages']['ua']['start_url'] : null;
        $urlRU = $testRU ? $config['languages']['ru']['start_url'] : null;
    } else {
        echo "\n" . $colors['cyan'] . "📌 Режим: Одномовний\n" . $colors['reset'];
        $urlUA = $config['start_url'];
        $urlRU = null;
        $testUA = true;
        $testRU = false;
    }

    // Тестування української версії
    if ($testUA && $urlUA) {
        printHeader("🇺🇦 ТЕСТУВАННЯ УКРАЇНСЬКОЇ ВЕРСІЇ", $colors);
        echo $colors['blue'] . "URL: " . $urlUA . "\n" . $colors['reset'];
        
        echo $colors['yellow'] . "⏳ Завантаження сторінки...\n" . $colors['reset'];
        $html = $httpClient->get($urlUA);
        echo $colors['green'] . "✅ Сторінка завантажена (" . number_format(strlen($html)) . " байт)\n\n" . $colors['reset'];
        
        // Парсинг
        $crawler = new Crawler($html, $config['selectors']);
        $products = $crawler->extractProducts();
        
        echo $colors['bold'] . $colors['green'] . "📦 Знайдено товарів: " . count($products) . "\n\n" . $colors['reset'];
        
        if (count($products) === 0) {
            echo $colors['red'] . "❌ Товари не знайдені! Перевірте селектор 'product_list'\n" . $colors['reset'];
        } else {
            // Показуємо перші 3 товари
            $showCount = min(3, count($products));
            echo $colors['cyan'] . "Показуємо перші {$showCount} товари:\n\n" . $colors['reset'];
            
            for ($i = 0; $i < $showCount; $i++) {
                $product = $products[$i];
                echo $colors['bold'] . "▼ Товар #" . ($i + 1) . "\n" . $colors['reset'];
                echo str_repeat('─', 70) . "\n";
                
                foreach ($product as $key => $value) {
                    if (is_array($value)) {
                        echo $colors['yellow'] . str_pad($key . ':', 20) . $colors['reset'];
                        echo $colors['blue'] . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n" . $colors['reset'];
                    } else {
                        $displayValue = $value ?? $colors['red'] . '(порожньо)' . $colors['reset'];
                        if (strlen($displayValue) > 100) {
                            $displayValue = substr($displayValue, 0, 100) . '...';
                        }
                        echo $colors['yellow'] . str_pad($key . ':', 20) . $colors['reset'];
                        echo $displayValue . "\n";
                    }
                }
                echo "\n";
            }
        }
    }

    // Тестування російської версії
    if ($testRU && $urlRU) {
        printHeader("🇷🇺 ТЕСТУВАННЯ РОСІЙСЬКОЇ ВЕРСІЇ", $colors);
        echo $colors['blue'] . "URL: " . $urlRU . "\n" . $colors['reset'];
        
        echo $colors['yellow'] . "⏳ Завантаження сторінки...\n" . $colors['reset'];
        $html = $httpClient->get($urlRU);
        echo $colors['green'] . "✅ Сторінка завантажена (" . number_format(strlen($html)) . " байт)\n\n" . $colors['reset'];
        
        // Парсинг
        $crawler = new Crawler($html, $config['selectors']);
        $products = $crawler->extractProducts();
        
        echo $colors['bold'] . $colors['green'] . "📦 Знайдено товарів: " . count($products) . "\n\n" . $colors['reset'];
        
        if (count($products) === 0) {
            echo $colors['red'] . "❌ Товари не знайдені! Перевірте селектор 'product_list'\n" . $colors['reset'];
        } else {
            // Показуємо перші 3 товари
            $showCount = min(3, count($products));
            echo $colors['cyan'] . "Показуємо перші {$showCount} товари:\n\n" . $colors['reset'];
            
            for ($i = 0; $i < $showCount; $i++) {
                $product = $products[$i];
                echo $colors['bold'] . "▼ Товар #" . ($i + 1) . "\n" . $colors['reset'];
                echo str_repeat('─', 70) . "\n";
                
                foreach ($product as $key => $value) {
                    if (is_array($value)) {
                        echo $colors['yellow'] . str_pad($key . ':', 20) . $colors['reset'];
                        echo $colors['blue'] . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n" . $colors['reset'];
                    } else {
                        $displayValue = $value ?? $colors['red'] . '(порожньо)' . $colors['reset'];
                        if (strlen($displayValue) > 100) {
                            $displayValue = substr($displayValue, 0, 100) . '...';
                        }
                        echo $colors['yellow'] . str_pad($key . ':', 20) . $colors['reset'];
                        echo $displayValue . "\n";
                    }
                }
                echo "\n";
            }
        }
    }

    // Підсумок
    printHeader("📊 ПІДСУМОК ТЕСТУВАННЯ", $colors);
    
    echo $colors['green'] . "✅ Конфігурація: " . $colors['reset'] . $config['name'] . "\n";
    
    if ($isMultilang && $testUA && $testRU) {
        echo $colors['green'] . "✅ Протестовано обидві мови\n" . $colors['reset'];
    }
    
    echo "\n" . $colors['cyan'] . "💡 Підказки:\n" . $colors['reset'];
    echo "  • Якщо товари не знайдені - перевірте селектор 'product_list'\n";
    echo "  • Якщо поля порожні - перевірте відповідні селектори\n";
    echo "  • Відкрийте сторінку в браузері та використайте DevTools (F12)\n";
    echo "  • Для витягування атрибутів використовуйте '@', наприклад: 'img@src'\n";
    
    echo "\n" . $colors['green'] . "✅ Якщо все добре - запускайте повний парсинг:\n" . $colors['reset'];
    echo "   " . $colors['bold'] . "php parser.php\n\n" . $colors['reset'];

} catch (\Exception $e) {
    echo "\n" . $colors['red'] . "❌ Помилка: " . $e->getMessage() . "\n" . $colors['reset'];
    exit(1);
}


#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

use UniversalParser\Config\ConfigLoader;
use UniversalParser\Database\Database;
use UniversalParser\Database\ProductRepository;
use UniversalParser\Export\ExcelExporter;
use UniversalParser\Logger\Logger;
use UniversalParser\Parser\Parser;

// Проверка запуска из CLI
if (php_sapi_name() !== 'cli') {
    die("Этот скрипт может быть запущен только из командной строки\n");
}

// Инициализация компонентов
$logger = new Logger();
$configLoader = new ConfigLoader();

try {
    $db = Database::getInstance();
} catch (\Exception $e) {
    echo "\033[0;31mОшибка подключения к БД: " . $e->getMessage() . "\033[0m\n";
    echo "Проверьте настройки в config/database.php\n";
    exit(1);
}

$repository = new ProductRepository($db);
$parser = new Parser($configLoader, $db, $logger);
$exporter = new ExcelExporter($repository, $logger);

// Цвета для CLI
$colors = [
    'reset' => "\033[0m",
    'green' => "\033[0;32m",
    'blue' => "\033[0;34m",
    'cyan' => "\033[0;36m",
    'yellow' => "\033[0;33m",
    'red' => "\033[0;31m",
];

function printHeader($text, $colors) {
    echo "\n" . $colors['cyan'] . str_repeat('=', 60) . $colors['reset'] . "\n";
    echo $colors['green'] . $text . $colors['reset'] . "\n";
    echo $colors['cyan'] . str_repeat('=', 60) . $colors['reset'] . "\n\n";
}

function printMenu($colors) {
    echo $colors['blue'] . "Оберіть дію:\n" . $colors['reset'];
    echo "  1. Запустити парсинг\n";
    echo "  2. Експортувати в XLSX\n";
    echo "  3. Показати статистику\n";
    echo "  4. Переглянути останні логи\n";
    echo "  5. Вихід\n\n";
    echo $colors['yellow'] . "Ваш вибір: " . $colors['reset'];
}

function readInput() {
    return trim(fgets(STDIN));
}

// Головний цикл
printHeader("Універсальний парсер сайтів (двомовний)", $colors);

while (true) {
    printMenu($colors);
    $choice = readInput();

    switch ($choice) {
        case '1':
            // Запуск парсинга
            echo "\n" . $colors['green'] . "=== ЗАПУСК ПАРСИНГА ===" . $colors['reset'] . "\n\n";
            
            $configs = $configLoader->listConfigs();
            
            if (empty($configs)) {
                echo $colors['red'] . "Конфигурационные файлы не найдены в config/parsers/\n" . $colors['reset'];
                echo "Создайте JSON конфигурацию для парсинга\n\n";
                break;
            }

            echo "Доступные конфигурации:\n";
            foreach ($configs as $index => $config) {
                echo "  " . ($index + 1) . ". {$config}\n";
            }
            
            echo "\n" . $colors['yellow'] . "Выберите конфигурацию (номер): " . $colors['reset'];
            $configChoice = (int) readInput();
            
            if ($configChoice < 1 || $configChoice > count($configs)) {
                echo $colors['red'] . "Неверный выбор\n\n" . $colors['reset'];
                break;
            }

            $selectedConfig = $configs[$configChoice - 1];
            
            echo "\n" . $colors['green'] . "Запуск парсинга с конфигурацией: {$selectedConfig}\n\n" . $colors['reset'];
            
            $startTime = microtime(true);
            $result = $parser->parse($selectedConfig);
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            echo "\n" . $colors['green'] . "=== РЕЗУЛЬТАТИ ===" . $colors['reset'] . "\n";
            echo "Статус: " . ($result['status'] === 'success' ? $colors['green'] . 'Успішно' : $colors['red'] . 'Помилка') . $colors['reset'] . "\n";
            echo "Товарів оброблено: {$result['parsed']}\n";
            if (isset($result['parsed_ua']) && $result['parsed_ua'] > 0) {
                echo "  - Українською: {$result['parsed_ua']}\n";
                echo "  - Російською: {$result['parsed_ru']}\n";
            }
            echo "Помилок: {$result['errors']}\n";
            echo "Час виконання: {$duration} сек\n\n";
            
            break;

        case '2':
            // Экспорт в XLSX
            echo "\n" . $colors['green'] . "=== ЭКСПОРТ В XLSX ===" . $colors['reset'] . "\n\n";
            
            $count = $repository->getCount();
            
            if ($count === 0) {
                echo $colors['red'] . "В базе данных нет товаров для экспорта\n\n" . $colors['reset'];
                break;
            }

            echo "Товаров в базе: {$count}\n";
            echo $colors['yellow'] . "Экспортировать все товары? (y/n): " . $colors['reset'];
            $confirm = strtolower(readInput());

            if ($confirm !== 'y' && $confirm !== 'yes' && $confirm !== 'д' && $confirm !== 'да') {
                echo "Экспорт отменен\n\n";
                break;
            }

            try {
                $filepath = $exporter->export();
                echo "\n" . $colors['green'] . "✓ Экспорт завершен успешно!\n" . $colors['reset'];
                echo "Файл сохранен: {$filepath}\n\n";
            } catch (\Exception $e) {
                echo $colors['red'] . "✗ Ошибка экспорта: " . $e->getMessage() . "\n\n" . $colors['reset'];
            }
            
            break;

        case '3':
            // Статистика
            echo "\n" . $colors['green'] . "=== СТАТИСТИКА ===" . $colors['reset'] . "\n\n";
            
            $stats = $repository->getStatistics();
            
            echo "Всього товарів: {$stats['total_products']}\n\n";

            if (!empty($stats['price_stats']['avg_price'])) {
                echo "Статистика цін:\n";
                echo "  Середня ціна: " . number_format($stats['price_stats']['avg_price'], 2) . " грн\n";
                echo "  Мінімальна ціна: " . number_format($stats['price_stats']['min_price'], 2) . " грн\n";
                echo "  Максимальна ціна: " . number_format($stats['price_stats']['max_price'], 2) . " грн\n\n";
            }

            if (!empty($stats['by_category_ua'])) {
                echo "Товарів по категоріях (UA, топ 10):\n";
                foreach ($stats['by_category_ua'] as $category) {
                    echo "  {$category['category']}: {$category['count']}\n";
                }
                echo "\n";
            }

            if (!empty($stats['by_category_ru'])) {
                echo "Товаров по категориям (RU, топ 10):\n";
                foreach ($stats['by_category_ru'] as $category) {
                    echo "  {$category['category']}: {$category['count']}\n";
                }
                echo "\n";
            }

            if (!empty($stats['recent_products'])) {
                echo "Останні додані товари:\n";
                foreach ($stats['recent_products'] as $product) {
                    $price = $product['price'] ? number_format($product['price'], 2) : 'N/A';
                    $nameUA = $product['name_ua'] ?? 'N/A';
                    $nameRU = $product['name_ru'] ?? 'N/A';
                    echo "  #{$product['id']} - UA: {$nameUA} | RU: {$nameRU} ({$price} грн) - {$product['created_at']}\n";
                }
                echo "\n";
            }
            
            break;

        case '4':
            // Просмотр логов
            echo "\n" . $colors['green'] . "=== ПОСЛЕДНИЕ ЛОГИ ===" . $colors['reset'] . "\n\n";
            
            $logFile = $logger->getLogFile();
            
            if (file_exists($logFile)) {
                $logs = file($logFile);
                $lastLogs = array_slice($logs, -20);
                
                foreach ($lastLogs as $log) {
                    echo $log;
                }
                echo "\n";
            } else {
                echo $colors['yellow'] . "Файл логов не найден\n\n" . $colors['reset'];
            }
            
            break;

        case '5':
            // Выход
            echo "\n" . $colors['green'] . "До свидания!\n\n" . $colors['reset'];
            exit(0);

        default:
            echo $colors['red'] . "Неверный выбор. Попробуйте снова.\n\n" . $colors['reset'];
            break;
    }
}


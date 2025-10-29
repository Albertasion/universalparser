#!/usr/bin/env php
<?php
/**
 * Тестовый скрипт для проверки подключения к базе данных
 * Запуск: php test_connection.php
 */

echo "\n=== Тест подключения к базе данных ===\n\n";

// Проверка наличия composer autoload
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "❌ Ошибка: vendor/autoload.php не найден\n";
    echo "Выполните: composer install\n\n";
    exit(1);
}

require __DIR__ . '/vendor/autoload.php';

use UniversalParser\Database\Database;

// Проверка конфигурации
$configFile = __DIR__ . '/config/database.php';
if (!file_exists($configFile)) {
    echo "❌ Ошибка: файл config/database.php не найден\n\n";
    exit(1);
}

$config = require $configFile;

echo "Параметры подключения:\n";
echo "  Host: {$config['host']}\n";
echo "  Port: {$config['port']}\n";
echo "  Database: {$config['database']}\n";
echo "  Username: {$config['username']}\n";
echo "  Password: " . (empty($config['password']) ? '(пусто)' : str_repeat('*', strlen($config['password']))) . "\n\n";

try {
    echo "Попытка подключения...\n";
    $db = Database::getInstance();
    echo "✅ Подключение к базе данных успешно!\n\n";

    // Проверка таблиц
    echo "Проверка таблиц:\n";
    $tables = ['products', 'product_reviews', 'parse_logs'];
    
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
        $exists = $stmt->fetch();
        
        if ($exists) {
            // Подсчет записей
            $stmt = $db->query("SELECT COUNT(*) as count FROM {$table}");
            $result = $stmt->fetch();
            $count = $result['count'];
            
            echo "  ✅ Таблица '{$table}' существует (записей: {$count})\n";
        } else {
            echo "  ❌ Таблица '{$table}' не найдена\n";
        }
    }
    
    echo "\n✅ Все проверки пройдены успешно!\n";
    echo "Вы можете запустить парсер командой: php parser.php\n\n";

} catch (\Exception $e) {
    echo "❌ Ошибка подключения: " . $e->getMessage() . "\n\n";
    
    echo "Возможные решения:\n";
    echo "  1. Убедитесь, что MAMP запущен\n";
    echo "  2. Проверьте настройки в config/database.php\n";
    echo "  3. Проверьте, что база данных 'universal_parser' создана\n";
    echo "  4. Импортируйте database.sql в phpMyAdmin\n\n";
    
    exit(1);
}


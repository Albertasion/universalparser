# Руководство по установке

## Быстрый старт

### 1. Установка зависимостей

```bash
cd /Applications/MAMP/htdocs/universalparser
composer install
```

### 2. Настройка MySQL

#### Через MAMP:

1. Запустите MAMP
2. Откройте phpMyAdmin (обычно http://localhost:8888/phpMyAdmin/)
3. Войдите с учетными данными (по умолчанию root/root)
4. Создайте новую базу данных:
   - Нажмите "New" (Создать)
   - Имя: `universal_parser`
   - Кодировка: `utf8mb4_unicode_ci`
5. Импортируйте схему:
   - Выберите базу `universal_parser`
   - Перейдите на вкладку "Import" (Импорт)
   - Выберите файл `database.sql`
   - Нажмите "Go" (Выполнить)

#### Через командную строку:

```bash
# Путь к MySQL в MAMP
/Applications/MAMP/Library/bin/mysql -u root -p

# Затем выполните:
source /Applications/MAMP/htdocs/universalparser/database.sql
exit
```

### 3. Проверка настроек БД

Откройте `config/database.php` и убедитесь, что настройки соответствуют вашей конфигурации MAMP:

```php
return [
    'host' => 'localhost',
    'port' => '3306',      // Для MAMP может быть 8889
    'database' => 'universal_parser',
    'username' => 'root',
    'password' => 'root',
];
```

**Важно для MAMP:** Если MySQL работает на нестандартном порту (обычно 8889), измените параметр `port` на `8889`.

### 4. Проверка установки

```bash
php parser.php
```

Если все настроено правильно, вы увидите интерактивное меню.

## Устранение проблем

### Ошибка "Class not found"

Выполните:
```bash
composer dump-autoload
```

### Ошибка подключения к MySQL

1. Проверьте, что MAMP запущен
2. Проверьте порт MySQL в MAMP (Preferences → Ports)
3. Обновите `config/database.php` с правильным портом

### Тест подключения к БД

Создайте тестовый файл `test_db.php`:

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use UniversalParser\Database\Database;

try {
    $db = Database::getInstance();
    echo "✓ Подключение к БД успешно!\n";
} catch (Exception $e) {
    echo "✗ Ошибка: " . $e->getMessage() . "\n";
}
```

Запустите:
```bash
php test_db.php
```

### Права доступа

Если возникают проблемы с записью логов или экспорта:

```bash
chmod -R 777 logs/
chmod -R 777 exports/
```

## Первый запуск

1. Запустите парсер:
```bash
php parser.php
```

2. Выберите "1" для запуска парсинга

3. Выберите тестовую конфигурацию (например, `books_example.json`)

4. Дождитесь завершения парсинга

5. Выберите "3" для просмотра статистики

6. Выберите "2" для экспорта в Excel

## Создание своей конфигурации

1. Скопируйте `config/parsers/example_site.json`
2. Переименуйте в свое название (например, `myshop.json`)
3. Измените URL и селекторы под ваш сайт
4. Запустите парсинг с новой конфигурацией

## Дополнительные настройки

### Увеличение лимита памяти PHP

Если парсите большие объемы данных, отредактируйте `php.ini` в MAMP:

```
memory_limit = 512M
max_execution_time = 300
```

### Настройка таймаутов

В файле `src/Parser/HttpClient.php` можно изменить таймауты:

```php
$this->client = new Client([
    'timeout' => 60,  // увеличить таймаут
]);
```

## Рекомендации

1. **Начните с малого**: Парсите сначала 2-3 страницы для проверки конфигурации
2. **Проверяйте селекторы**: Используйте DevTools браузера для поиска правильных CSS селекторов
3. **Соблюдайте задержки**: Не устанавливайте слишком маленькие задержки, чтобы не нагружать сайт
4. **Логируйте все**: Проверяйте логи для отладки проблем
5. **Делайте бэкапы**: Регулярно сохраняйте экспорты данных

## Полезные команды

```bash
# Просмотр логов в реальном времени
tail -f logs/parser_$(date +%Y-%m-%d).log

# Очистка старых логов (старше 7 дней)
find logs/ -name "*.log" -mtime +7 -delete

# Проверка размера базы данных
du -sh /Applications/MAMP/db/mysql57/universal_parser/

# Установка определенной версии пакета
composer require guzzlehttp/guzzle:^7.5
```

Готово! Ваш парсер настроен и готов к работе.


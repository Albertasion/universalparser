# Справочник команд

Все команды для работы с универсальным парсером.

## 🚀 Основные команды

### Запуск парсера
```bash
php parser.php
```

### Тест подключения к БД
```bash
php test_connection.php
```

### Установка зависимостей
```bash
composer install
```

### Обновление зависимостей
```bash
composer update
```

### Обновление автозагрузки
```bash
composer dump-autoload
```

## 🗄️ База данных

### Создание базы данных (MySQL CLI)
```bash
/Applications/MAMP/Library/bin/mysql -u root -proot
CREATE DATABASE universal_parser CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit
```

### Импорт схемы
```bash
/Applications/MAMP/Library/bin/mysql -u root -proot universal_parser < database.sql
```

### Подключение к MySQL
```bash
/Applications/MAMP/Library/bin/mysql -u root -proot universal_parser
```

### Проверка таблиц
```sql
SHOW TABLES;
```

### Количество товаров
```sql
SELECT COUNT(*) FROM products;
```

### Последние товары
```sql
SELECT id, name, price, created_at FROM products ORDER BY created_at DESC LIMIT 10;
```

### Статистика по категориям
```sql
SELECT category, COUNT(*) as count FROM products 
WHERE category IS NOT NULL 
GROUP BY category 
ORDER BY count DESC;
```

### Очистка данных
```sql
TRUNCATE TABLE product_reviews;
TRUNCATE TABLE products;
TRUNCATE TABLE parse_logs;
```

### Бэкап базы данных
```bash
/Applications/MAMP/Library/bin/mysqldump -u root -proot universal_parser > backup_$(date +%Y%m%d).sql
```

### Восстановление из бэкапа
```bash
/Applications/MAMP/Library/bin/mysql -u root -proot universal_parser < backup_20241028.sql
```

## 📝 Логи

### Просмотр последних логов
```bash
tail logs/parser_$(date +%Y-%m-%d).log
```

### Просмотр логов в реальном времени
```bash
tail -f logs/parser_$(date +%Y-%m-%d).log
```

### Поиск ошибок в логах
```bash
grep ERROR logs/parser_$(date +%Y-%m-%d).log
```

### Подсчет ошибок
```bash
grep -c ERROR logs/parser_*.log
```

### Очистка старых логов (старше 7 дней)
```bash
find logs/ -name "*.log" -mtime +7 -delete
```

### Просмотр всех логов
```bash
cat logs/*.log
```

## 📊 Экспорт

### Список экспортов
```bash
ls -lh exports/
```

### Последний экспорт
```bash
ls -t exports/*.xlsx | head -1
```

### Открыть последний экспорт (Mac)
```bash
open $(ls -t exports/*.xlsx | head -1)
```

### Удалить старые экспорты (старше 30 дней)
```bash
find exports/ -name "*.xlsx" -mtime +30 -delete
```

### Архивирование экспортов
```bash
tar -czf exports_backup_$(date +%Y%m%d).tar.gz exports/
```

## ⚙️ Конфигурация

### Список конфигураций
```bash
ls -1 config/parsers/
```

### Проверка JSON синтаксиса
```bash
php -r "json_decode(file_get_contents('config/parsers/mysite.json')); echo json_last_error() === JSON_ERROR_NONE ? 'OK' : 'ERROR';"
```

### Создание новой конфигурации
```bash
cp config/parsers/example_site.json config/parsers/mysite.json
nano config/parsers/mysite.json
```

## 🔍 Отладка

### Проверка PHP версии
```bash
php -v
```

### Проверка расширений PHP
```bash
php -m
```

### Проверка Composer
```bash
composer --version
```

### Проверка MySQL
```bash
/Applications/MAMP/Library/bin/mysql --version
```

### Проверка портов MAMP
```bash
lsof -i :3306
lsof -i :8889
```

### Проверка свободного места
```bash
df -h .
```

### Использование памяти
```bash
free -m  # Linux
vm_stat   # Mac
```

## 🧹 Очистка

### Очистка vendor
```bash
rm -rf vendor/
composer install
```

### Очистка логов
```bash
rm logs/*.log
```

### Очистка экспортов
```bash
rm exports/*.xlsx
```

### Полная очистка (осторожно!)
```bash
rm -rf vendor/
rm logs/*.log
rm exports/*.xlsx
composer install
```

## 📦 Git команды

### Инициализация репозитория
```bash
git init
git add .
git commit -m "Initial commit"
```

### Проверка статуса
```bash
git status
```

### Добавление изменений
```bash
git add .
git commit -m "Update parser configuration"
```

### Просмотр истории
```bash
git log --oneline
```

### Создание ветки
```bash
git checkout -b feature/new-parser
```

## 🔧 Права доступа

### Сделать скрипт исполняемым
```bash
chmod +x parser.php
chmod +x test_connection.php
```

### Права на папки
```bash
chmod 755 config/
chmod 777 logs/
chmod 777 exports/
```

### Проверка прав
```bash
ls -la
```

## 📈 Мониторинг

### Процессы PHP
```bash
ps aux | grep php
```

### Использование CPU
```bash
top | grep php
```

### Размер базы данных
```bash
du -sh /Applications/MAMP/db/mysql*/universal_parser/
```

### Количество файлов в логах
```bash
ls -1 logs/*.log | wc -l
```

### Размер логов
```bash
du -sh logs/
```

### Размер экспортов
```bash
du -sh exports/
```

## 🚨 Аварийные команды

### Остановить зависший процесс PHP
```bash
pkill -9 php
```

### Перезапуск MySQL (MAMP)
Остановите и запустите MAMP заново

### Восстановление БД из последнего бэкапа
```bash
/Applications/MAMP/Library/bin/mysql -u root -proot universal_parser < $(ls -t backup_*.sql | head -1)
```

### Проверка целостности таблиц
```sql
CHECK TABLE products;
CHECK TABLE product_reviews;
CHECK TABLE parse_logs;
```

### Восстановление таблиц
```sql
REPAIR TABLE products;
```

## 🔄 Регулярное обслуживание

### Ежедневно
```bash
# Просмотр логов
tail logs/parser_$(date +%Y-%m-%d).log

# Проверка размера БД
du -sh /Applications/MAMP/db/mysql*/universal_parser/
```

### Еженедельно
```bash
# Бэкап БД
/Applications/MAMP/Library/bin/mysqldump -u root -proot universal_parser > backup_$(date +%Y%m%d).sql

# Очистка старых логов
find logs/ -name "*.log" -mtime +7 -delete
```

### Ежемесячно
```bash
# Обновление зависимостей
composer update

# Очистка старых экспортов
find exports/ -name "*.xlsx" -mtime +30 -delete

# Оптимизация таблиц
mysql -u root -proot -e "OPTIMIZE TABLE universal_parser.products, universal_parser.product_reviews, universal_parser.parse_logs;"
```

## 💻 Алиасы для .bashrc / .zshrc

Добавьте эти алиасы для быстрого доступа:

```bash
# Парсер
alias parser='cd /Applications/MAMP/htdocs/universalparser && php parser.php'
alias parser-test='cd /Applications/MAMP/htdocs/universalparser && php test_connection.php'
alias parser-log='tail -f /Applications/MAMP/htdocs/universalparser/logs/parser_$(date +%Y-%m-%d).log'
alias parser-stats='cd /Applications/MAMP/htdocs/universalparser && php parser.php'

# MySQL
alias parser-db='/Applications/MAMP/Library/bin/mysql -u root -proot universal_parser'
alias parser-backup='/Applications/MAMP/Library/bin/mysqldump -u root -proot universal_parser > /Applications/MAMP/htdocs/universalparser/backup_$(date +%Y%m%d).sql'
```

## 📚 Полезные одноразовые команды

### Экспорт товаров в CSV
```bash
mysql -u root -proot -e "SELECT * FROM products" universal_parser | sed 's/\t/,/g' > products.csv
```

### Поиск дубликатов по URL
```sql
SELECT url, COUNT(*) as count FROM products GROUP BY url HAVING count > 1;
```

### Обновление цен (пример)
```sql
UPDATE products SET price = price * 1.1 WHERE category = 'Electronics';
```

### Статистика парсинга
```sql
SELECT 
    config_name,
    COUNT(*) as runs,
    SUM(items_parsed) as total_items,
    AVG(items_parsed) as avg_items
FROM parse_logs 
GROUP BY config_name;
```

---

**Сохраните этот файл для быстрого доступа к командам!**


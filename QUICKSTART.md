# Быстрый старт за 5 минут

## 1. Установка зависимостей (1 мин)

```bash
cd /Applications/MAMP/htdocs/universalparser
composer install
```

## 2. Настройка базы данных (2 мин)

### Вариант A: Через phpMyAdmin (проще)

1. Откройте http://localhost:8888/phpMyAdmin/
2. Войдите (root/root)
3. Создайте БД `universal_parser`
4. Выберите её и нажмите "Импорт"
5. Загрузите файл `database.sql`
6. Нажмите "Вперед"

### Вариант B: Через терминал

```bash
/Applications/MAMP/Library/bin/mysql -u root -proot < database.sql
```

## 3. Проверка подключения (30 сек)

```bash
php test_connection.php
```

Должно быть:
```
✅ Подключение к базе данных успешно!
✅ Таблица 'products' существует
✅ Таблица 'product_reviews' существует
✅ Таблица 'parse_logs' существует
```

❌ **Если ошибка "Connection refused":**
- Проверьте, что MAMP запущен
- Откройте `config/database.php`
- Измените `port` на `8889` (если MAMP использует этот порт)

## 4. Тестовый запуск (1 мин)

```bash
php parser.php
```

Выберите:
1. `1` - Запустить парсинг
2. `2` - Выберите `books_example.json`
3. Дождитесь завершения

## 5. Проверка результатов (30 сек)

В меню выберите:
- `3` - Статистика (посмотреть сколько товаров)
- `2` - Экспорт в XLSX
- `4` - Просмотр логов

## Готово! 🎉

Файл Excel находится в папке `exports/`

## Что дальше?

### Создать свою конфигурацию

1. Скопируйте `config/parsers/example_site.json`
2. Переименуйте в `mysite.json`
3. Измените URL и селекторы
4. Запустите парсер

📖 **Подробная инструкция:** [CONFIG_GUIDE.md](CONFIG_GUIDE.md)

### Полезные команды

```bash
# Просмотр логов в реальном времени
tail -f logs/parser_$(date +%Y-%m-%d).log

# Проверка базы данных
php test_connection.php

# Очистка старых логов
find logs/ -name "*.log" -mtime +7 -delete
```

## Структура проекта

```
universalparser/
├── config/
│   ├── database.php          # Настройки БД
│   └── parsers/              # JSON конфигурации
│       ├── example_site.json
│       ├── books_example.json
│       └── quotes_example.json
├── src/
│   ├── Config/               # Загрузчик конфигов
│   ├── Database/             # Работа с БД
│   ├── Export/               # Экспорт в Excel
│   ├── Logger/               # Логирование
│   └── Parser/               # Парсинг
├── logs/                     # Логи работы
├── exports/                  # Экспортированные файлы
├── parser.php                # Главный скрипт (CLI)
├── test_connection.php       # Тест подключения к БД
└── database.sql              # SQL схема
```

## Проблемы?

### Ошибка памяти PHP

Увеличьте `memory_limit` в php.ini:
```
memory_limit = 512M
```

### Таймауты

В `src/Parser/HttpClient.php` увеличьте:
```php
'timeout' => 60  // было 30
```

### Сайт блокирует

Увеличьте задержки в конфиге:
```json
"delay": {
  "min": 3,
  "max": 7
}
```

## Документация

- 📘 [README.md](README.md) - Полное руководство
- 🛠 [INSTALLATION.md](INSTALLATION.md) - Подробная установка
- 📝 [CONFIG_GUIDE.md](CONFIG_GUIDE.md) - Создание конфигураций

## Поддержка

Вопросы? Проблемы? Создайте issue!


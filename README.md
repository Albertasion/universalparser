# Универсальный парсер сайтов на PHP

Мощный и гибкий парсер для извлечения данных с веб-сайтов с использованием PHP, Guzzle, Symfony DomCrawler и PhpSpreadsheet.

## Возможности

- ✅ Универсальная конфигурация через JSON файлы
- ✅ Ротация User-Agent и HTTP headers для имитации разных пользователей
- ✅ Поддержка пагинации (автоматическая и по паттерну)
- ✅ Парсинг товаров с полной информацией (название, цена, изображение, описание, характеристики, отзывы)
- ✅ Хранение данных в MySQL с проверкой дубликатов
- ✅ Экспорт данных в XLSX (Excel)
- ✅ Логирование всех операций
- ✅ Интерактивный CLI интерфейс
- ✅ Случайные задержки между запросами
- ✅ Обработка ошибок и продолжение работы

## Требования

- PHP >= 7.4
- MySQL >= 5.7
- Composer
- Расширения PHP: PDO, PDO_MySQL, mbstring, zip

## Установка

### 1. Клонирование репозитория

Проект уже находится в `/Applications/MAMP/htdocs/universalparser`

### 2. Установка зависимостей

```bash
cd /Applications/MAMP/htdocs/universalparser
composer install
```

### 3. Настройка базы данных

Отредактируйте файл `config/database.php`:

```php
return [
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'universal_parser',
    'username' => 'root',
    'password' => 'root',
    'charset' => 'utf8mb4',
];
```

### 4. Создание базы данных

Выполните SQL скрипт для создания таблиц:

```bash
mysql -u root -p < database.sql
```

Или через MAMP phpMyAdmin:
1. Откройте phpMyAdmin
2. Создайте новую базу данных `universal_parser`
3. Импортируйте файл `database.sql`

### 5. Права на запуск

Сделайте скрипт исполняемым:

```bash
chmod +x parser.php
```

## Использование

### Запуск парсера

```bash
php parser.php
```

Или напрямую:

```bash
./parser.php
```

### Интерактивное меню

После запуска вы увидите меню:

```
1. Запустить парсинг
2. Экспортировать в XLSX
3. Показать статистику
4. Просмотреть последние логи
5. Выход
```

## Создание конфигурации для парсинга

Создайте JSON файл в папке `config/parsers/` (например, `my_shop.json`):

```json
{
  "name": "Мой интернет-магазин",
  "start_url": "https://myshop.com/products",
  "pagination": {
    "mode": "pattern",
    "pattern": "https://myshop.com/products?page={page}",
    "start_page": 1,
    "end_page": 10
  },
  "selectors": {
    "product_list": ".product-card",
    "name": "h2.product-name",
    "price": ".price",
    "url": "a.product-link@href",
    "image": "img.product-img@src",
    "category": ".category",
    "sku": ".article",
    "availability": ".availability",
    "description": ".description",
    "rating": ".rating@data-rating"
  },
  "delay": {
    "min": 2,
    "max": 5
  }
}
```

### Параметры конфигурации

#### Основные параметры

- `name` - название конфигурации
- `start_url` - стартовый URL для парсинга
- `delay.min` / `delay.max` - диапазон задержки между запросами (в секундах)

#### Пагинация

**Режим "pattern"** - генерация URL по шаблону:
```json
"pagination": {
  "mode": "pattern",
  "pattern": "https://site.com/catalog?page={page}",
  "start_page": 1,
  "end_page": 50
}
```

**Режим "auto"** - автоматический переход по ссылке "Далее":
```json
"pagination": {
  "mode": "auto",
  "next_selector": ".pagination .next-page",
  "max_pages": 100
}
```

#### Селекторы

Селекторы используют CSS синтаксис. Для извлечения атрибутов используйте `@`:

- `.product-title` - извлекает текст элемента
- `img.photo@src` - извлекает атрибут `src` из `<img class="photo">`
- `a.link@href` - извлекает атрибут `href` из ссылки

**Базовые селекторы:**
- `product_list` (обязательный) - контейнер одного товара
- `name` - название товара
- `price` - цена
- `url` - ссылка на товар
- `image` - изображение
- `category` - категория
- `sku` - артикул
- `availability` - наличие
- `description` - описание
- `rating` - рейтинг

**Характеристики товара:**
```json
"characteristics": {
  "selector": ".specs-table tr",
  "key": "td.name",
  "value": "td.value"
}
```

**Отзывы:**
```json
"reviews": {
  "selector": ".review",
  "author": ".author-name",
  "text": ".review-text",
  "rating": ".stars@data-rating",
  "date": ".review-date"
}
```

## Примеры использования

### Пример 1: Парсинг интернет-магазина с пагинацией

```json
{
  "name": "Electronics Store",
  "start_url": "https://electronics.com/phones",
  "pagination": {
    "mode": "pattern",
    "pattern": "https://electronics.com/phones?page={page}",
    "start_page": 1,
    "end_page": 20
  },
  "selectors": {
    "product_list": ".product",
    "name": "h3.title",
    "price": ".price-current",
    "url": "a@href",
    "image": "img@data-src",
    "sku": ".sku span"
  },
  "delay": {
    "min": 1,
    "max": 3
  }
}
```

### Пример 2: Автоматическая пагинация

```json
{
  "name": "Fashion Store",
  "start_url": "https://fashion.com/women/dresses",
  "pagination": {
    "mode": "auto",
    "next_selector": "a.next-page",
    "max_pages": 50
  },
  "selectors": {
    "product_list": ".dress-item",
    "name": ".dress-name",
    "price": ".price",
    "url": "a.dress-link@href",
    "image": "img@src"
  },
  "delay": {
    "min": 2,
    "max": 4
  }
}
```

## Структура базы данных

### Таблица `products`
- `id` - уникальный идентификатор
- `name` - название товара
- `price` - цена
- `url` - ссылка (уникальная)
- `image` - изображение
- `description` - описание
- `category` - категория
- `sku` - артикул
- `availability` - наличие
- `rating` - рейтинг
- `additional_data` - JSON с дополнительными данными (характеристики)
- `created_at` - дата создания
- `updated_at` - дата обновления

### Таблица `product_reviews`
- `id` - уникальный идентификатор
- `product_id` - связь с товаром
- `author` - автор отзыва
- `text` - текст отзыва
- `rating` - оценка
- `date` - дата отзыва

### Таблица `parse_logs`
- `id` - уникальный идентификатор
- `config_name` - название конфига
- `status` - статус (success/error/partial)
- `items_parsed` - количество обработанных товаров
- `errors` - ошибки
- `started_at` - время начала
- `completed_at` - время завершения

## Логирование

Все логи сохраняются в папку `logs/` с именем формата `parser_YYYY-MM-DD.log`

Уровни логирования:
- **INFO** (зеленый) - информационные сообщения
- **WARNING** (желтый) - предупреждения
- **ERROR** (красный) - ошибки

## Экспорт данных

Экспорт создает файл Excel (.xlsx) в папке `exports/` с именем формата `products_YYYY-MM-DD_HH-MM-SS.xlsx`

Файл содержит все поля товаров с форматированием:
- Заголовки таблицы выделены цветом
- Автоматическая ширина колонок
- Перенос текста в длинных полях
- Границы ячеек

## Возможные проблемы и решения

### Ошибка подключения к БД
Проверьте настройки в `config/database.php` и убедитесь, что MySQL запущен через MAMP.

### Timeout при загрузке страниц
Увеличьте timeout в `HttpClient.php` (по умолчанию 30 секунд):
```php
$this->client = new Client([
    'timeout' => 60,  // увеличить до 60 секунд
]);
```

### Не находятся товары
Проверьте селекторы в конфигурации:
1. Откройте страницу сайта в браузере
2. Используйте DevTools (F12) для поиска нужных CSS селекторов
3. Обновите конфигурацию с правильными селекторами

### Блокировка сайтом
- Увеличьте задержки между запросами
- Используйте прокси (можно расширить HttpClient)
- Уменьшите количество страниц за раз

## Расширение функционала

### Добавление прокси

Отредактируйте `src/Parser/HttpClient.php`:

```php
$this->client = new Client([
    'timeout' => 30,
    'proxy' => 'http://proxy.example.com:8080',
]);
```

### Добавление cookies

```php
$this->client = new Client([
    'timeout' => 30,
    'cookies' => true,
]);
```

## Лицензия

MIT License

## Автор

Universal Parser - универсальное решение для парсинга веб-сайтов

## Поддержка

При возникновении вопросов или проблем создавайте issue в репозитории.


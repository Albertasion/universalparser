# Руководство по созданию конфигурации парсера

Это подробное руководство поможет вам создать конфигурацию для парсинга любого веб-сайта.

## Шаг 1: Анализ сайта

### 1.1 Откройте сайт в браузере

Откройте страницу каталога товаров, которую хотите парсить.

### 1.2 Откройте DevTools

Нажмите `F12` или `Cmd+Option+I` (Mac) для открытия инструментов разработчика.

### 1.3 Изучите структуру HTML

Используйте инструмент "Inspect" (Инспектор) для поиска элементов товара.

## Шаг 2: Поиск селекторов

### 2.1 Контейнер товара (product_list)

Это **самый важный** селектор. Найдите элемент, который содержит один товар.

**Пример:**
```html
<div class="product-card">
  <h2>Название товара</h2>
  <span class="price">1000 руб</span>
</div>
```

Селектор: `.product-card`

**Как найти:**
1. Кликните правой кнопкой на товаре
2. Выберите "Inspect" (Inspect Element)
3. Найдите общий родительский элемент для всех товаров
4. Запишите его class или id

### 2.2 Название товара (name)

**Пример:**
```html
<h2 class="product-title">iPhone 15 Pro</h2>
```

Селектор: `.product-title` или `h2.product-title`

### 2.3 Цена (price)

**Пример:**
```html
<span class="price">99 990 ₽</span>
```

Селектор: `.price`

**Сложный случай:**
```html
<div class="price-block">
  <span class="old-price">120 000</span>
  <span class="current-price">99 990</span>
</div>
```

Селектор: `.current-price` (выбираем актуальную цену)

### 2.4 URL товара (url)

**Пример:**
```html
<a href="/products/iphone-15-pro" class="product-link">Подробнее</a>
```

Селектор: `a.product-link@href`

⚠️ **Важно:** Добавьте `@href` чтобы извлечь атрибут href, а не текст ссылки.

### 2.5 Изображение (image)

**Пример:**
```html
<img src="/images/iphone.jpg" class="product-img" alt="iPhone">
```

Селектор: `img.product-img@src`

**Для lazy-loading:**
```html
<img data-src="/images/iphone.jpg" class="lazy">
```

Селектор: `img.lazy@data-src`

### 2.6 Категория (category)

**Пример через breadcrumbs:**
```html
<ul class="breadcrumb">
  <li>Главная</li>
  <li>Электроника</li>
  <li>Смартфоны</li>
</ul>
```

Селектор: `.breadcrumb li:last-child` (последний элемент)

**Или прямо на карточке:**
```html
<span class="category">Смартфоны</span>
```

Селектор: `.category`

### 2.7 Артикул/SKU (sku)

**Пример:**
```html
<span class="article">Артикул: <b>SKU123456</b></span>
```

Селектор: `.article b`

### 2.8 Наличие (availability)

**Пример:**
```html
<span class="stock in-stock">В наличии</span>
```

Селектор: `.stock`

### 2.9 Рейтинг (rating)

**Вариант 1: Текст**
```html
<div class="rating">4.5</div>
```

Селектор: `.rating`

**Вариант 2: Атрибут**
```html
<div class="stars" data-rating="4.5">★★★★☆</div>
```

Селектор: `.stars@data-rating`

### 2.10 Описание (description)

**Пример:**
```html
<p class="product-description">
  Отличный смартфон с большим экраном...
</p>
```

Селектор: `.product-description`

## Шаг 3: Дополнительные данные

### 3.1 Характеристики (characteristics)

**Пример таблицы характеристик:**
```html
<table class="specs">
  <tr>
    <td>Память</td>
    <td>256 ГБ</td>
  </tr>
  <tr>
    <td>Экран</td>
    <td>6.1"</td>
  </tr>
</table>
```

**Конфигурация:**
```json
"characteristics": {
  "selector": ".specs tr",
  "key": "td:first-child",
  "value": "td:last-child"
}
```

**Вариант с списком:**
```html
<ul class="specs">
  <li><span class="name">Память:</span> <span class="value">256 ГБ</span></li>
</ul>
```

**Конфигурация:**
```json
"characteristics": {
  "selector": ".specs li",
  "key": ".name",
  "value": ".value"
}
```

### 3.2 Отзывы (reviews)

**Пример:**
```html
<div class="review">
  <div class="author">Иван Иванов</div>
  <div class="text">Отличный товар!</div>
  <div class="stars" data-rating="5">★★★★★</div>
  <div class="date">01.01.2024</div>
</div>
```

**Конфигурация:**
```json
"reviews": {
  "selector": ".review",
  "author": ".author",
  "text": ".text",
  "rating": ".stars@data-rating",
  "date": ".date"
}
```

## Шаг 4: Настройка пагинации

### Режим 1: Pattern (по шаблону)

Если URL страниц имеет предсказуемый паттерн:

```
https://site.com/catalog?page=1
https://site.com/catalog?page=2
https://site.com/catalog?page=3
```

**Конфигурация:**
```json
"pagination": {
  "mode": "pattern",
  "pattern": "https://site.com/catalog?page={page}",
  "start_page": 1,
  "end_page": 50
}
```

**Другие примеры паттернов:**
- `https://site.com/catalog/p{page}` → /p1, /p2, /p3
- `https://site.com/catalog/{page}/` → /1/, /2/, /3/
- `https://site.com/catalog?p={page}&sort=new`

### Режим 2: Auto (автоматический)

Если есть кнопка "Следующая страница":

```html
<div class="pagination">
  <a href="/catalog?page=2" class="next">Далее</a>
</div>
```

**Конфигурация:**
```json
"pagination": {
  "mode": "auto",
  "next_selector": ".pagination .next",
  "max_pages": 100
}
```

**Как найти селектор кнопки "Далее":**
1. Найдите кнопку/ссылку "Следующая", "Далее", "Next"
2. Кликните правой кнопкой → Inspect
3. Скопируйте её селектор

## Шаг 5: Создание конфигурации

### 5.1 Создайте файл

Создайте файл `config/parsers/mysite.json`

### 5.2 Базовая структура

```json
{
  "name": "Мой сайт",
  "start_url": "https://mysite.com/catalog",
  "pagination": {
    "mode": "pattern",
    "pattern": "https://mysite.com/catalog?page={page}",
    "start_page": 1,
    "end_page": 5
  },
  "selectors": {
    "product_list": ".product",
    "name": ".product-name",
    "price": ".price",
    "url": "a@href",
    "image": "img@src"
  },
  "delay": {
    "min": 2,
    "max": 5
  }
}
```

### 5.3 Добавьте найденные селекторы

Замените значения в `selectors` на ваши найденные селекторы.

## Шаг 6: Тестирование

### 6.1 Начните с малого

Установите `end_page: 1` для тестирования только первой страницы.

### 6.2 Запустите парсер

```bash
php parser.php
```

Выберите вашу конфигурацию.

### 6.3 Проверьте результаты

После завершения:
1. Выберите "3" для просмотра статистики
2. Проверьте базу данных в phpMyAdmin
3. Экспортируйте данные в Excel для проверки

### 6.4 Исправьте ошибки

Если данные не извлекаются:
- Проверьте селекторы в DevTools
- Проверьте логи в папке `logs/`
- Попробуйте более специфичные селекторы

## Примеры реальных конфигураций

### Пример 1: Простой интернет-магазин

```json
{
  "name": "Simple Shop",
  "start_url": "https://shop.com/products",
  "pagination": {
    "mode": "pattern",
    "pattern": "https://shop.com/products?page={page}",
    "start_page": 1,
    "end_page": 10
  },
  "selectors": {
    "product_list": ".product-item",
    "name": "h3.title",
    "price": ".price span",
    "url": "a.product-link@href",
    "image": "img@src",
    "availability": ".stock-status"
  },
  "delay": {
    "min": 1,
    "max": 3
  }
}
```

### Пример 2: С характеристиками и отзывами

```json
{
  "name": "Electronics Store",
  "start_url": "https://electronics.com/phones",
  "pagination": {
    "mode": "auto",
    "next_selector": "a.next-page",
    "max_pages": 50
  },
  "selectors": {
    "product_list": ".phone-card",
    "name": ".phone-name",
    "price": ".current-price",
    "url": "a.details@href",
    "image": "img.phone-img@data-src",
    "category": ".category-name",
    "sku": ".sku-number",
    "rating": ".rating@data-value",
    "characteristics": {
      "selector": ".specs-table tr",
      "key": "td.spec-name",
      "value": "td.spec-value"
    },
    "reviews": {
      "selector": ".review",
      "author": ".reviewer",
      "text": ".review-text",
      "rating": ".review-stars@data-rating",
      "date": ".review-date"
    }
  },
  "delay": {
    "min": 2,
    "max": 4
  }
}
```

## Советы и лучшие практики

### ✅ DO (Делайте так)

1. **Используйте специфичные селекторы**
   - Хорошо: `.product-card .title`
   - Плохо: `.title` (может совпасть с другими элементами)

2. **Тестируйте на малых объемах**
   - Начинайте с 1-2 страниц
   - Проверяйте качество данных

3. **Используйте задержки**
   - Минимум 1-2 секунды между запросами
   - Уважайте ресурсы сайта

4. **Проверяйте логи**
   - Всегда смотрите logs/ после парсинга
   - Ищите ошибки и предупреждения

### ❌ DON'T (Не делайте так)

1. **Не используйте слишком общие селекторы**
   - Плохо: `div` (слишком общий)
   - Плохо: `.item` (может быть много таких классов)

2. **Не парсите слишком быстро**
   - Не ставьте delay меньше 1 секунды
   - Это может привести к блокировке

3. **Не игнорируйте robots.txt**
   - Проверьте, что парсинг разрешен
   - Соблюдайте правила сайта

## Отладка проблем

### Проблема: Товары не находятся

**Решение:**
1. Проверьте селектор `product_list` в DevTools
2. Убедитесь, что селектор уникален
3. Попробуйте более простой селектор (например, только класс без тегов)

### Проблема: Цена не извлекается

**Решение:**
1. Проверьте, не используется ли JavaScript для загрузки цены
2. Попробуйте разные селекторы
3. Проверьте, нет ли цены в атрибуте (например, `data-price`)

### Проблема: Изображения не загружаются

**Решение:**
1. Проверьте атрибут: может быть `data-src` вместо `src`
2. URL может быть относительным - парсер автоматически сделает его абсолютным
3. Попробуйте селектор `picture source@srcset`

### Проблема: Пагинация не работает

**Решение:**
1. Проверьте паттерн URL - откройте 2-3 страницы и сравните URL
2. Для авто-режима проверьте селектор кнопки "Далее"
3. Убедитесь, что `max_pages` не слишком большой

## Полезные CSS селекторы

```css
/* Класс */
.product-card

/* ID */
#product-123

/* Тег с классом */
div.product

/* Вложенность */
.product .title

/* Прямой потомок */
.product > .title

/* Атрибут */
[data-id="123"]

/* Псевдо-селекторы */
li:first-child    /* первый элемент */
li:last-child     /* последний элемент */
li:nth-child(2)   /* второй элемент */

/* Комбинации */
.product h2.title
.product > div > .price
```

## Полезные ссылки

- [CSS Selectors Reference](https://www.w3schools.com/cssref/css_selectors.asp)
- [Chrome DevTools Guide](https://developer.chrome.com/docs/devtools/)

---

Готово! Теперь вы можете создавать конфигурации для любых сайтов.


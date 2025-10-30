# Керівництво по роботі з різними типами цін

## Огляд

Парсер підтримує збір трьох типів цін для товарів:

1. **`price`** - основна поточна ціна товару
2. **`price_old`** - стара ціна (до знижки)
3. **`price_sale`** - акційна ціна (зі знижкою)

## База даних

### Структура таблиці `products`

```sql
price DECIMAL(12, 2) DEFAULT NULL,
price_old DECIMAL(12, 2) DEFAULT NULL,
price_sale DECIMAL(12, 2) DEFAULT NULL,
```

Усі поля цін підтримують:
- Значення до 10 мільярдів (12 цифр)
- 2 десяткові знаки
- NULL значення (якщо ціна відсутня)

## Конфігурація селекторів

### Селектори списку товарів (`selectors`)

```json
{
  "selectors": {
    "product_list": ".product-item",
    "name": ".product-title",
    "price": ".current-price",
    "price_old": ".old-price",
    "price_sale": ".sale-price",
    "url": "a@href",
    "image": "img@src"
  }
}
```

### Селектори детальної сторінки (`detail_selectors`)

```json
{
  "detail_selectors": {
    "name": "h1.product-title",
    "price": ".product-price .current",
    "price_old": ".product-price .old",
    "price_sale": ".product-price .sale",
    "image": ".product-image img@src",
    "sku": ".product-sku"
  }
}
```

## Типові приклади HTML структур

### Приклад 1: Простий варіант (тільки поточна ціна)

```html
<div class="product-item">
  <h3>Назва товару</h3>
  <div class="price">1250.00 грн</div>
</div>
```

**Конфігурація:**
```json
{
  "price": ".price"
}
```

### Приклад 2: Ціна зі знижкою

```html
<div class="product-item">
  <h3>Назва товару</h3>
  <div class="prices">
    <span class="old-price">1500.00 грн</span>
    <span class="current-price">1250.00 грн</span>
  </div>
</div>
```

**Конфігурація:**
```json
{
  "price": ".current-price",
  "price_old": ".old-price"
}
```

### Приклад 3: Складна структура з різними типами цін

```html
<div class="product-item">
  <h3>Назва товару</h3>
  <div class="price-block">
    <span class="regular-price">2000.00 грн</span>
    <span class="old-price crossed">1800.00 грн</span>
    <span class="sale-price highlight">1500.00 грн</span>
    <span class="current-price">1500.00 грн</span>
  </div>
</div>
```

**Конфігурація:**
```json
{
  "price": ".current-price",
  "price_old": ".old-price",
  "price_sale": ".sale-price"
}
```

## Логіка обробки цін

### 1. Парсинг тексту ціни

Метод `parsePrice()` в `ProductRepository` автоматично:
- Видаляє всі пробіли
- Видаляє символи валют (грн, $, €, ₴, тощо)
- Замінює коми на крапки
- Перевіряє на надто великі значення (> 10 млрд)

**Приклади:**
- "1 250,50 грн" → 1250.50
- "$ 1,250.00" → 1250.00
- "₴1250" → 1250.00

### 2. Пріоритет цін для двомовних сайтів

Для двомовних сайтів:
1. Спочатку береться ціна з української версії
2. Якщо відсутня, береться з російської версії
3. Якщо відсутня в обох, записується NULL

```php
':price' => $this->parsePrice($productUA['price'] ?? $productRU['price'] ?? null)
':price_old' => $this->parsePrice($productUA['price_old'] ?? $productRU['price_old'] ?? null)
```

## Експорт в Excel

При експорті створюються окремі колонки для кожного типу ціни:

| ID | Назва (UA) | Назва (RU) | Ціна | Ціна стара | Ціна акційна | Ціна звичайна | ... |
|----|------------|------------|------|------------|--------------|---------------|-----|
| 1  | Товар 1    | Товар 1    | 1250 | 1500       | 1250         | 2000          | ... |

## Приклади використання

### Приклад 1: Storgom.ua

```json
{
  "name": "Storgom.ua",
  "selectors": {
    "product_list": ".products-list_item",
    "price": ".price div",
    "price_old": ".price-old",
    "price_sale": ".price-sale"
  },
  "detail_selectors": {
    "price": ".current-price",
    "price_old": ".old-price",
    "price_sale": ".sale-price"
  }
}
```

### Приклад 2: Інтернет-магазин з акціями

```json
{
  "name": "Shop Example",
  "selectors": {
    "product_list": ".product-card",
    "price": ".price.current",
    "price_old": ".price.before-discount",
    "price_sale": ".price.on-sale"
  }
}
```

## Тестування селекторів

Використовуйте `test_selectors.php` для перевірки правильності селекторів цін:

```bash
php test_selectors.php
```

Виберіть опцію "2. Протестувати селектори" і вкажіть URL сторінки для тестування.

Парсер покаже знайдені значення для кожного типу ціни:
```
✓ price: "1250.00 грн"
✓ price_old: "1500.00 грн"
✓ price_sale: "1250.00 грн"
```

## Поради

### 1. Перевірка наявності цін

Не всі сайти мають усі типи цін. Вказуйте тільки ті селектори, які реально є на сайті:

```json
{
  "price": ".current-price",
  "price_old": ".old-price"
  // price_sale не вказаний, якщо його немає
}
```

### 2. Робота зі знижками

Якщо сайт показує тільки процент знижки, можна витягти тільки поточну та стару ціни:

```html
<div class="product">
  <span class="old-price">2000 грн</span>
  <span class="discount">-25%</span>
  <span class="price">1500 грн</span>
</div>
```

```json
{
  "price": ".price",
  "price_old": ".old-price"
}
```

### 3. Приховані елементи

Деякі сайти приховують стару ціну в HTML атрибутах:

```html
<div class="price" data-old-price="2000">1500 грн</div>
```

**Конфігурація:**
```json
{
  "price": ".price",
  "price_old": ".price@data-old-price"
}
```

### 4. Динамічні ціни (JavaScript)

Якщо ціни завантажуються через JavaScript, переконайтеся, що вони присутні в HTML після завантаження сторінки. Парсер не виконує JavaScript.

## Найкращі практики

1. **Завжди вказуйте селектор `price`** - це основне поле
2. **Тестуйте селектори** перед повним парсингом
3. **Перевіряйте обидві версії** для двомовних сайтів
4. **Використовуйте специфічні селектори** для уникнення конфліктів
5. **Врахуйте варіації** - товари зі знижкою та без можуть мати різну структуру

## Помилки та їх вирішення

### Помилка: "Out of range value for column 'price'"

**Причина:** Значення ціни більше 10 мільярдів

**Рішення:** Перевірте правильність селектора. Можливо, ви витягуєте текст з неправильного елемента.

### Помилка: Ціна = 0.00 або NULL

**Причини:**
1. Невірний селектор
2. Ціна завантажується через JavaScript
3. Ціна в атрибуті, а не в тексті

**Рішення:**
1. Використайте `test_selectors.php` для перевірки
2. Перегляньте HTML структуру сторінки
3. Спробуйте витягти з атрибута: `.price@data-price`

### Помилка: Ціна містить текст (наприклад, "від 1250 грн")

**Рішення:** Метод `parsePrice()` автоматично видаляє текст, залишаючи тільки числа. Якщо результат неправильний, уточніть селектор.

## Приклад повної конфігурації

```json
{
  "name": "Повний приклад",
  "multilang": true,
  "languages": {
    "ua": {
      "start_url": "https://example.com/ua/products",
      "url_pattern": "/ua/"
    },
    "ru": {
      "start_url": "https://example.com/products",
      "url_pattern": ""
    }
  },
  "pagination": {
    "mode": "auto",
    "next_selector": ".pagination .next"
  },
  "parse_detail_page": true,
  "selectors": {
    "product_list": ".product-item",
    "name": ".product-title",
    "price": ".price-current",
    "price_old": ".price-old",
    "price_sale": ".price-sale",
    "url": "a.product-link@href",
    "image": "img.product-image@src",
    "sku": ".product-sku"
  },
  "detail_selectors": {
    "name": "h1.product-name",
    "price": ".product-price .current",
    "price_old": ".product-price .old",
    "price_sale": ".product-price .sale",
    "description": ".product-description",
    "image": ".product-gallery img@src",
    "sku": ".product-sku span",
    "characteristics": {
      "selector": ".specs-table tr",
      "key": "td.spec-name",
      "value": "td.spec-value"
    }
  },
  "delay": {
    "min": 2,
    "max": 5
  }
}
```

## Підтримка

Якщо у вас виникають проблеми з парсингом цін:

1. Запустіть `test_selectors.php` для тестування
2. Перевірте HTML структуру цільової сторінки
3. Переконайтеся, що ціни не завантажуються через JavaScript
4. Перегляньте логи в `logs/parser_*.log`

---

**Примітка:** Усі поля цін є опціональними. Вказуйте тільки ті, що реально присутні на сайті.


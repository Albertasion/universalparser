# Storgom.ua - Документація конфігурації

## Основна інформація

```json
"name": "Storgom.ua - Dvomovnyy parser"
```
Назва конфігурації для відображення в меню парсера.

```json
"multilang": true
```
Двомовний режим. Парсить одночасно українську (UA) та російську (RU) версії сайту.

---

## Налаштування мов

```json
"languages": {
  "ua": {
    "start_url": "https://storgom.ua/ua/generatory-i-elektrostantsii.html",
    "url_pattern": "/ua/"
  },
  "ru": {
    "start_url": "https://storgom.ua/generatory-i-elektrostantsii.html",
    "url_pattern": ""
  }
}
```

- **start_url** - початкова сторінка для парсингу
- **url_pattern** - шаблон URL для конвертації між мовами
  - UA: `/ua/` - українська версія має префікс /ua/
  - RU: `""` - російська версія без префіксу

---

## Пагінація (сторінки)

```json
"pagination": {
  "mode": "pattern",
  "pattern": "https://storgom.ua/ua/generatory-i-elektrostantsii/page-{page}.html",
  "start_page": 1,
  "end_page": 5,
  "next_selector": ".pagination .next"
}
```

- **mode**: `"pattern"` або `"auto"`
- **pattern**: шаблон URL, `{page}` замінюється на номер сторінки
- **start_page**: з якої сторінки почати (зазвичай 1)
- **end_page**: на якій зупинитися
- **next_selector**: селектор кнопки "наступна" (для auto режиму)

---

## Парсинг детальних сторінок

```json
"parse_detail_page": true
```

- `true` = заходити на кожен товар для повної інформації (повільніше, більше даних)
- `false` = парсити тільки список (швидше, менше даних)

---

## Селектори для списку товарів

```json
"selectors": {
  "product_list": ".products-list_item",
  "name": ".title a",
  "price": ".price",
  "price_old": ".old-price",
  "price_sale": ".new-price",
  "url": ".title a@href",
  "availability": ".in_stock_label"
}
```

- **product_list** - контейнер ОДНОГО товару в списку
- **name** - назва товару
- **price** - поточна ціна
- **price_old** - стара ціна (до знижки)
- **price_sale** - акційна ціна
- **url** - посилання на детальну сторінку (@ означає атрибут)
- **availability** - наявність товару

---

## Селектори для детальної сторінки

```json
"detail_selectors": {
  "name": "h1.product-title",
  "price": ".current-price",
  "description_parts": [...],
  "image": ".product-image img@src",
  "sku": ".sku span",
  "rating": ".rating-value",
  "characteristics": {...},
  "reviews": {...}
}
```

### Опис з декількох блоків

```json
"description_parts": [
  {
    "selector": ".tab-block",
    "type": "table"
  },
  {
    "selector": ".product-description",
    "type": "text"
  }
]
```

- **type**: `"table"` або `"text"`
- Всі частини об'єднуються в один опис

### Характеристики

```json
"characteristics": {
  "selector": ".characteristics-table tr",
  "key": "td.char-name",
  "value": "td.char-value"
}
```

Результат: `{"Потужність": "5 кВт", "Вага": "50 кг"}`

### Відгуки

```json
"reviews": {
  "selector": ".review-item",
  "author": ".review-author",
  "text": ".review-text",
  "rating": ".review-stars@data-rating",
  "date": ".review-date"
}
```

---

## Затримка між запитами

```json
"delay": {
  "min": 2,
  "max": 5
}
```

Випадкова пауза від 2 до 5 секунд між запитами (імітація людини).

---

## Додаткові поля

```json
"custom_fields": {
  "brand": "Storgom",
  "country": "Ukraine",
  "warranty_months": 24,
  "supplier": "Official dealer",
  "delivery_available": true
}
```

Ці поля автоматично додаються до кожного товару і зберігаються в `additional_data` (JSON).

---

## Модифікатори полів

```json
"field_modifiers": {
  "sku": {
    "suffix": "STRU"
  }
}
```

**Приклади:**
- `"suffix": "STRU"` → 111647 стає 111647STRU
- `"prefix": "STG-"` → 111647 стає STG-111647
- `"case": "upper"` → перевести у верхній регістр

---

## Налаштування цін

```json
"price_settings": {
  "round": true,
  "markup": {
    "enabled": true,
    "type": "percent",
    "value": 15
  }
}
```

### Округлення
- `"round": true` → 1234.56 стає 1235
- `"round": false` → залишається 1234.56

### Наценка/Знижка
- `"enabled": true/false` - увімкнути/вимкнути
- `"type": "percent"` - відсоткова наценка
  - `"value": 15` → +15% (1000 → 1150)
  - `"value": -10` → -10% (1000 → 900)
- `"type": "fixed"` - фіксована сума
  - `"value": 500` → +500 грн
  - `"value": -500` → -500 грн

**Порядок:** спочатку наценка, потім округлення.

---

## Спеціальні модифікатори селекторів

- `@href` - витягнути атрибут href
- `@src` - витягнути атрибут src
- `@data-rating` - витягнути data-атрибут
- `@html` - витягнути HTML замість тексту
- `@text` - витягнути текст (за замовчуванням)

**Приклад:**
```json
"image": "img@src",
"url": "a@href",
"description": ".content@html"
```


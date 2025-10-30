<?php

namespace UniversalParser\Database;

class ProductRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private array $priceSettings = [];

    /**
     * Встановлення налаштувань цін
     */
    public function setPriceSettings(array $settings): void
    {
        $this->priceSettings = $settings;
    }

    /**
     * Зберігання двомовного товару
     */
    public function saveMultilang(array $productUA, array $productRU, ?string $sku = null): int
    {
        // Визначення SKU для зв'язку
        $sku = $sku ?? ($productUA['sku'] ?? $productRU['sku'] ?? null);
        
        if (!$sku) {
            // Якщо немає SKU, створюємо унікальний ID з URL
            $sku = md5(($productUA['url'] ?? '') . ($productRU['url'] ?? ''));
        }

        // Перевірка чи існує товар з таким SKU
        $existing = $this->findBySku($sku);

        if ($existing) {
            $this->updateMultilang($existing['id'], $productUA, $productRU);
            return $existing['id'];
        }

        return $this->insertMultilang($productUA, $productRU, $sku);
    }

    private function insertMultilang(array $productUA, array $productRU, string $sku): int
    {
        $additionalDataUA = $this->prepareAdditionalData($productUA);
        $additionalDataRU = $this->prepareAdditionalData($productRU);
        
        // Об'єднуємо характеристики
        $combinedData = [
            'characteristics_ua' => $additionalDataUA['characteristics'] ?? [],
            'characteristics_ru' => $additionalDataRU['characteristics'] ?? []
        ];

        // Парсимо ціни
        $price = $this->parsePrice($productUA['price'] ?? $productRU['price'] ?? null, $this->priceSettings);
        $priceOld = $this->parsePrice($productUA['price_old'] ?? $productRU['price_old'] ?? null, $this->priceSettings);
        $priceSale = $this->parsePrice($productUA['price_sale'] ?? $productRU['price_sale'] ?? null, $this->priceSettings);
        
        // Якщо є стара ціна, а акційної немає - поточна ціна стає акційною
        if ($priceOld !== null && $priceSale === null) {
            $priceSale = $price;
        }

        $sql = "INSERT INTO products (
                    name_ua, description_ua, category_ua, availability_ua,
                    name_ru, description_ru, category_ru, availability_ru,
                    price, price_old, price_sale,
                    url_ua, url_ru, image, sku, rating, additional_data
                ) VALUES (
                    :name_ua, :description_ua, :category_ua, :availability_ua,
                    :name_ru, :description_ru, :category_ru, :availability_ru,
                    :price, :price_old, :price_sale,
                    :url_ua, :url_ru, :image, :sku, :rating, :additional_data
                )";

        $this->db->query($sql, [
            ':name_ua' => $productUA['name'] ?? null,
            ':description_ua' => $productUA['description'] ?? null,
            ':category_ua' => $productUA['category'] ?? null,
            ':availability_ua' => $productUA['availability'] ?? null,
            
            ':name_ru' => $productRU['name'] ?? null,
            ':description_ru' => $productRU['description'] ?? null,
            ':category_ru' => $productRU['category'] ?? null,
            ':availability_ru' => $productRU['availability'] ?? null,
            
            ':price' => $price,
            ':price_old' => $priceOld,
            ':price_sale' => $priceSale,
            ':url_ua' => $productUA['url'] ?? null,
            ':url_ru' => $productRU['url'] ?? null,
            ':image' => $productUA['image'] ?? $productRU['image'] ?? null,
            ':sku' => $sku,
            ':rating' => $this->parseRating($productUA['rating'] ?? $productRU['rating'] ?? null),
            ':additional_data' => !empty($combinedData) ? json_encode($combinedData) : null,
        ]);

        $productId = (int) $this->db->lastInsertId();

        // Зберігаємо відгуки для обох мов
        if (!empty($productUA['reviews'])) {
            $this->saveReviews($productId, $productUA['reviews'], 'ua');
        }
        if (!empty($productRU['reviews'])) {
            $this->saveReviews($productId, $productRU['reviews'], 'ru');
        }

        return $productId;
    }

    private function updateMultilang(int $id, array $productUA, array $productRU): void
    {
        $additionalDataUA = $this->prepareAdditionalData($productUA);
        $additionalDataRU = $this->prepareAdditionalData($productRU);
        
        $combinedData = [
            'characteristics_ua' => $additionalDataUA['characteristics'] ?? [],
            'characteristics_ru' => $additionalDataRU['characteristics'] ?? []
        ];

        // Парсимо ціни
        $price = $this->parsePrice($productUA['price'] ?? $productRU['price'] ?? null, $this->priceSettings);
        $priceOld = $this->parsePrice($productUA['price_old'] ?? $productRU['price_old'] ?? null, $this->priceSettings);
        $priceSale = $this->parsePrice($productUA['price_sale'] ?? $productRU['price_sale'] ?? null, $this->priceSettings);
        
        // Якщо є стара ціна, а акційної немає - поточна ціна стає акційною
        if ($priceOld !== null && $priceSale === null) {
            $priceSale = $price;
        }

        $sql = "UPDATE products SET
                    name_ua = :name_ua,
                    description_ua = :description_ua,
                    category_ua = :category_ua,
                    availability_ua = :availability_ua,
                    name_ru = :name_ru,
                    description_ru = :description_ru,
                    category_ru = :category_ru,
                    availability_ru = :availability_ru,
                    price = :price,
                    price_old = :price_old,
                    price_sale = :price_sale,
                    url_ua = :url_ua,
                    url_ru = :url_ru,
                    image = :image,
                    rating = :rating,
                    additional_data = :additional_data,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $this->db->query($sql, [
            ':id' => $id,
            ':name_ua' => $productUA['name'] ?? null,
            ':description_ua' => $productUA['description'] ?? null,
            ':category_ua' => $productUA['category'] ?? null,
            ':availability_ua' => $productUA['availability'] ?? null,
            
            ':name_ru' => $productRU['name'] ?? null,
            ':description_ru' => $productRU['description'] ?? null,
            ':category_ru' => $productRU['category'] ?? null,
            ':availability_ru' => $productRU['availability'] ?? null,
            
            ':price' => $price,
            ':price_old' => $priceOld,
            ':price_sale' => $priceSale,
            ':url_ua' => $productUA['url'] ?? null,
            ':url_ru' => $productRU['url'] ?? null,
            ':image' => $productUA['image'] ?? $productRU['image'] ?? null,
            ':rating' => $this->parseRating($productUA['rating'] ?? $productRU['rating'] ?? null),
            ':additional_data' => !empty($combinedData) ? json_encode($combinedData) : null,
        ]);

        // Оновлюємо відгуки
        $this->deleteReviews($id);
        if (!empty($productUA['reviews'])) {
            $this->saveReviews($id, $productUA['reviews'], 'ua');
        }
        if (!empty($productRU['reviews'])) {
            $this->saveReviews($id, $productRU['reviews'], 'ru');
        }
    }

    public function findBySku(string $sku): ?array
    {
        $sql = "SELECT * FROM products WHERE sku = :sku LIMIT 1";
        $stmt = $this->db->query($sql, [':sku' => $sku]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function getAll(int $limit = 1000, int $offset = 0): array
    {
        $sql = "SELECT * FROM products ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getCount(): int
    {
        $sql = "SELECT COUNT(*) as count FROM products";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch();

        return (int) ($result['count'] ?? 0);
    }

    private function saveReviews(int $productId, array $reviews, string $lang): void
    {
        $sql = "INSERT INTO product_reviews (product_id, author, text_{$lang}, rating, date, lang)
                VALUES (:product_id, :author, :text, :rating, :date, :lang)";

        foreach ($reviews as $review) {
            $this->db->query($sql, [
                ':product_id' => $productId,
                ':author' => $review['author'] ?? null,
                ':text' => $review['text'] ?? null,
                ':rating' => $this->parseRating($review['rating'] ?? null),
                ':date' => $review['date'] ?? null,
                ':lang' => $lang,
            ]);
        }
    }

    private function deleteReviews(int $productId): void
    {
        $sql = "DELETE FROM product_reviews WHERE product_id = :product_id";
        $this->db->query($sql, [':product_id' => $productId]);
    }

    private function prepareAdditionalData(array $product): array
    {
        $additional = [];

        if (!empty($product['characteristics'])) {
            $additional['characteristics'] = $product['characteristics'];
        }

        // Додаємо всі додаткові поля, які не є стандартними
        $standardFields = [
            'name', 'description', 'category', 'availability', 
            'price', 'price_old', 'price_sale',
            'url', 'image', 'sku', 'rating', 'characteristics', 'reviews'
        ];

        foreach ($product as $key => $value) {
            if (!in_array($key, $standardFields) && $value !== null && $value !== '') {
                $additional[$key] = $value;
            }
        }

        return $additional;
    }

    private function parsePrice(?string $price, array $priceSettings = []): ?float
    {
        if ($price === null || trim($price) === '') {
            return null;
        }

        // Видаляємо всі пробіли
        $price = str_replace(' ', '', $price);
        
        // Видаляємо все крім цифр, точок і ком
        $price = preg_replace('/[^\d.,]/', '', $price);
        
        // Заміна коми на крапку
        $price = str_replace(',', '.', $price);
        
        // Перевірка чи не порожньо після очищення
        if (empty($price)) {
            return null;
        }
        
        // Конвертація в float
        $result = (float) $price;
        
        // Перевірка розумності значення (не більше 10 мільйонів)
        if ($result > 10000000) {
            return null;
        }

        // Застосовуємо наценку (тільки якщо вона увімкнена)
        if (isset($priceSettings['markup'])) {
            $markup = $priceSettings['markup'];
            $enabled = $markup['enabled'] ?? true; // За замовчуванням увімкнена
            
            if ($enabled && isset($markup['type']) && isset($markup['value'])) {
                if ($markup['type'] === 'percent') {
                    // Наценка у відсотках
                    $result = $result * (1 + $markup['value'] / 100);
                } elseif ($markup['type'] === 'fixed') {
                    // Фіксована наценка
                    $result = $result + $markup['value'];
                }
            }
        }

        // Округлення до цілого
        if (isset($priceSettings['round']) && $priceSettings['round'] === true) {
            $result = round($result);
        }

        return $result;
    }

    private function parseRating(?string $rating): ?float
    {
        if ($rating === null) {
            return null;
        }

        $rating = preg_replace('/[^\d.,]/', '', $rating);
        $rating = str_replace(',', '.', $rating);

        return $rating ? (float) $rating : null;
    }

    /**
     * Очищення всіх таблиць перед новим парсингом
     */
    public function clearAll(): void
    {
        // Спочатку очищаємо зв'язані таблиці (відгуки)
        $this->db->query("DELETE FROM product_reviews");
        
        // Потім очищаємо основну таблицю товарів
        $this->db->query("DELETE FROM products");
        
        // Скидаємо AUTO_INCREMENT для чистоти
        $this->db->query("ALTER TABLE products AUTO_INCREMENT = 1");
        $this->db->query("ALTER TABLE product_reviews AUTO_INCREMENT = 1");
    }

    public function getStatistics(): array
    {
        $stats = [];

        $stats['total_products'] = $this->getCount();

        // Статистика по категоріях (українська)
        $sql = "SELECT category_ua as category, COUNT(*) as count 
                FROM products 
                WHERE category_ua IS NOT NULL 
                GROUP BY category_ua 
                ORDER BY count DESC 
                LIMIT 10";
        $stmt = $this->db->query($sql);
        $stats['by_category_ua'] = $stmt->fetchAll();

        // Статистика по категоріях (російська)
        $sql = "SELECT category_ru as category, COUNT(*) as count 
                FROM products 
                WHERE category_ru IS NOT NULL 
                GROUP BY category_ru 
                ORDER BY count DESC 
                LIMIT 10";
        $stmt = $this->db->query($sql);
        $stats['by_category_ru'] = $stmt->fetchAll();

        // Цінова статистика
        $sql = "SELECT AVG(price) as avg_price, MIN(price) as min_price, MAX(price) as max_price 
                FROM products 
                WHERE price IS NOT NULL";
        $stmt = $this->db->query($sql);
        $stats['price_stats'] = $stmt->fetch();

        // Останні товари
        $sql = "SELECT id, name_ua, name_ru, price, created_at FROM products ORDER BY created_at DESC LIMIT 5";
        $stmt = $this->db->query($sql);
        $stats['recent_products'] = $stmt->fetchAll();

        return $stats;
    }
}

<?php

namespace UniversalParser\Database;

class ProductRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function save(array $product): int
    {
        // Проверка на дубликат по URL
        $existing = $this->findByUrl($product['url']);

        if ($existing) {
            $this->update($existing['id'], $product);
            return $existing['id'];
        }

        return $this->insert($product);
    }

    private function insert(array $product): int
    {
        $additionalData = $this->prepareAdditionalData($product);

        $sql = "INSERT INTO products (
                    name, price, url, image, description, 
                    category, sku, availability, rating, additional_data
                ) VALUES (
                    :name, :price, :url, :image, :description,
                    :category, :sku, :availability, :rating, :additional_data
                )";

        $this->db->query($sql, [
            ':name' => $product['name'] ?? null,
            ':price' => $this->parsePrice($product['price'] ?? null),
            ':url' => $product['url'],
            ':image' => $product['image'] ?? null,
            ':description' => $product['description'] ?? null,
            ':category' => $product['category'] ?? null,
            ':sku' => $product['sku'] ?? null,
            ':availability' => $product['availability'] ?? null,
            ':rating' => $this->parseRating($product['rating'] ?? null),
            ':additional_data' => $additionalData ? json_encode($additionalData) : null,
        ]);

        $productId = (int) $this->db->lastInsertId();

        // Сохранение отзывов
        if (!empty($product['reviews'])) {
            $this->saveReviews($productId, $product['reviews']);
        }

        return $productId;
    }

    private function update(int $id, array $product): void
    {
        $additionalData = $this->prepareAdditionalData($product);

        $sql = "UPDATE products SET
                    name = :name,
                    price = :price,
                    image = :image,
                    description = :description,
                    category = :category,
                    sku = :sku,
                    availability = :availability,
                    rating = :rating,
                    additional_data = :additional_data,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $this->db->query($sql, [
            ':id' => $id,
            ':name' => $product['name'] ?? null,
            ':price' => $this->parsePrice($product['price'] ?? null),
            ':image' => $product['image'] ?? null,
            ':description' => $product['description'] ?? null,
            ':category' => $product['category'] ?? null,
            ':sku' => $product['sku'] ?? null,
            ':availability' => $product['availability'] ?? null,
            ':rating' => $this->parseRating($product['rating'] ?? null),
            ':additional_data' => $additionalData ? json_encode($additionalData) : null,
        ]);

        // Обновление отзывов (удаляем старые, добавляем новые)
        if (!empty($product['reviews'])) {
            $this->deleteReviews($id);
            $this->saveReviews($id, $product['reviews']);
        }
    }

    public function findByUrl(string $url): ?array
    {
        $sql = "SELECT * FROM products WHERE url = :url LIMIT 1";
        $stmt = $this->db->query($sql, [':url' => $url]);
        $result = $stmt->fetch();

        return $result ?: null;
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

    private function saveReviews(int $productId, array $reviews): void
    {
        $sql = "INSERT INTO product_reviews (product_id, author, text, rating, date)
                VALUES (:product_id, :author, :text, :rating, :date)";

        foreach ($reviews as $review) {
            $this->db->query($sql, [
                ':product_id' => $productId,
                ':author' => $review['author'] ?? null,
                ':text' => $review['text'] ?? null,
                ':rating' => $this->parseRating($review['rating'] ?? null),
                ':date' => $review['date'] ?? null,
            ]);
        }
    }

    private function deleteReviews(int $productId): void
    {
        $sql = "DELETE FROM product_reviews WHERE product_id = :product_id";
        $this->db->query($sql, [':product_id' => $productId]);
    }

    private function prepareAdditionalData(array $product): ?array
    {
        $additional = [];

        if (!empty($product['characteristics'])) {
            $additional['characteristics'] = $product['characteristics'];
        }

        return !empty($additional) ? $additional : null;
    }

    private function parsePrice(?string $price): ?float
    {
        if ($price === null) {
            return null;
        }

        // Удаляем все кроме цифр, точек и запятых
        $price = preg_replace('/[^\d.,]/', '', $price);
        $price = str_replace(',', '.', $price);

        return $price ? (float) $price : null;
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

    public function getStatistics(): array
    {
        $stats = [];

        // Общее количество товаров
        $stats['total_products'] = $this->getCount();

        // Количество товаров по категориям
        $sql = "SELECT category, COUNT(*) as count 
                FROM products 
                WHERE category IS NOT NULL 
                GROUP BY category 
                ORDER BY count DESC 
                LIMIT 10";
        $stmt = $this->db->query($sql);
        $stats['by_category'] = $stmt->fetchAll();

        // Средняя цена
        $sql = "SELECT AVG(price) as avg_price, MIN(price) as min_price, MAX(price) as max_price 
                FROM products 
                WHERE price IS NOT NULL";
        $stmt = $this->db->query($sql);
        $stats['price_stats'] = $stmt->fetch();

        // Последние добавленные
        $sql = "SELECT id, name, price, created_at FROM products ORDER BY created_at DESC LIMIT 5";
        $stmt = $this->db->query($sql);
        $stats['recent_products'] = $stmt->fetchAll();

        return $stats;
    }
}


<?php

namespace UniversalParser\Parser;

use Symfony\Component\DomCrawler\Crawler as DomCrawler;

class Crawler
{
    private DomCrawler $crawler;
    private array $selectors;

    public function __construct(string $html, array $selectors)
    {
        $this->crawler = new DomCrawler($html);
        $this->selectors = $selectors;
    }

    public function extractProducts(): array
    {
        $products = [];
        $productListSelector = $this->selectors['product_list'];

        $this->crawler->filter($productListSelector)->each(function (DomCrawler $node) use (&$products) {
            try {
                $product = $this->extractProductData($node);
                if (!empty($product['url'])) {
                    $products[] = $product;
                }
            } catch (\Exception $e) {
                // Пропускаем товар с ошибкой
            }
        });

        return $products;
    }

    private function extractProductData(DomCrawler $node): array
    {
        $product = [];

        // Извлечение простых полей
        $simpleFields = ['name', 'price', 'price_old', 'price_sale', 'url', 'image', 'category', 'sku', 'availability', 'description', 'rating'];

        foreach ($simpleFields as $field) {
            if (isset($this->selectors[$field])) {
                $product[$field] = $this->extractField($node, $this->selectors[$field]);
            }
        }

        // Извлечение характеристик
        if (isset($this->selectors['characteristics'])) {
            $product['characteristics'] = $this->extractCharacteristics($node, $this->selectors['characteristics']);
        }

        // Извлечение отзывов
        if (isset($this->selectors['reviews'])) {
            $product['reviews'] = $this->extractReviews($node, $this->selectors['reviews']);
        }

        return $product;
    }

    private function extractField(DomCrawler $node, string $selector): ?string
    {
        try {
            // Проверка на специальный модификатор (например, "img@src" или "div@html")
            if (strpos($selector, '@') !== false) {
                list($cssSelector, $attribute) = explode('@', $selector, 2);
                $element = $node->filter($cssSelector);
                if ($element->count() > 0) {
                    // Специальный случай для получения HTML
                    if ($attribute === 'html') {
                        return trim($element->html());
                    }
                    // Специальный случай для получения текста
                    if ($attribute === 'text') {
                        return trim($element->text());
                    }
                    // Обычный атрибут
                    return trim($element->attr($attribute) ?? '');
                }
            } else {
                $element = $node->filter($selector);
                if ($element->count() > 0) {
                    return trim($element->text());
                }
            }
        } catch (\Exception $e) {
            return null;
        }

        return null;
    }

    private function extractCharacteristics(DomCrawler $node, array $config): array
    {
        $characteristics = [];

        try {
            $node->filter($config['selector'])->each(function (DomCrawler $row) use (&$characteristics, $config) {
                try {
                    $key = $this->extractField($row, $config['key']);
                    $value = $this->extractField($row, $config['value']);
                    
                    if ($key && $value) {
                        $characteristics[$key] = $value;
                    }
                } catch (\Exception $e) {
                    // Пропускаем строку с ошибкой
                }
            });
        } catch (\Exception $e) {
            return [];
        }

        return $characteristics;
    }

    private function extractReviews(DomCrawler $node, array $config): array
    {
        $reviews = [];

        try {
            $node->filter($config['selector'])->each(function (DomCrawler $reviewNode) use (&$reviews, $config) {
                try {
                    $review = [];
                    
                    if (isset($config['author'])) {
                        $review['author'] = $this->extractField($reviewNode, $config['author']);
                    }
                    
                    if (isset($config['text'])) {
                        $review['text'] = $this->extractField($reviewNode, $config['text']);
                    }
                    
                    if (isset($config['rating'])) {
                        $review['rating'] = $this->extractField($reviewNode, $config['rating']);
                    }
                    
                    if (isset($config['date'])) {
                        $review['date'] = $this->extractField($reviewNode, $config['date']);
                    }

                    if (!empty($review)) {
                        $reviews[] = $review;
                    }
                } catch (\Exception $e) {
                    // Пропускаем отзыв с ошибкой
                }
            });
        } catch (\Exception $e) {
            return [];
        }

        return $reviews;
    }

    public function findNextPageUrl(string $selector): ?string
    {
        try {
            $nextLink = $this->crawler->filter($selector);
            if ($nextLink->count() > 0) {
                return $nextLink->attr('href');
            }
        } catch (\Exception $e) {
            return null;
        }

        return null;
    }
}


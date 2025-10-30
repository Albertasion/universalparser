<?php

namespace UniversalParser\Parser;

use UniversalParser\Config\ConfigLoader;
use UniversalParser\Database\Database;
use UniversalParser\Database\ProductRepository;
use UniversalParser\Logger\Logger;

class Parser
{
    private ConfigLoader $configLoader;
    private HttpClient $httpClient;
    private ProductRepository $repository;
    private Logger $logger;
    private array $config;
    private int $totalParsed = 0;
    private int $totalParsedUA = 0;
    private int $totalParsedRU = 0;
    private int $totalErrors = 0;
    private ?int $logId = null;
    private bool $isMultilang = false;

    public function __construct(ConfigLoader $configLoader, Database $db, Logger $logger)
    {
        $this->configLoader = $configLoader;
        $this->httpClient = new HttpClient();
        $this->repository = new ProductRepository($db);
        $this->logger = $logger;
    }

    public function parse(string $configName): array
    {
        $this->logger->info("=== Початок парсингу: {$configName} ===");
        
        try {
            $this->config = $this->configLoader->load($configName);
            $this->logger->info("Конфігурація завантажена: " . $this->config['name']);

            // Очищення таблиць перед початком парсингу
            $this->logger->info("Очищення таблиць перед парсингом...");
            $this->repository->clearAll();
            $this->logger->info("✓ Таблиці очищено");

            // Налаштування цін
            if (isset($this->config['price_settings'])) {
                $this->repository->setPriceSettings($this->config['price_settings']);
                $this->logger->info("✓ Налаштування цін застосовано");
            }

            // Перевірка чи це двомовний парсер
            $this->isMultilang = $this->config['multilang'] ?? false;

            if (isset($this->config['delay'])) {
                $this->httpClient->setDelayRange(
                    $this->config['delay']['min'] ?? 1,
                    $this->config['delay']['max'] ?? 5
                );
            }

            $this->logId = $this->createParseLog($configName);

            if ($this->isMultilang) {
                $this->parseMultilang();
            } else {
                $this->parseSingleLang();
            }

            $this->updateParseLog('success');

            $this->logger->info("=== Парсинг завершено успішно ===");
            $this->logger->info("Товарів оброблено: {$this->totalParsed}");
            if ($this->isMultilang) {
                $this->logger->info("  - Українською: {$this->totalParsedUA}");
                $this->logger->info("  - Російською: {$this->totalParsedRU}");
            }
            $this->logger->info("Помилок: {$this->totalErrors}");

            return [
                'status' => 'success',
                'parsed' => $this->totalParsed,
                'parsed_ua' => $this->totalParsedUA,
                'parsed_ru' => $this->totalParsedRU,
                'errors' => $this->totalErrors
            ];

        } catch (\Exception $e) {
            $this->logger->error("Критична помилка парсингу: " . $e->getMessage());
            $this->updateParseLog('error', $e->getMessage());

            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'parsed' => $this->totalParsed,
                'errors' => $this->totalErrors
            ];
        }
    }

    private function parseMultilang(): void
    {
        $this->logger->info("Режим: Двомовний парсинг (UA + RU)");

        $langUA = $this->config['languages']['ua'];
        $langRU = $this->config['languages']['ru'];

        $paginatorUA = new Paginator(
            $this->config['pagination'] ?? [],
            $langUA['start_url']
        );

        $urlsUA = $paginatorUA->generateUrls();
        $this->logger->info("Згенеровано URL (UA): " . count($urlsUA));

        if ($paginatorUA->isAutoMode()) {
            $this->parseMultilangAuto($langUA, $langRU, $paginatorUA);
        } else {
            $this->parseMultilangPattern($urlsUA, $langUA, $langRU);
        }
    }

    private function parseMultilangPattern(array $urlsUA, array $langUA, array $langRU): void
    {
        foreach ($urlsUA as $index => $urlUA) {
            $this->logger->info("Парсинг сторінки " . ($index + 1) . "/" . count($urlsUA));

            try {
                // Завантажуємо українську версію
                $this->logger->info("  UA: {$urlUA}");
                $htmlUA = $this->httpClient->get($urlUA);
                $productsUA = $this->extractProducts($htmlUA);
                $this->totalParsedUA += count($productsUA);
                $this->logger->info("    ✓ Знайдено товарів UA: " . count($productsUA));

                // Конвертуємо URL на російську версію
                $urlRU = $this->convertUrlToLang($urlUA, $langUA['url_pattern'], $langRU['url_pattern']);
                $this->logger->info("  RU: {$urlRU}");
                $htmlRU = $this->httpClient->get($urlRU);
                $productsRU = $this->extractProducts($htmlRU);
                $this->totalParsedRU += count($productsRU);
                $this->logger->info("    ✓ Знайдено товарів RU: " . count($productsRU));

                // Діагностика: виводимо перші товари
                if (!empty($productsUA[0])) {
                    $this->logger->info("    UA товар [0]: " . ($productsUA[0]['name'] ?? 'N/A'));
                }
                if (!empty($productsRU[0])) {
                    $this->logger->info("    RU товар [0]: " . ($productsRU[0]['name'] ?? 'N/A'));
                }

                // Зіставляємо та зберігаємо товари
                $this->matchAndSaveProducts($productsUA, $productsRU);

            } catch (\Exception $e) {
                $this->logger->error("Помилка завантаження сторінки: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function parseMultilangAuto(array $langUA, array $langRU, Paginator $paginator): void
    {
        $currentUrlUA = $langUA['start_url'];
        $pageNumber = 1;
        $maxPages = $this->config['pagination']['max_pages'] ?? 100;

        while ($currentUrlUA && $pageNumber <= $maxPages) {
            $this->logger->info("Парсинг сторінки {$pageNumber}");

            try {
                // Українська версія
                $this->logger->info("  UA: {$currentUrlUA}");
                $htmlUA = $this->httpClient->get($currentUrlUA);
                $productsUA = $this->extractProducts($htmlUA);
                $this->totalParsedUA += count($productsUA);

                // Російська версія
                $currentUrlRU = $this->convertUrlToLang($currentUrlUA, $langUA['url_pattern'], $langRU['url_pattern']);
                $this->logger->info("  RU: {$currentUrlRU}");
                $htmlRU = $this->httpClient->get($currentUrlRU);
                $productsRU = $this->extractProducts($htmlRU);
                $this->totalParsedRU += count($productsRU);

                // Зіставляємо та зберігаємо
                $this->matchAndSaveProducts($productsUA, $productsRU);

                // Шукаємо наступну сторінку
                $nextSelector = $paginator->getNextPageSelector();
                if ($nextSelector) {
                    $crawler = new Crawler($htmlUA, $this->config['selectors']);
                    $nextUrl = $crawler->findNextPageUrl($nextSelector);
                    
                    if ($nextUrl) {
                        $currentUrlUA = $paginator->makeAbsoluteUrl($nextUrl);
                        $pageNumber++;
                    } else {
                        $this->logger->info("Наступна сторінка не знайдена. Завершення.");
                        break;
                    }
                } else {
                    break;
                }
            } catch (\Exception $e) {
                $this->logger->error("Помилка: " . $e->getMessage());
                $this->totalErrors++;
                break;
            }
        }
    }

    private function parseSingleLang(): void
    {
        $this->logger->info("Режим: Одномовний парсинг");
        
        $paginator = new Paginator(
            $this->config['pagination'] ?? [],
            $this->config['start_url']
        );

        $urls = $paginator->generateUrls();
        $this->logger->info("Згенеровано URL: " . count($urls));

        foreach ($urls as $index => $url) {
            $this->logger->info("Парсинг сторінки " . ($index + 1) . "/" . count($urls) . ": {$url}");

            try {
                $html = $this->httpClient->get($url);
                $this->parsePage($html);
            } catch (\Exception $e) {
                $this->logger->error("Помилка: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function extractProducts(string $html): array
    {
        $crawler = new Crawler($html, $this->config['selectors']);
        return $crawler->extractProducts();
    }

    private function matchAndSaveProducts(array $productsUA, array $productsRU): void
    {
        // Перевірка чи парсити детальні сторінки
        $parseDetail = $this->config['parse_detail_page'] ?? false;

        foreach ($productsUA as $index => $productUA) {
            try {
                // Шукаємо відповідний товар в російській версії по позиції (спочатку)
                $productRU = $productsRU[$index] ?? [];

                // Отримуємо налаштування мов
                $langUA = $this->config['languages']['ua'];
                $langRU = $this->config['languages']['ru'];
                
                // Конвертуємо URL в абсолютні
                if (!empty($productUA['url'])) {
                    $productUA['url'] = $this->makeAbsoluteUrl($productUA['url']);
                }
                
                // ВИПРАВЛЕННЯ: Конвертуємо RU URL з UA версії
                if (!empty($productRU['url'])) {
                    $productRU['url'] = $this->makeAbsoluteUrl($productRU['url']);
                } elseif (!empty($productUA['url'])) {
                    // Якщо RU URL відсутній, створюємо його з UA
                    $productRU['url'] = $productUA['url'];
                }
                
                // ЗАВЖДИ конвертуємо RU URL (видаляємо /ua/ якщо є)
                if (!empty($productRU['url']) && !empty($langUA['url_pattern'])) {
                    $productRU['url'] = $this->convertUrlToLang($productRU['url'], $langUA['url_pattern'], $langRU['url_pattern']);
                }
                
                if (!empty($productUA['image'])) {
                    $productUA['image'] = $this->makeAbsoluteUrl($productUA['image']);
                }

                // НОВИНКА: Парсинг детальної сторінки
                if ($parseDetail && !empty($productUA['url'])) {
                    $this->logger->info("    🔍 Парсинг детальної сторінки...");
                    
                    // Парсимо детальну сторінку UA
                    $this->logger->info("      UA URL: {$productUA['url']}");
                    $detailUA = $this->parseDetailPage($productUA['url']);
                    $productUA = array_merge($productUA, $detailUA);
                    $this->logger->info("      ✓ UA Name: " . ($detailUA['name'] ?? 'N/A'));
                    
                    // Парсимо детальну сторінку RU
                    // Конвертуємо URL з UA на RU
                    $langUA = $this->config['languages']['ua'];
                    $langRU = $this->config['languages']['ru'];
                    $urlRU = !empty($productRU['url']) ? $productRU['url'] : $this->convertUrlToLang($productUA['url'], $langUA['url_pattern'], $langRU['url_pattern']);
                    
                    $this->logger->info("      RU URL: {$urlRU}");
                    $detailRU = $this->parseDetailPage($urlRU);
                    $productRU = array_merge($productRU, $detailRU);
                    $this->logger->info("      ✓ RU Name: " . ($detailRU['name'] ?? 'N/A'));
                    
                    // Оновлюємо RU URL після конвертації
                    if (empty($productRU['url'])) {
                        $productRU['url'] = $urlRU;
                    }
                }

                // Визначаємо SKU ПІСЛЯ парсингу детальної сторінки
                $sku = $productUA['sku'] ?? $productRU['sku'] ?? "pos_{$index}";
                
                $this->logger->info("    📦 SKU: {$sku}");
                
                // Додаємо довільні поля з конфігурації
                if (isset($this->config['custom_fields']) && is_array($this->config['custom_fields'])) {
                    foreach ($this->config['custom_fields'] as $key => $value) {
                        // Додаємо до обох мов, якщо поле ще не встановлене
                        if (!isset($productUA[$key])) {
                            $productUA[$key] = $value;
                        }
                        if (!isset($productRU[$key])) {
                            $productRU[$key] = $value;
                        }
                    }
                }
                
                // Модифікуємо поля (додаємо префікси/суфікси)
                if (isset($this->config['field_modifiers']) && is_array($this->config['field_modifiers'])) {
                    $productUA = $this->applyFieldModifiers($productUA, $this->config['field_modifiers']);
                    $productRU = $this->applyFieldModifiers($productRU, $this->config['field_modifiers']);
                    
                    // Оновлюємо SKU після модифікації
                    if (isset($this->config['field_modifiers']['sku'])) {
                        $sku = $productUA['sku'] ?? $productRU['sku'] ?? $sku;
                    }
                }
                
                // Зберігаємо двомовний товар
                $productId = $this->repository->saveMultilang($productUA, $productRU, $sku);
                $this->totalParsed++;

                $nameUA = $productUA['name'] ?? 'Без назви';
                $nameRU = $productRU['name'] ?? 'Без названия';
                $descUA = isset($productUA['description']) ? mb_substr($productUA['description'], 0, 50) : 'N/A';
                $descRU = isset($productRU['description']) ? mb_substr($productRU['description'], 0, 50) : 'N/A';
                
                $this->logger->info("  ✓ Збережено #{$productId}:");
                $this->logger->info("    UA: {$nameUA} | Опис: {$descUA}...");
                $this->logger->info("    RU: {$nameRU} | Опис: {$descRU}...");

            } catch (\Exception $e) {
                $this->logger->error("  ✗ Помилка збереження: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function parseDetailPage(string $url): array
    {
        try {
            // Завантаження детальної сторінки
            $html = $this->httpClient->get($url);
            
            // Використовуємо detail_selectors якщо вони є
            $detailSelectors = $this->config['detail_selectors'] ?? [];
            
            if (empty($detailSelectors)) {
                return [];
            }
            
            // Парсинг детальної сторінки
            $crawler = new Crawler($html, $detailSelectors);
            
            // Витягуємо дані безпосередньо з сторінки (не як список)
            $data = [];
            
            // Прості поля
            $simpleFields = ['name', 'description', 'price', 'price_old', 'price_sale', 'image', 'sku', 'rating', 'category', 'availability'];
            foreach ($simpleFields as $field) {
                if (isset($detailSelectors[$field])) {
                    $value = $this->extractSingleField($html, $detailSelectors[$field]);
                    if ($value !== null) {
                        $data[$field] = $value;
                    }
                }
            }
            
            // Збір description з декількох частин
            if (isset($detailSelectors['description_parts'])) {
                $descriptionParts = $this->extractDescriptionParts($html, $detailSelectors['description_parts']);
                if (!empty($descriptionParts)) {
                    $data['description'] = implode("\n\n", $descriptionParts);
                }
            }
            
            // Характеристики
            if (isset($detailSelectors['characteristics'])) {
                $chars = $this->extractCharacteristics($html, $detailSelectors['characteristics']);
                if (!empty($chars)) {
                    $data['characteristics'] = $chars;
                }
            }
            
            // Відгуки
            if (isset($detailSelectors['reviews'])) {
                $reviews = $this->extractReviews($html, $detailSelectors['reviews']);
                if (!empty($reviews)) {
                    $data['reviews'] = $reviews;
                }
            }
            
            return $data;
            
        } catch (\Exception $e) {
            $this->logger->warning("    ⚠ Помилка парсингу детальної сторінки: " . $e->getMessage());
            return [];
        }
    }

    private function extractSingleField(string $html, string $selector): ?string
    {
        try {
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
            
            // Перевірка на атрибут або модифікатор
            if (strpos($selector, '@') !== false) {
                list($cssSelector, $attribute) = explode('@', $selector, 2);
                $element = $crawler->filter($cssSelector);
                if ($element->count() > 0) {
                    // Спеціальний випадок для отримання HTML
                    if ($attribute === 'html') {
                        return trim($element->html());
                    }
                    // Спеціальний випадок для отримання тексту
                    if ($attribute === 'text') {
                        return trim($element->text());
                    }
                    // Звичайний атрибут
                    return trim($element->attr($attribute) ?? '');
                }
            } else {
                $element = $crawler->filter($selector);
                if ($element->count() > 0) {
                    return trim($element->text());
                }
            }
        } catch (\Exception $e) {
            return null;
        }
        
        return null;
    }

    private function extractCharacteristics(string $html, array $config): array
    {
        $characteristics = [];
        
        try {
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
            
            $crawler->filter($config['selector'])->each(function ($row) use (&$characteristics, $config) {
                try {
                    $key = $this->extractFieldFromNode($row, $config['key']);
                    $value = $this->extractFieldFromNode($row, $config['value']);
                    
                    if ($key && $value) {
                        $characteristics[$key] = $value;
                    }
                } catch (\Exception $e) {
                    // Пропускаємо рядок
                }
            });
        } catch (\Exception $e) {
            return [];
        }
        
        return $characteristics;
    }

    private function extractReviews(string $html, array $config): array
    {
        $reviews = [];
        
        try {
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
            
            $crawler->filter($config['selector'])->each(function ($reviewNode) use (&$reviews, $config) {
                try {
                    $review = [];
                    
                    if (isset($config['author'])) {
                        $review['author'] = $this->extractFieldFromNode($reviewNode, $config['author']);
                    }
                    if (isset($config['text'])) {
                        $review['text'] = $this->extractFieldFromNode($reviewNode, $config['text']);
                    }
                    if (isset($config['rating'])) {
                        $review['rating'] = $this->extractFieldFromNode($reviewNode, $config['rating']);
                    }
                    if (isset($config['date'])) {
                        $review['date'] = $this->extractFieldFromNode($reviewNode, $config['date']);
                    }
                    
                    if (!empty($review)) {
                        $reviews[] = $review;
                    }
                } catch (\Exception $e) {
                    // Пропускаємо відгук
                }
            });
        } catch (\Exception $e) {
            return [];
        }
        
        return $reviews;
    }

    private function extractFieldFromNode($node, string $selector): ?string
    {
        try {
            if (strpos($selector, '@') !== false) {
                list($cssSelector, $attribute) = explode('@', $selector, 2);
                $element = $node->filter($cssSelector);
                if ($element->count() > 0) {
                    // Спеціальний випадок для отримання HTML
                    if ($attribute === 'html') {
                        return trim($element->html());
                    }
                    // Спеціальний випадок для отримання тексту
                    if ($attribute === 'text') {
                        return trim($element->text());
                    }
                    // Звичайний атрибут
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

    private function extractDescriptionParts(string $html, array $parts): array
    {
        $descriptionParts = [];
        
        foreach ($parts as $part) {
            $selector = $part['selector'] ?? null;
            $type = $part['type'] ?? 'text';
            
            if (!$selector) {
                continue;
            }
            
            try {
                $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
                $element = $crawler->filter($selector);
                
                if ($element->count() === 0) {
                    continue;
                }
                
                if ($type === 'table') {
                    // Витягуємо таблицю як форматований текст
                    $tableText = $this->extractTableAsText($element);
                    if ($tableText) {
                        $descriptionParts[] = $tableText;
                    }
                } else {
                    // Звичайний текст
                    $text = trim($element->text());
                    if ($text) {
                        $descriptionParts[] = $text;
                    }
                }
            } catch (\Exception $e) {
                // Пропускаємо цю частину
                continue;
            }
        }
        
        return $descriptionParts;
    }

    private function extractTableAsText($tableElement): ?string
    {
        try {
            $lines = [];
            
            // Витягуємо всі рядки таблиці
            $tableElement->filter('tr')->each(function ($row) use (&$lines) {
                $cells = [];
                
                $row->filter('th, td')->each(function ($cell) use (&$cells) {
                    $cells[] = trim($cell->text());
                });
                
                if (!empty($cells)) {
                    $lines[] = implode(': ', $cells);
                }
            });
            
            if (empty($lines)) {
                return null;
            }
            
            return implode("\n", $lines);
            
        } catch (\Exception $e) {
            return null;
        }
    }

    private function parsePage(string $html): void
    {
        // Для одномовного режиму (залишаємо сумісність)
        $crawler = new Crawler($html, $this->config['selectors']);
        $products = $crawler->extractProducts();

        $this->logger->info("Знайдено товарів: " . count($products));

        foreach ($products as $product) {
            try {
                if (!empty($product['url'])) {
                    $product['url'] = $this->makeAbsoluteUrl($product['url']);
                }
                
                if (!empty($product['image'])) {
                    $product['image'] = $this->makeAbsoluteUrl($product['image']);
                }

                // Додаємо довільні поля з конфігурації
                if (isset($this->config['custom_fields']) && is_array($this->config['custom_fields'])) {
                    foreach ($this->config['custom_fields'] as $key => $value) {
                        if (!isset($product[$key])) {
                            $product[$key] = $value;
                        }
                    }
                }

                // Модифікуємо поля (додаємо префікси/суфікси)
                if (isset($this->config['field_modifiers']) && is_array($this->config['field_modifiers'])) {
                    $product = $this->applyFieldModifiers($product, $this->config['field_modifiers']);
                }

                // Для одномовного - просто дублюємо дані
                $this->repository->saveMultilang($product, $product, $product['sku'] ?? null);
                $this->totalParsed++;

                $productName = $product['name'] ?? 'Без назви';
                $this->logger->info("  ✓ Збережено: {$productName}");

            } catch (\Exception $e) {
                $this->logger->error("  ✗ Помилка: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function convertUrlToLang(string $url, string $fromPattern, string $toPattern): string
    {
        if (empty($fromPattern) && !empty($toPattern)) {
            // Додаємо паттерн (напр., /ua/)
            $parsed = parse_url($url);
            $scheme = $parsed['scheme'] ?? 'https';
            $host = $parsed['host'] ?? '';
            $path = $parsed['path'] ?? '/';
            $query = !empty($parsed['query']) ? '?' . $parsed['query'] : '';
            
            return $scheme . '://' . $host . $toPattern . ltrim($path, '/') . $query;
        } elseif (!empty($fromPattern) && empty($toPattern)) {
            // Видаляємо паттерн, але зберігаємо структуру URL
            // Напр. /ua/catalog -> /catalog
            $parsed = parse_url($url);
            $scheme = $parsed['scheme'] ?? 'https';
            $host = $parsed['host'] ?? '';
            $path = $parsed['path'] ?? '/';
            $query = !empty($parsed['query']) ? '?' . $parsed['query'] : '';
            
            // Видаляємо паттерн з шляху
            $path = str_replace($fromPattern, '/', $path);
            // Видаляємо подвійні слеші
            $path = preg_replace('#/{2,}#', '/', $path);
            
            return $scheme . '://' . $host . $path . $query;
        } elseif (!empty($fromPattern) && !empty($toPattern)) {
            // Замінюємо паттерн
            return str_replace($fromPattern, $toPattern, $url);
        }
        
        return $url;
    }

    private function makeAbsoluteUrl(string $url): string
    {
        if (preg_match('/^https?:\/\//', $url)) {
            return $url;
        }

        $baseUrl = $this->config['start_url'] ?? ($this->config['languages']['ua']['start_url'] ?? '');
        $parsed = parse_url($baseUrl);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? '';

        if (strpos($url, '/') === 0) {
            return $scheme . '://' . $host . $url;
        }

        $basePath = dirname($parsed['path'] ?? '/');
        return $scheme . '://' . $host . $basePath . '/' . $url;
    }

    private function createParseLog(string $configName): int
    {
        $db = Database::getInstance();
        $sql = "INSERT INTO parse_logs (config_name, status, items_parsed, started_at)
                VALUES (:config_name, 'running', 0, NOW())";
        
        $db->query($sql, [':config_name' => $configName]);
        
        return (int) $db->lastInsertId();
    }

    private function updateParseLog(string $status, ?string $errors = null): void
    {
        // Якщо лог не було створено, пропускаємо
        if ($this->logId === null) {
            return;
        }

        $db = Database::getInstance();
        $sql = "UPDATE parse_logs 
                SET status = :status, 
                    items_parsed = :items_parsed,
                    items_parsed_ua = :items_parsed_ua,
                    items_parsed_ru = :items_parsed_ru,
                    errors = :errors,
                    completed_at = NOW()
                WHERE id = :id";

        $db->query($sql, [
            ':id' => $this->logId,
            ':status' => $status,
            ':items_parsed' => $this->totalParsed,
            ':items_parsed_ua' => $this->totalParsedUA,
            ':items_parsed_ru' => $this->totalParsedRU,
            ':errors' => $errors
        ]);
    }

    /**
     * Застосовує модифікатори до полів товару
     */
    private function applyFieldModifiers(array $product, array $modifiers): array
    {
        foreach ($modifiers as $field => $modifier) {
            // Пропускаємо, якщо поле не існує
            if (!isset($product[$field])) {
                continue;
            }

            $value = (string) $product[$field];

            // Додавання префіксу
            if (isset($modifier['prefix'])) {
                $value = $modifier['prefix'] . $value;
            }

            // Додавання суфіксу
            if (isset($modifier['suffix'])) {
                $value = $value . $modifier['suffix'];
            }

            // Заміна тексту
            if (isset($modifier['replace'])) {
                if (isset($modifier['replace']['from']) && isset($modifier['replace']['to'])) {
                    $value = str_replace($modifier['replace']['from'], $modifier['replace']['to'], $value);
                }
            }

            // Регулярний вираз
            if (isset($modifier['regex'])) {
                if (isset($modifier['regex']['pattern']) && isset($modifier['regex']['replacement'])) {
                    $value = preg_replace($modifier['regex']['pattern'], $modifier['regex']['replacement'], $value);
                }
            }

            // Верхній/нижній регістр
            if (isset($modifier['case'])) {
                switch ($modifier['case']) {
                    case 'upper':
                        $value = mb_strtoupper($value, 'UTF-8');
                        break;
                    case 'lower':
                        $value = mb_strtolower($value, 'UTF-8');
                        break;
                    case 'title':
                        $value = mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
                        break;
                }
            }

            $product[$field] = $value;
        }

        return $product;
    }

    public function getStats(): array
    {
        return [
            'parsed' => $this->totalParsed,
            'parsed_ua' => $this->totalParsedUA,
            'parsed_ru' => $this->totalParsedRU,
            'errors' => $this->totalErrors
        ];
    }
}

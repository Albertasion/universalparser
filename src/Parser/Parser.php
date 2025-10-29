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
    private int $totalErrors = 0;
    private int $logId;

    public function __construct(ConfigLoader $configLoader, Database $db, Logger $logger)
    {
        $this->configLoader = $configLoader;
        $this->httpClient = new HttpClient();
        $this->repository = new ProductRepository($db);
        $this->logger = $logger;
    }

    public function parse(string $configName): array
    {
        $this->logger->info("=== Начало парсинга: {$configName} ===");
        
        try {
            // Загрузка конфигурации
            $this->config = $this->configLoader->load($configName);
            $this->logger->info("Конфигурация загружена: " . $this->config['name']);

            // Установка задержек из конфига
            if (isset($this->config['delay'])) {
                $this->httpClient->setDelayRange(
                    $this->config['delay']['min'] ?? 1,
                    $this->config['delay']['max'] ?? 5
                );
            }

            // Создание лог-записи
            $this->logId = $this->createParseLog($configName);

            // Генерация URL для парсинга
            $paginator = new Paginator(
                $this->config['pagination'] ?? [],
                $this->config['start_url']
            );

            $urls = $paginator->generateUrls();
            $this->logger->info("Сгенерировано URL для парсинга: " . count($urls));

            // Парсинг страниц
            if ($paginator->isAutoMode()) {
                $this->parseWithAutoMode($paginator, $this->config['start_url']);
            } else {
                $this->parseUrls($urls);
            }

            // Обновление лога
            $this->updateParseLog('success');

            $this->logger->info("=== Парсинг завершен успешно ===");
            $this->logger->info("Товаров обработано: {$this->totalParsed}");
            $this->logger->info("Ошибок: {$this->totalErrors}");

            return [
                'status' => 'success',
                'parsed' => $this->totalParsed,
                'errors' => $this->totalErrors
            ];

        } catch (\Exception $e) {
            $this->logger->error("Критическая ошибка парсинга: " . $e->getMessage());
            $this->updateParseLog('error', $e->getMessage());

            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'parsed' => $this->totalParsed,
                'errors' => $this->totalErrors
            ];
        }
    }

    private function parseUrls(array $urls): void
    {
        foreach ($urls as $index => $url) {
            $this->logger->info("Парсинг страницы " . ($index + 1) . "/" . count($urls) . ": {$url}");

            try {
                $html = $this->httpClient->get($url);
                $this->parsePage($html);
            } catch (\Exception $e) {
                $this->logger->error("Ошибка загрузки страницы {$url}: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function parseWithAutoMode(Paginator $paginator, string $startUrl): void
    {
        $currentUrl = $startUrl;
        $pageNumber = 1;
        $maxPages = $this->config['pagination']['max_pages'] ?? 100;

        while ($currentUrl && $pageNumber <= $maxPages) {
            $this->logger->info("Парсинг страницы {$pageNumber}: {$currentUrl}");

            try {
                $html = $this->httpClient->get($currentUrl);
                $this->parsePage($html);

                // Поиск ссылки на следующую страницу
                $nextSelector = $paginator->getNextPageSelector();
                if ($nextSelector) {
                    $crawler = new Crawler($html, $this->config['selectors']);
                    $nextUrl = $crawler->findNextPageUrl($nextSelector);
                    
                    if ($nextUrl) {
                        $currentUrl = $paginator->makeAbsoluteUrl($nextUrl);
                        $pageNumber++;
                    } else {
                        $this->logger->info("Следующая страница не найдена. Завершение.");
                        break;
                    }
                } else {
                    break;
                }
            } catch (\Exception $e) {
                $this->logger->error("Ошибка парсинга в авто-режиме: " . $e->getMessage());
                $this->totalErrors++;
                break;
            }
        }
    }

    private function parsePage(string $html): void
    {
        $crawler = new Crawler($html, $this->config['selectors']);
        $products = $crawler->extractProducts();

        $this->logger->info("Найдено товаров на странице: " . count($products));

        foreach ($products as $product) {
            try {
                // Преобразование относительных URL в абсолютные
                if (!empty($product['url'])) {
                    $product['url'] = $this->makeAbsoluteUrl($product['url']);
                }
                
                if (!empty($product['image'])) {
                    $product['image'] = $this->makeAbsoluteUrl($product['image']);
                }

                // Сохранение товара
                $productId = $this->repository->save($product);
                $this->totalParsed++;

                $productName = $product['name'] ?? 'Без названия';
                $this->logger->info("  ✓ Сохранен товар #{$productId}: {$productName}");

            } catch (\Exception $e) {
                $this->logger->error("  ✗ Ошибка сохранения товара: " . $e->getMessage());
                $this->totalErrors++;
            }
        }
    }

    private function makeAbsoluteUrl(string $url): string
    {
        if (preg_match('/^https?:\/\//', $url)) {
            return $url;
        }

        $baseUrl = $this->config['start_url'];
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
        $db = Database::getInstance();
        $sql = "UPDATE parse_logs 
                SET status = :status, 
                    items_parsed = :items_parsed, 
                    errors = :errors,
                    completed_at = NOW()
                WHERE id = :id";

        $db->query($sql, [
            ':id' => $this->logId,
            ':status' => $status,
            ':items_parsed' => $this->totalParsed,
            ':errors' => $errors
        ]);
    }

    public function getStats(): array
    {
        return [
            'parsed' => $this->totalParsed,
            'errors' => $this->totalErrors
        ];
    }
}


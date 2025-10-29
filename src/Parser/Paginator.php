<?php

namespace UniversalParser\Parser;

class Paginator
{
    private array $config;
    private ?string $baseUrl;

    public function __construct(array $paginationConfig, string $baseUrl)
    {
        $this->config = $paginationConfig;
        $this->baseUrl = $baseUrl;
    }

    public function generateUrls(): array
    {
        $urls = [];
        $mode = $this->config['mode'] ?? 'pattern';

        if ($mode === 'pattern') {
            $urls = $this->generateByPattern();
        } elseif ($mode === 'auto') {
            // Для авто-режима первый URL - стартовый
            $urls[] = $this->config['start_url'] ?? $this->baseUrl;
        } else {
            $urls[] = $this->baseUrl;
        }

        return $urls;
    }

    private function generateByPattern(): array
    {
        $urls = [];
        $pattern = $this->config['pattern'] ?? '';
        $startPage = $this->config['start_page'] ?? 1;
        $endPage = $this->config['end_page'] ?? 1;

        if (empty($pattern)) {
            return [$this->baseUrl];
        }

        for ($page = $startPage; $page <= $endPage; $page++) {
            $urls[] = str_replace('{page}', $page, $pattern);
        }

        return $urls;
    }

    public function isAutoMode(): bool
    {
        return ($this->config['mode'] ?? 'pattern') === 'auto';
    }

    public function getNextPageSelector(): ?string
    {
        return $this->config['next_selector'] ?? null;
    }

    public function makeAbsoluteUrl(string $url): string
    {
        // Если URL уже абсолютный
        if (preg_match('/^https?:\/\//', $url)) {
            return $url;
        }

        // Парсим базовый URL
        $parsedBase = parse_url($this->baseUrl);
        $scheme = $parsedBase['scheme'] ?? 'https';
        $host = $parsedBase['host'] ?? '';

        // Если URL начинается с /
        if (strpos($url, '/') === 0) {
            return $scheme . '://' . $host . $url;
        }

        // Относительный URL
        $basePath = dirname($parsedBase['path'] ?? '/');
        return $scheme . '://' . $host . $basePath . '/' . $url;
    }
}


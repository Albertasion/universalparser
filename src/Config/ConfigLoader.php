<?php

namespace UniversalParser\Config;

class ConfigLoader
{
    private string $configDir;

    public function __construct(?string $configDir = null)
    {
        $this->configDir = $configDir ?? __DIR__ . '/../../config/parsers';
    }

    public function load(string $configName): array
    {
        $configPath = $this->configDir . '/' . $configName;
        
        if (!file_exists($configPath)) {
            throw new \RuntimeException("Config file not found: {$configPath}");
        }

        $content = file_get_contents($configPath);
        
        // Видаляємо коментарі (підтримка JSONC - JSON with Comments)
        $content = $this->removeComments($content);
        
        $config = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON in config file: " . json_last_error_msg());
        }

        $this->validate($config);

        return $config;
    }
    
    /**
     * Видаляє коментарі з JSON файлу (підтримка JSONC)
     */
    private function removeComments(string $json): string
    {
        // Розбиваємо на рядки
        $lines = explode("\n", $json);
        $result = [];
        $inMultilineComment = false;
        
        foreach ($lines as $line) {
            // Перевірка багаторядкових коментарів
            if ($inMultilineComment) {
                if (strpos($line, '*/') !== false) {
                    $inMultilineComment = false;
                    $line = substr($line, strpos($line, '*/') + 2);
                } else {
                    continue;
                }
            }
            
            if (strpos($line, '/*') !== false) {
                $beforeComment = substr($line, 0, strpos($line, '/*'));
                if (strpos($line, '*/') !== false) {
                    $afterComment = substr($line, strpos($line, '*/') + 2);
                    $line = $beforeComment . $afterComment;
                } else {
                    $inMultilineComment = true;
                    $line = $beforeComment;
                }
            }
            
            // Видаляємо однорядкові коментарі //
            // Але НЕ в рядках "http://" та "https://"
            if (preg_match('~^([^"]*(?:"[^"]*"[^"]*)*)//~', $line, $matches)) {
                $line = $matches[1];
            }
            
            $result[] = $line;
        }
        
        return implode("\n", $result);
    }

    public function listConfigs(): array
    {
        if (!is_dir($this->configDir)) {
            return [];
        }

        $configs = [];
        $files = scandir($this->configDir);

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') {
                $configs[] = $file;
            }
        }

        return $configs;
    }

    private function validate(array $config): void
    {
        // Перевірка обов'язкових полів
        if (!isset($config['name'])) {
            throw new \RuntimeException("Missing required field in config: name");
        }

        // Перевірка URL - може бути або start_url, або languages
        $isMultilang = isset($config['multilang']) && $config['multilang'] === true;
        
        if ($isMultilang) {
            // Для двомовної конфігурації
            if (!isset($config['languages'])) {
                throw new \RuntimeException("Missing required field in multilang config: languages");
            }
            
            if (!isset($config['languages']['ua']) || !isset($config['languages']['ru'])) {
                throw new \RuntimeException("Multilang config must have both 'ua' and 'ru' languages");
            }
            
            if (!isset($config['languages']['ua']['start_url'])) {
                throw new \RuntimeException("Missing required field: languages.ua.start_url");
            }
            
            if (!isset($config['languages']['ru']['start_url'])) {
                throw new \RuntimeException("Missing required field: languages.ru.start_url");
            }
        } else {
            // Для одномовної конфігурації
            if (!isset($config['start_url'])) {
                throw new \RuntimeException("Missing required field in config: start_url");
            }
        }

        // Перевірка селекторів
        if (!isset($config['selectors'])) {
            throw new \RuntimeException("Missing required field in config: selectors");
        }

        if (!isset($config['selectors']['product_list'])) {
            throw new \RuntimeException("Missing required selector: product_list");
        }
    }
}


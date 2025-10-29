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
        $config = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON in config file: " . json_last_error_msg());
        }

        $this->validate($config);

        return $config;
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
        $required = ['name', 'start_url', 'selectors'];

        foreach ($required as $field) {
            if (!isset($config[$field])) {
                throw new \RuntimeException("Missing required field in config: {$field}");
            }
        }

        if (!isset($config['selectors']['product_list'])) {
            throw new \RuntimeException("Missing required selector: product_list");
        }
    }
}


<?php

namespace UniversalParser\Logger;

class Logger
{
    private string $logDir;
    private string $logFile;

    public function __construct(?string $logDir = null)
    {
        $this->logDir = $logDir ?? __DIR__ . '/../../logs';
        
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0777, true);
        }

        $this->logFile = $this->logDir . '/parser_' . date('Y-m-d') . '.log';
    }

    public function info(string $message): void
    {
        $this->log('INFO', $message);
    }

    public function warning(string $message): void
    {
        $this->log('WARNING', $message);
    }

    public function error(string $message): void
    {
        $this->log('ERROR', $message);
    }

    private function log(string $level, string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = sprintf("[%s] [%s] %s\n", $timestamp, $level, $message);
        
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);
        
        // Вывод в консоль с цветом
        $this->printColored($level, $logMessage);
    }

    private function printColored(string $level, string $message): void
    {
        $colors = [
            'INFO' => "\033[0;32m",    // Зеленый
            'WARNING' => "\033[0;33m", // Желтый
            'ERROR' => "\033[0;31m",   // Красный
        ];
        
        $reset = "\033[0m";
        $color = $colors[$level] ?? '';
        
        echo $color . $message . $reset;
    }

    public function getLogFile(): string
    {
        return $this->logFile;
    }
}


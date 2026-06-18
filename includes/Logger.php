<?php

declare(strict_types=1);

namespace NotreveZabbix;

class Logger
{
    private string $logFile;
    private bool   $enabled;

    public function __construct(string $logFile, bool $enabled = true)
    {
        $this->logFile = $logFile;
        $this->enabled = $enabled;
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->write('WARNING', $message, $context);
    }

    private function write(string $level, string $message, array $context): void
    {
        if (!$this->enabled) {
            return;
        }

        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        $line = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        @file_put_contents($this->logFile, $line, FILE_APPEND | LOCK_EX);
    }
}

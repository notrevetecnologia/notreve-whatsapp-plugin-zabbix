<?php

declare(strict_types=1);

namespace NotreveZabbix;

class Config
{
    private array $data;

    private static array $defaults = [
        'timeout'                     => 15,
        'validate_whatsapp'           => true,
        'validation_cache_days'       => 7,
        'cache_dir'                   => '/tmp',
        'log_enabled'                 => true,
        'log_file'                    => '/var/log/zabbix/notreve_whatsapp.log',
        'brazil_ninth_digit_fallback' => true,
        'send_graph_image'            => false,
        'zabbix_url'                  => '',
        'zabbix_user'                 => 'Admin',
        'zabbix_password'             => '',
        'graph_width'                 => 900,
        'graph_height'                => 300,
        'graph_period'                => 3600,
    ];

    private function __construct(array $data)
    {
        $this->data = array_merge(self::$defaults, $data);
    }

    public static function load(string $configFile): self
    {
        if (!file_exists($configFile)) {
            throw new \RuntimeException("Config file not found: {$configFile}");
        }

        $data = require $configFile;

        if (!is_array($data)) {
            throw new \RuntimeException("Config file must return an array");
        }

        $errors = SecurityHelper::validateConfig($data);
        if (!empty($errors)) {
            throw new \RuntimeException("Invalid config: " . implode(', ', $errors));
        }

        return new self($data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->data;
    }
}

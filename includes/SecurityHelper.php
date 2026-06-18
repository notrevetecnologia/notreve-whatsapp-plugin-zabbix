<?php

declare(strict_types=1);

namespace NotreveZabbix;

class SecurityHelper
{
    public static function sanitizeString(string $value, int $maxLength = 1000): string
    {
        $value = strip_tags($value);
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return mb_substr($value, 0, $maxLength);
    }

    public static function sanitizePhone(string $phone): string
    {
        return preg_replace('/[^0-9@._-]/', '', $phone);
    }

    public static function sanitizeUrl(string $url): string
    {
        $url = filter_var($url, FILTER_SANITIZE_URL);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        return $url;
    }

    public static function sanitizeToken(string $token): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-.]/', '', $token);
    }

    public static function validateConfig(array $config): array
    {
        $errors = [];

        if (empty($config['api_url'])) {
            $errors[] = 'api_url is required';
        } elseif (!filter_var($config['api_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'api_url must be a valid URL';
        }

        if (empty($config['api_token'])) {
            $errors[] = 'api_token is required';
        }

        return $errors;
    }
}

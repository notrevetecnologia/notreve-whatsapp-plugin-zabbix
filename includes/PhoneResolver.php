<?php

declare(strict_types=1);

namespace NotreveZabbix;

class PhoneResolver
{
    private ApiClient $client;
    private string    $cacheDir;
    private int       $cacheDays;
    private bool      $ninthDigitFallback;

    public function __construct(ApiClient $client, string $cacheDir = '/tmp', int $cacheDays = 7, bool $ninthDigitFallback = true)
    {
        $this->client             = $client;
        $this->cacheDir           = rtrim($cacheDir, '/');
        $this->cacheDays          = $cacheDays;
        $this->ninthDigitFallback = $ninthDigitFallback;
    }

    /**
     * Returns the validated phone number (possibly with/without ninth digit)
     * or null if the number has no WhatsApp account.
     */
    public function resolve(string $phone): ?string
    {
        $cached = $this->fromCache($phone);
        if ($cached !== null) {
            return $cached === '' ? null : $cached;
        }

        $result = $this->checkNumber($phone);
        if ($result !== null) {
            $this->toCache($phone, $result);
            return $result;
        }

        if ($this->ninthDigitFallback) {
            $alternate = PhoneHelper::brazilNinthDigitAlternate($phone);
            if ($alternate !== null) {
                $result = $this->checkNumber($alternate);
                if ($result !== null) {
                    $this->toCache($phone, $result);
                    return $result;
                }
            }
        }

        $this->toCache($phone, '');
        return null;
    }

    private function checkNumber(string $phone): ?string
    {
        $response = $this->client->checkUsers([$phone]);
        if (!($response['success'] ?? false)) {
            return null;
        }

        $users = $response['data']['Users'] ?? [];
        foreach ($users as $user) {
            if (($user['Query'] ?? '') === $phone && ($user['IsInWhatsapp'] ?? false)) {
                return $phone;
            }
        }

        return null;
    }

    private function cacheFile(string $phone): string
    {
        return $this->cacheDir . '/notreve_cache_' . preg_replace('/\W/', '', $phone) . '.json';
    }

    private function fromCache(string $phone): ?string
    {
        $file = $this->cacheFile($phone);
        if (!file_exists($file)) {
            return null;
        }

        $data = json_decode(file_get_contents($file) ?: '', true);
        if (!is_array($data) || !isset($data['ts'], $data['phone'])) {
            return null;
        }

        if ((time() - $data['ts']) > $this->cacheDays * 86400) {
            @unlink($file);
            return null;
        }

        return $data['phone'];
    }

    private function toCache(string $phone, string $resolved): void
    {
        $file = $this->cacheFile($phone);
        @file_put_contents($file, json_encode(['ts' => time(), 'phone' => $resolved]), LOCK_EX);
    }
}

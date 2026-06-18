<?php

declare(strict_types=1);

namespace NotreveZabbix;

class ZabbixGraphClient
{
    private string $zabbixUrl;
    private string $user;
    private string $password;
    private int    $width;
    private int    $height;
    private int    $period;
    private int    $timeout = 10;

    public function __construct(array $config)
    {
        $this->zabbixUrl = rtrim($config['zabbix_url'] ?? '', '/');
        $this->user      = $config['zabbix_user']     ?? 'Admin';
        $this->password  = $config['zabbix_password'] ?? '';
        $this->width     = (int) ($config['graph_width']  ?? 900);
        $this->height    = (int) ($config['graph_height'] ?? 300);
        $this->period    = (int) ($config['graph_period'] ?? 3600);
    }

    /**
     * Fetches graph PNG bytes for the given host and item name.
     * Returns null on any failure so the caller can fall back to text.
     */
    public function fetchGraph(string $hostname, string $itemName): ?string
    {
        try {
            $authToken = $this->login();
            if ($authToken === null) {
                return null;
            }

            $graphId = $this->findGraphId($authToken, $hostname, $itemName);
            if ($graphId === null) {
                $this->logout($authToken);
                return null;
            }

            $imageBytes = $this->downloadChart($graphId);
            $this->logout($authToken);
            return $imageBytes;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function login(): ?string
    {
        $response = $this->jsonRpc('user.login', [
            'username' => $this->user,
            'password' => $this->password,
        ]);

        return is_string($response['result'] ?? null) ? $response['result'] : null;
    }

    private function logout(string $authToken): void
    {
        $this->jsonRpc('user.logout', [], $authToken);
    }

    private function findGraphId(string $authToken, string $hostname, string $itemName): ?int
    {
        $hostResponse = $this->jsonRpc('host.get', [
            'filter' => ['host' => [$hostname]],
            'output' => ['hostid'],
        ], $authToken);

        $hostId = $hostResponse['result'][0]['hostid'] ?? null;
        if ($hostId === null) {
            return null;
        }

        $graphResponse = $this->jsonRpc('graph.get', [
            'hostids'         => [$hostId],
            'search'          => ['name' => $itemName],
            'searchWildcards' => true,
            'output'          => ['graphid', 'name'],
            'limit'           => 1,
        ], $authToken);

        $graphId = $graphResponse['result'][0]['graphid'] ?? null;
        return $graphId !== null ? (int) $graphId : null;
    }

    private function downloadChart(int $graphId): ?string
    {
        $url = $this->zabbixUrl . '/chart2.php?' . http_build_query([
            'graphid' => $graphId,
            'width'   => $this->width,
            'height'  => $this->height,
            'period'  => $this->period,
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || $data === false || strlen($data) < 100) {
            return null;
        }

        return $data;
    }

    private function jsonRpc(string $method, array $params, ?string $auth = null): array
    {
        $payload = [
            'jsonrpc' => '2.0',
            'method'  => $method,
            'params'  => $params,
            'id'      => 1,
        ];
        if ($auth !== null) {
            $payload['auth'] = $auth;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->zabbixUrl . '/api_jsonrpc.php',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response ?: '', true) ?? [];
    }
}

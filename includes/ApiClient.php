<?php

declare(strict_types=1);

namespace NotreveZabbix;

class ApiClient
{
    private string $baseUrl;
    private string $token;
    private int $timeout;

    public function __construct(string $baseUrl, string $token, int $timeout = 15)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token   = $token;
        $this->timeout = $timeout;
    }

    public function sendText(string $phone, string $body): array
    {
        return $this->request('POST', '/chat/send/text', [
            'Phone' => $phone,
            'Body'  => $body,
        ]);
    }

    public function sendImage(string $phone, string $imageBytes, string $caption = ''): array
    {
        return $this->request('POST', '/chat/send/image', [
            'Phone'   => $phone,
            'Image'   => 'data:image/png;base64,' . base64_encode($imageBytes),
            'Caption' => $caption,
        ]);
    }

    public function sendDocument(string $phone, string $fileBytes, string $fileName): array
    {
        return $this->request('POST', '/chat/send/document', [
            'Phone'    => $phone,
            'Document' => 'data:application/octet-stream;base64,' . base64_encode($fileBytes),
            'FileName' => $fileName,
        ]);
    }

    public function sendTemplate(string $phone, string $content, string $footer, array $buttons): array
    {
        return $this->request('POST', '/chat/send/template', [
            'Phone'   => $phone,
            'Content' => $content,
            'Footer'  => $footer,
            'Buttons' => $buttons,
        ]);
    }

    public function checkUsers(array $phones): array
    {
        return $this->request('POST', '/user/check', ['Phone' => $phones]);
    }

    public function sessionStatus(): array
    {
        return $this->request('GET', '/session/status');
    }

    public function healthCheck(): array
    {
        return $this->request('GET', '/health', [], false);
    }

    private function request(string $method, string $path, array $payload = [], bool $auth = true): array
    {
        $url = $this->baseUrl . $path;

        $headers = ['Content-Type: application/json'];
        if ($auth) {
            $headers[] = 'token: ' . $this->token;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['success' => false, 'error_message' => 'cURL error: ' . $error];
        }

        $decoded = json_decode($response ?: '', true);

        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = $decoded['error'] ?? $decoded['message'] ?? ('HTTP ' . $httpCode);
            return ['success' => false, 'error_message' => $msg, 'http_code' => $httpCode];
        }

        if ($decoded === null) {
            return ['success' => false, 'error_message' => 'Invalid JSON response'];
        }

        return array_merge(['success' => true], $decoded);
    }
}

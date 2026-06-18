#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Zabbix AlertScript — Notreve WhatsApp Plugin
 *
 * Argumentos recebidos do Zabbix:
 *   $argv[1] = "Send to" (número do WhatsApp ou JID de grupo)
 *   $argv[2] = Subject (assunto — usado para detectar status quando $argv[3] não é JSON)
 *   $argv[3] = Message (corpo, preferencialmente JSON com todos os dados do alerta)
 *
 * Exit codes:
 *   0 = sucesso (Zabbix marca como enviado)
 *   1 = falha   (Zabbix retenta conforme configuração)
 */

$pluginDir = dirname(__DIR__);

require_once $pluginDir . '/includes/ApiClient.php';
require_once $pluginDir . '/includes/PhoneHelper.php';
require_once $pluginDir . '/includes/PhoneResolver.php';
require_once $pluginDir . '/includes/Config.php';
require_once $pluginDir . '/includes/Logger.php';
require_once $pluginDir . '/includes/MessageFormatter.php';
require_once $pluginDir . '/includes/SecurityHelper.php';
require_once $pluginDir . '/includes/ZabbixGraphClient.php';

use NotreveZabbix\ApiClient;
use NotreveZabbix\PhoneHelper;
use NotreveZabbix\PhoneResolver;
use NotreveZabbix\Config;
use NotreveZabbix\Logger;
use NotreveZabbix\MessageFormatter;
use NotreveZabbix\SecurityHelper;
use NotreveZabbix\ZabbixGraphClient;

// ── Bootstrap ─────────────────────────────────────────────────────────────────

$configFile = $pluginDir . '/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "[notreve] config.php not found at {$configFile}\n");
    exit(1);
}

try {
    $config = Config::load($configFile);
} catch (\Throwable $e) {
    fwrite(STDERR, "[notreve] Config error: " . $e->getMessage() . "\n");
    exit(1);
}

$logger = new Logger(
    $config->get('log_file', '/var/log/zabbix/notreve_whatsapp.log'),
    (bool) $config->get('log_enabled', true)
);

// ── Argumentos ────────────────────────────────────────────────────────────────

if ($argc < 4) {
    $logger->error('Missing arguments', ['argc' => $argc]);
    fwrite(STDERR, "[notreve] Usage: notreve_whatsapp.php <sendto> <subject> <message>\n");
    exit(1);
}

$sendTo  = SecurityHelper::sanitizePhone(trim($argv[1]));
$subject = trim($argv[2]);
$message = trim($argv[3]);

if (empty($sendTo)) {
    $logger->error('Empty sendto argument');
    exit(1);
}

// ── Detectar grupo ────────────────────────────────────────────────────────────

$isGroup = PhoneHelper::isGroup($sendTo);

// ── Parse de dados do alerta ──────────────────────────────────────────────────

$alertData = parseAlertData($subject, $message);

$logger->info('Alert received', [
    'sendto'   => $sendTo,
    'status'   => $alertData['status'] ?? '',
    'severity' => $alertData['severity'] ?? '',
    'host'     => $alertData['host'] ?? '',
    'group'    => $isGroup,
]);

// ── API Client ────────────────────────────────────────────────────────────────

$apiClient = new ApiClient(
    (string) $config->get('api_url'),
    (string) $config->get('api_token'),
    (int)    $config->get('timeout', 15)
);

// ── Verificar saúde da API ────────────────────────────────────────────────────

$health = $apiClient->healthCheck();
if (!($health['success'] ?? false)) {
    $logger->error('API health check failed', ['error' => $health['error_message'] ?? '']);
    exit(1);
}

// ── Verificar sessão ──────────────────────────────────────────────────────────

$session = $apiClient->sessionStatus();
if (!($session['success'] ?? false)) {
    $logger->error('Session status check failed', ['error' => $session['error_message'] ?? '']);
    exit(1);
}

$sessionData = $session['data'] ?? [];
if (!($sessionData['Connected'] ?? false) || !($sessionData['LoggedIn'] ?? false)) {
    $logger->error('WhatsApp session is not active', $sessionData);
    exit(1);
}

// ── Resolver/validar número ───────────────────────────────────────────────────

$destination = $sendTo;

if (!$isGroup) {
    $normalized = PhoneHelper::normalize($sendTo);

    if ($config->get('validate_whatsapp', true)) {
        $resolver = new PhoneResolver(
            $apiClient,
            (string) $config->get('cache_dir', '/tmp'),
            (int)    $config->get('validation_cache_days', 7),
            (bool)   $config->get('brazil_ninth_digit_fallback', true)
        );

        $resolved = $resolver->resolve($normalized);
        if ($resolved === null) {
            $logger->error('Phone has no WhatsApp', ['phone' => $normalized]);
            exit(1);
        }
        $destination = $resolved;
    } else {
        $destination = $normalized;
    }
}

// ── Montar e enviar mensagem ──────────────────────────────────────────────────

$result = sendAlert($apiClient, $config, $logger, $destination, $isGroup, $alertData);

if (!($result['success'] ?? false)) {
    $logger->error('Send failed', [
        'destination' => $destination,
        'error'       => $result['error_message'] ?? '',
    ]);
    exit(1);
}

$logger->info('Alert sent successfully', [
    'destination' => $destination,
    'message_id'  => $result['data']['Id'] ?? '',
]);

exit(0);

// ── Funções auxiliares ────────────────────────────────────────────────────────

function parseAlertData(string $subject, string $message): array
{
    $decoded = json_decode($message, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    // Fallback: message é texto puro, extrair status do subject
    $status = 'PROBLEM';
    if (stripos($subject, 'OK') !== false || stripos($subject, 'RESOLVED') !== false) {
        $status = 'OK';
    } elseif (stripos($subject, 'ACKNOWLEDGED') !== false || stripos($subject, 'ACK') !== false) {
        $status = 'ACKNOWLEDGED';
    }

    return [
        'status'  => $status,
        'subject' => $subject,
        'message' => $message,
        // Quando os dados chegam como texto plano, repassa o corpo inteiro
        'body_raw' => $message,
    ];
}

function sendAlert(
    ApiClient $client,
    \NotreveZabbix\Config $config,
    Logger $logger,
    string $destination,
    bool $isGroup,
    array $alertData
): array {
    // Modo grupo: mensagem compacta
    if ($isGroup) {
        $body = MessageFormatter::formatForGroup($alertData);
        return $client->sendText($destination, $body);
    }

    // Tentar enviar com gráfico se configurado
    if ($config->get('send_graph_image', false)) {
        $graphClient = new ZabbixGraphClient($config->all());
        $imageBytes  = $graphClient->fetchGraph(
            $alertData['host'] ?? '',
            $alertData['trigger'] ?? ''
        );

        if ($imageBytes !== null) {
            $caption = MessageFormatter::formatImageCaption($alertData);
            $result  = $client->sendImage($destination, $imageBytes, $caption);
            if ($result['success'] ?? false) {
                return $result;
            }
            $logger->warning('Image send failed, falling back to text', ['error' => $result['error_message'] ?? '']);
        }
    }

    // Envio como texto (padrão ou fallback)
    if (isset($alertData['body_raw'])) {
        // Texto puro passado diretamente do Zabbix
        return $client->sendText($destination, $alertData['body_raw']);
    }

    $body = MessageFormatter::format($alertData);
    return $client->sendText($destination, $body);
}

<?php

declare(strict_types=1);

/**
 * Zabbix Webhook Endpoint — Notreve WhatsApp Plugin
 *
 * O Zabbix faz POST para esta URL com JSON contendo dados do alerta.
 * Resposta HTTP 200 = sucesso; qualquer outro código = falha (Zabbix retenta).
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

header('Content-Type: application/json');

// ── Apenas POST ───────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// ── Bootstrap ─────────────────────────────────────────────────────────────────

$configFile = $pluginDir . '/config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'config.php not found']);
    exit;
}

try {
    $config = Config::load($configFile);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Config error: ' . $e->getMessage()]);
    exit;
}

$logger = new Logger(
    $config->get('log_file', '/var/log/zabbix/notreve_whatsapp.log'),
    (bool) $config->get('log_enabled', true)
);

// ── Ler payload ───────────────────────────────────────────────────────────────

$raw     = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);

if (!is_array($payload)) {
    $logger->error('Invalid JSON payload received');
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

// Campos esperados do Zabbix
$sendTo  = SecurityHelper::sanitizePhone(trim($payload['phone'] ?? ''));
$subject = SecurityHelper::sanitizeString(trim($payload['subject'] ?? ''), 500);

$alertData = [
    'status'         => SecurityHelper::sanitizeString($payload['status']   ?? 'PROBLEM', 50),
    'host'           => SecurityHelper::sanitizeString($payload['host']     ?? '', 255),
    'ip'             => SecurityHelper::sanitizeString($payload['ip']       ?? '', 45),
    'groups'         => SecurityHelper::sanitizeString($payload['groups']   ?? '', 255),
    'trigger'        => SecurityHelper::sanitizeString($payload['trigger']  ?? '', 255),
    'severity'       => SecurityHelper::sanitizeString($payload['severity'] ?? '', 50),
    'value'          => SecurityHelper::sanitizeString($payload['value']    ?? '', 100),
    'date'           => SecurityHelper::sanitizeString($payload['date']     ?? '', 20),
    'time'           => SecurityHelper::sanitizeString($payload['time']     ?? '', 20),
    'eventid'        => SecurityHelper::sanitizeString($payload['eventid']  ?? '', 20),
    'duration'       => SecurityHelper::sanitizeString($payload['duration'] ?? '', 50),
    'user'           => SecurityHelper::sanitizeString($payload['user']     ?? $payload['fullname'] ?? '', 100),
    'update_message' => SecurityHelper::sanitizeString($payload['update_message'] ?? $payload['message'] ?? '', 1000),
];

if (empty($sendTo)) {
    $logger->error('Empty phone in payload');
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'phone is required']);
    exit;
}

$isGroup = PhoneHelper::isGroup($sendTo);

$logger->info('Webhook received', [
    'sendto'   => $sendTo,
    'status'   => $alertData['status'],
    'host'     => $alertData['host'],
    'group'    => $isGroup,
    'source_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
]);

// ── API Client ────────────────────────────────────────────────────────────────

$apiClient = new ApiClient(
    (string) $config->get('api_url'),
    (string) $config->get('api_token'),
    (int)    $config->get('timeout', 15)
);

// ── Verificar sessão ──────────────────────────────────────────────────────────

$session     = $apiClient->sessionStatus();
$sessionData = $session['data'] ?? [];

if (!($session['success'] ?? false) || !($sessionData['Connected'] ?? false) || !($sessionData['LoggedIn'] ?? false)) {
    $logger->error('WhatsApp session not active');
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'WhatsApp session not active']);
    exit;
}

// ── Resolver número ───────────────────────────────────────────────────────────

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
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Phone has no WhatsApp account']);
            exit;
        }
        $destination = $resolved;
    } else {
        $destination = $normalized;
    }
}

// ── Enviar mensagem ───────────────────────────────────────────────────────────

$result = sendAlert($apiClient, $config, $logger, $destination, $isGroup, $alertData);

if (!($result['success'] ?? false)) {
    $logger->error('Send failed', ['destination' => $destination, 'error' => $result['error_message'] ?? '']);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $result['error_message'] ?? 'Send failed']);
    exit;
}

$logger->info('Alert sent via webhook', [
    'destination' => $destination,
    'message_id'  => $result['data']['Id'] ?? '',
]);

http_response_code(200);
echo json_encode(['success' => true, 'id' => $result['data']['Id'] ?? '']);

// ── Funções ───────────────────────────────────────────────────────────────────

function sendAlert(
    ApiClient $client,
    \NotreveZabbix\Config $config,
    Logger $logger,
    string $destination,
    bool $isGroup,
    array $alertData
): array {
    if ($isGroup) {
        $body = MessageFormatter::formatForGroup($alertData);
        return $client->sendText($destination, $body);
    }

    if ($config->get('send_graph_image', false)) {
        $graphClient = new ZabbixGraphClient($config->all());
        $imageBytes  = $graphClient->fetchGraph($alertData['host'] ?? '', $alertData['trigger'] ?? '');

        if ($imageBytes !== null) {
            $caption = MessageFormatter::formatImageCaption($alertData);
            $result  = $client->sendImage($destination, $imageBytes, $caption);
            if ($result['success'] ?? false) {
                return $result;
            }
            $logger->warning('Image fallback to text', ['error' => $result['error_message'] ?? '']);
        }
    }

    $body = MessageFormatter::format($alertData);
    return $client->sendText($destination, $body);
}

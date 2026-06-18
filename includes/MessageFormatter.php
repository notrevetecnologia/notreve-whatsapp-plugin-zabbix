<?php

declare(strict_types=1);

namespace NotreveZabbix;

class MessageFormatter
{
    private const SEVERITY_EMOJI = [
        'not classified' => '⚪',
        'information'    => '🔵',
        'warning'        => '🟡',
        'average'        => '🟠',
        'high'           => '🔴',
        'critical'       => '⛔',
    ];

    private const SEPARATOR = '━━━━━━━━━━━━━━━━━━━━';

    public static function format(array $data): string
    {
        $status = strtoupper(trim($data['status'] ?? 'PROBLEM'));

        return match ($status) {
            'OK', 'RESOLVED', 'RECOVERY' => self::formatRecovery($data),
            'ACKNOWLEDGED', 'ACK'        => self::formatAcknowledged($data),
            'UPDATE'                      => self::formatUpdate($data),
            default                       => self::formatProblem($data),
        };
    }

    public static function formatForGroup(array $data): string
    {
        $status   = strtoupper(trim($data['status'] ?? 'PROBLEM'));
        $severity = strtolower(trim($data['severity'] ?? ''));
        $emoji    = self::severityEmoji($severity);

        if (in_array($status, ['OK', 'RESOLVED', 'RECOVERY'], true)) {
            return sprintf(
                "✅ [ZABBIX] %s — RESOLVIDO\n%s | Valor: %s\n%s %s | Evento #%s",
                $data['host']    ?? '',
                $data['trigger'] ?? '',
                $data['value']   ?? '',
                $data['date']    ?? '',
                $data['time']    ?? '',
                $data['eventid'] ?? ''
            );
        }

        return sprintf(
            "%s [ZABBIX] %s\n%s → %s (%s)\n%s %s | Evento #%s",
            $emoji,
            $data['host']     ?? '',
            $data['trigger']  ?? '',
            $data['value']    ?? '',
            $data['severity'] ?? '',
            $data['date']     ?? '',
            $data['time']     ?? '',
            $data['eventid']  ?? ''
        );
    }

    public static function formatImageCaption(array $data): string
    {
        $status   = strtoupper(trim($data['status'] ?? 'PROBLEM'));
        $severity = strtolower(trim($data['severity'] ?? ''));
        $emoji    = self::severityEmoji($severity);

        if (in_array($status, ['OK', 'RESOLVED', 'RECOVERY'], true)) {
            return sprintf(
                "✅ RESOLVIDO — %s\n%s\n📊 Valor atual: %s\n🕐 %s %s | #%s",
                $data['host']    ?? '',
                $data['trigger'] ?? '',
                $data['value']   ?? '',
                $data['date']    ?? '',
                $data['time']    ?? '',
                $data['eventid'] ?? ''
            );
        }

        return sprintf(
            "🚨 PROBLEMA — %s\n⚠️ %s\n%s %s | 📊 %s\n🕐 %s %s | #%s",
            $data['host']     ?? '',
            $data['trigger']  ?? '',
            $emoji,
            $data['severity'] ?? '',
            $data['value']    ?? '',
            $data['date']     ?? '',
            $data['time']     ?? '',
            $data['eventid']  ?? ''
        );
    }

    private static function formatProblem(array $data): string
    {
        $severity = strtolower(trim($data['severity'] ?? ''));
        $emoji    = self::severityEmoji($severity);

        return sprintf(
            "🚨 *PROBLEMA DETECTADO*\n%s\n\n🖥️ *Host:* %s\n🌐 *IP:* %s\n📌 *Grupo:* %s\n\n⚠️ *Alerta:* %s\n%s *Severidade:* %s\n📊 *Valor:* %s\n🕐 *Data/Hora:* %s %s\n\n🆔 Evento: #%s",
            self::SEPARATOR,
            $data['host']     ?? '',
            $data['ip']       ?? '',
            $data['groups']   ?? '',
            $data['trigger']  ?? '',
            $emoji,
            $data['severity'] ?? '',
            $data['value']    ?? '',
            $data['date']     ?? '',
            $data['time']     ?? '',
            $data['eventid']  ?? ''
        );
    }

    private static function formatRecovery(array $data): string
    {
        $duration = isset($data['duration']) && $data['duration'] !== '' && $data['duration'] !== '{EVENT.DURATION}'
            ? "\n⏱️ *Duração:* " . $data['duration']
            : '';

        return sprintf(
            "✅ *PROBLEMA RESOLVIDO*\n%s\n\n🖥️ *Host:* %s\n⚠️ *Alerta:* %s\n\n📊 *Valor atual:* %s%s\n🟢 *Status:* Normalizado\n🕐 *Resolvido em:* %s %s\n\n🆔 Evento: #%s",
            self::SEPARATOR,
            $data['host']    ?? '',
            $data['trigger'] ?? '',
            $data['value']   ?? '',
            $duration,
            $data['date']    ?? '',
            $data['time']    ?? '',
            $data['eventid'] ?? ''
        );
    }

    private static function formatAcknowledged(array $data): string
    {
        return sprintf(
            "👀 *ALERTA RECONHECIDO*\n%s\n\n🖥️ *Host:* %s\n⚠️ *Alerta:* %s\n\n👤 *Reconhecido por:* %s\n💬 *Mensagem:* %s\n🕐 %s %s\n\n🆔 Evento: #%s",
            self::SEPARATOR,
            $data['host']           ?? '',
            $data['trigger']        ?? '',
            $data['user']           ?? $data['fullname'] ?? '',
            $data['update_message'] ?? $data['message']  ?? '',
            $data['date']           ?? '',
            $data['time']           ?? '',
            $data['eventid']        ?? ''
        );
    }

    private static function formatUpdate(array $data): string
    {
        return sprintf(
            "📝 *ATUALIZAÇÃO DE ALERTA*\n%s\n\n🖥️ *Host:* %s\n⚠️ *Alerta:* %s\n\n👤 *Por:* %s\n💬 %s\n🕐 %s %s\n\n🆔 Evento: #%s",
            self::SEPARATOR,
            $data['host']           ?? '',
            $data['trigger']        ?? '',
            $data['user']           ?? $data['fullname'] ?? '',
            $data['update_message'] ?? $data['message']  ?? '',
            $data['date']           ?? '',
            $data['time']           ?? '',
            $data['eventid']        ?? ''
        );
    }

    public static function severityEmoji(string $severity): string
    {
        return self::SEVERITY_EMOJI[strtolower($severity)] ?? '⚠️';
    }
}

<?php

/**
 * Copie este arquivo para config.php e preencha com seus dados reais.
 * NUNCA versione config.php com credenciais reais.
 */

return [
    // Notreve WhatsApp API
    'api_url'   => 'https://sua-api.notreve.com.br',
    'api_token' => 'SEU_TOKEN_AQUI',
    'timeout'   => 15,

    // Comportamento
    'validate_whatsapp'     => true,   // Validar se número tem WA antes de enviar
    'validation_cache_days' => 7,      // Cache da validação (dias)
    'cache_dir'             => '/tmp', // Diretório para cache e logs temporários
    'log_enabled'           => true,
    'log_file'              => '/var/log/zabbix/notreve_whatsapp.log',

    // Nono dígito Brasil
    'brazil_ninth_digit_fallback' => true,

    // Gráfico Zabbix (opcional — requer acesso à API do Zabbix)
    'send_graph_image'   => false,
    'zabbix_url'         => 'https://zabbix.suaempresa.com',
    'zabbix_user'        => 'Admin',
    'zabbix_password'    => 'zabbix',
    'graph_width'        => 900,
    'graph_height'       => 300,
    'graph_period'       => 3600, // 1 hora em segundos
];

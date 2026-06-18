# Changelog

Todas as alterações relevantes deste projeto serão documentadas aqui.

## [1.0.0] - 2026-06-18

### Adicionado
- `alertscript/notreve_whatsapp.php` — script CLI executado pelo Zabbix (Método A)
- `webhook/index.php` — endpoint HTTP para o Zabbix chamar (Método B)
- `includes/ApiClient.php` — cliente HTTP para a API Notreve WhatsApp
- `includes/PhoneHelper.php` — normalização de número (E.164, nono dígito brasileiro)
- `includes/PhoneResolver.php` — validação de WhatsApp com fallback e cache em arquivo
- `includes/Config.php` — carregador e validador de configuração
- `includes/MessageFormatter.php` — templates PROBLEM, OK, ACKNOWLEDGED, UPDATE, grupo e caption de imagem
- `includes/ZabbixGraphClient.php` — busca de gráficos PNG via API JSON-RPC do Zabbix
- `includes/Logger.php` — log simples em arquivo com níveis INFO/WARNING/ERROR
- `includes/SecurityHelper.php` — sanitização de inputs (phone, URL, token, strings)
- `config.example.php` — exemplo de configuração comentado
- `zabbix_templates/notreve_whatsapp_zabbix6x.yaml` — Media Type para Zabbix 6.x/7.x
- `zabbix_templates/notreve_whatsapp_zabbix5x.xml` — Media Type para Zabbix 5.x
- `README.md` — documentação de instalação rápida
- `ZABBIX-SETUP.md` — manual detalhado de configuração

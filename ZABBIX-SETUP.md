# Guia de Configuração — Notreve WhatsApp para Zabbix

Manual completo para instalar e configurar a integração Zabbix → WhatsApp via API Notreve.

---

## Índice

1. [Pré-requisitos](#seção-1--pré-requisitos)
2. [Método A — AlertScript](#seção-2--método-a--alertscript)
3. [Método B — Webhook HTTP](#seção-3--método-b--webhook-http)
4. [Configurar Usuário no Zabbix](#seção-4--configurar-usuário-no-zabbix)
5. [Configurar Action — Alertas e Recovery](#seção-5--configurar-action--alertas-e-recovery)
6. [Configurar Action — ACK e Updates](#seção-6--configurar-action--ack-e-updates)
7. [Teste completo](#seção-7--teste-completo)
8. [Envio para Grupos de WhatsApp](#seção-8--envio-para-grupos-de-whatsapp)
9. [Ativar Gráfico Zabbix (opcional)](#seção-9--ativar-gráfico-zabbix-opcional)
10. [Solução de Problemas](#seção-10--solução-de-problemas)

---

## Seção 1 — Pré-requisitos

| Requisito | Observação |
|---|---|
| Zabbix 5.0+ | Testado em 5.4, 6.0, 6.4 e 7.0 |
| PHP 7.4+ | Necessário no servidor Zabbix apenas para o Método A |
| Extensão cURL | Deve estar habilitada no PHP |
| Servidor web (Apache/Nginx) | Necessário apenas para o Método B |
| Acesso ao painel Zabbix | Perfil Admin ou Super Admin |
| Token da API Notreve | Obtido no painel da Notreve Tecnologia |
| Acesso à internet | O servidor Zabbix precisa alcançar a API Notreve |

### Escolha do método

| | Método A — AlertScript | Método B — Webhook |
|---|---|---|
| **Compatibilidade** | Zabbix 2.x+ | Zabbix 5.0+ |
| **PHP no servidor Zabbix** | Obrigatório | Não necessário |
| **Servidor web externo** | Não necessário | Obrigatório |
| **Configuração** | config.php no servidor Zabbix | config.php no servidor web |
| **Recomendado para** | Instalações simples e acesso direto ao servidor | Ambientes com múltiplos servidores ou acesso restrito |

---

## Seção 2 — Método A — AlertScript

O Método A executa um script PHP diretamente pelo processo do Zabbix server. É o método mais simples e compatível.

### 2.1 Instalar o plugin no servidor

```bash
# Copiar todos os arquivos do plugin para o servidor Zabbix
sudo mkdir -p /opt/notreve-zabbix
sudo cp -r . /opt/notreve-zabbix/

# Ajustar permissões
sudo chown -R zabbix:zabbix /opt/notreve-zabbix/
```

### 2.2 Copiar o alertscript

```bash
# Copiar o script para o diretório de alertscripts do Zabbix
sudo cp /opt/notreve-zabbix/alertscript/notreve_whatsapp.php \
    /usr/lib/zabbix/alertscripts/

# Dar permissão de execução ao usuário zabbix
sudo chmod 755 /usr/lib/zabbix/alertscripts/notreve_whatsapp.php
sudo chown zabbix:zabbix /usr/lib/zabbix/alertscripts/notreve_whatsapp.php
```

> **Dica:** o diretório de alertscripts pode variar por distribuição. Verifique o parâmetro `AlertScriptsPath` em `/etc/zabbix/zabbix_server.conf`.

### 2.3 Criar e configurar config.php

```bash
sudo cp /opt/notreve-zabbix/config.example.php /opt/notreve-zabbix/config.php
sudo nano /opt/notreve-zabbix/config.php
```

Preencha ao menos os campos obrigatórios:

```php
return [
    'api_url'   => 'https://sua-api.notreve.com.br',
    'api_token' => 'SEU_TOKEN_AQUI',

    'validate_whatsapp'           => true,
    'validation_cache_days'       => 7,
    'brazil_ninth_digit_fallback' => true,

    'log_enabled' => true,
    'log_file'    => '/var/log/zabbix/notreve_whatsapp.log',
];
```

### 2.4 Criar diretório de log

```bash
sudo mkdir -p /var/log/zabbix
sudo chown zabbix:zabbix /var/log/zabbix
```

### 2.5 Testar o script manualmente

Antes de configurar no Zabbix, valide o envio diretamente no terminal:

```bash
# Teste com texto simples
php /usr/lib/zabbix/alertscripts/notreve_whatsapp.php \
    "5511999999999" \
    "Teste" \
    "Mensagem de teste do plugin Notreve Zabbix"

echo "Exit code: $?"   # deve retornar 0

# Teste com payload JSON completo (simula um alerta PROBLEM real)
php /usr/lib/zabbix/alertscripts/notreve_whatsapp.php \
    "5511999999999" \
    "PROBLEM: CPU alta" \
    '{"status":"PROBLEM","host":"web-01","ip":"192.168.1.10","groups":"/Servidores/Prod","trigger":"CPU usage is too high","severity":"High","value":"94.3%","date":"18/06/2026","time":"14:32:01","eventid":"48291"}'

# Teste de recovery
php /usr/lib/zabbix/alertscripts/notreve_whatsapp.php \
    "5511999999999" \
    "RESOLVED: CPU alta" \
    '{"status":"OK","host":"web-01","trigger":"CPU usage is too high","value":"18.2%","date":"18/06/2026","time":"14:45:10","eventid":"48291","duration":"13m 9s"}'
```

Verifique o log após cada teste:

```bash
tail -50 /var/log/zabbix/notreve_whatsapp.log
```

### 2.6 Configurar o Media Type no Zabbix (AlertScript)

1. No painel do Zabbix: **Administration → Media types**
2. Clique em **Create media type**
3. Preencha:
   - **Name:** Notreve WhatsApp
   - **Type:** Script
   - **Script name:** `notreve_whatsapp.php`
   - **Script parameters:** adicione três parâmetros na ordem abaixo:
     1. `{ALERT.SENDTO}`
     2. `{ALERT.SUBJECT}`
     3. `{ALERT.MESSAGE}`
4. Clique em **Add**

> **Alternativa:** importe o arquivo `zabbix_templates/notreve_whatsapp_zabbix6x.yaml` (Zabbix 6.x/7.x) ou `notreve_whatsapp_zabbix5x.xml` (Zabbix 5.x) em **Administration → Media types → Import**. O Media Type já vem pré-configurado.

---

## Seção 3 — Método B — Webhook HTTP

O Método B expõe um endpoint HTTP que o Zabbix chama via POST a cada alerta. Não exige PHP no servidor Zabbix — apenas um servidor web acessível pelo Zabbix.

### 3.1 Publicar o endpoint no servidor web

```bash
# Exemplo: Apache com Document Root em /var/www/html
sudo mkdir -p /var/www/html/notreve-zabbix
sudo cp -r . /var/www/html/notreve-zabbix/

# Ajustar permissões para o usuário web
sudo chown -R www-data:www-data /var/www/html/notreve-zabbix/
```

O endpoint ficará acessível em:
```
https://seuservidor.com/notreve-zabbix/webhook/
```

### 3.2 Criar e configurar config.php

```bash
sudo cp /var/www/html/notreve-zabbix/config.example.php \
        /var/www/html/notreve-zabbix/config.php
sudo nano /var/www/html/notreve-zabbix/config.php
```

```php
return [
    'api_url'   => 'https://sua-api.notreve.com.br',
    'api_token' => 'SEU_TOKEN_AQUI',

    'validate_whatsapp'           => true,
    'validation_cache_days'       => 7,
    'brazil_ninth_digit_fallback' => true,

    'log_enabled' => true,
    'log_file'    => '/var/log/notreve_whatsapp.log',

    'cache_dir' => '/tmp',
];
```

### 3.3 Ajustar permissão do log

```bash
sudo touch /var/log/notreve_whatsapp.log
sudo chown www-data:www-data /var/log/notreve_whatsapp.log
```

### 3.4 Testar o endpoint via curl

Antes de configurar no Zabbix, valide o endpoint diretamente:

```bash
# Teste de alerta PROBLEM
curl -s -X POST https://seuservidor.com/notreve-zabbix/webhook/ \
  -H "Content-Type: application/json" \
  -d '{
    "phone":    "5511999999999",
    "status":   "PROBLEM",
    "host":     "web-01",
    "ip":       "192.168.1.10",
    "groups":   "/Servidores/Prod",
    "trigger":  "CPU usage is too high",
    "severity": "High",
    "value":    "94.3%",
    "date":     "18/06/2026",
    "time":     "14:32:01",
    "eventid":  "48291",
    "duration": ""
  }'
# Resposta esperada: {"success":true,"id":"..."}

# Teste de recovery
curl -s -X POST https://seuservidor.com/notreve-zabbix/webhook/ \
  -H "Content-Type: application/json" \
  -d '{
    "phone":    "5511999999999",
    "status":   "OK",
    "host":     "web-01",
    "trigger":  "CPU usage is too high",
    "value":    "18.2%",
    "date":     "18/06/2026",
    "time":     "14:45:10",
    "eventid":  "48291",
    "duration": "13m 9s"
  }'
```

Verifique o log após cada teste:

```bash
tail -50 /var/log/notreve_whatsapp.log
```

### 3.5 Configurar o Media Type no Zabbix (Webhook)

**Opção 1 — Importar o template pronto (recomendado):**

1. **Administration → Media types → Import**
2. Selecione `zabbix_templates/notreve_whatsapp_zabbix6x.yaml` (6.x/7.x) ou `notreve_whatsapp_zabbix5x.xml` (5.x)
3. Após importar, clique em **Notreve WhatsApp** para editar
4. Na aba **Parameters**, preencha:
   - `api_url` → URL da sua API Notreve
   - `api_token` → Seu token
5. Na aba **Script**, localize a linha `var webhookUrl` e ajuste para a URL do seu servidor:
   ```js
   var webhookUrl = 'https://seuservidor.com/notreve-zabbix/webhook/';
   ```
6. Clique em **Update**

**Opção 2 — Criar manualmente:**

1. **Administration → Media types → Create media type**
2. Preencha:
   - **Name:** Notreve WhatsApp
   - **Type:** Webhook
3. Na aba **Parameters**, adicione os parâmetros abaixo com seus respectivos valores:

   | Parâmetro | Valor |
   |---|---|
   | `api_url` | `https://sua-api.notreve.com.br` |
   | `api_token` | `SEU_TOKEN_AQUI` |
   | `phone` | `{ALERT.SENDTO}` |
   | `host` | `{HOST.NAME}` |
   | `ip` | `{HOST.IP}` |
   | `groups` | `{HOST.GROUPS}` |
   | `trigger` | `{TRIGGER.NAME}` |
   | `severity` | `{TRIGGER.SEVERITY}` |
   | `status` | `{TRIGGER.STATUS}` |
   | `value` | `{ITEM.VALUE}` |
   | `date` | `{DATE}` |
   | `time` | `{TIME}` |
   | `eventid` | `{EVENT.ID}` |
   | `duration` | `{EVENT.DURATION}` |
   | `user` | `{USER.FULLNAME}` |
   | `update_message` | `{EVENT.UPDATE.MESSAGE}` |

4. Na aba **Script**, cole o JavaScript abaixo substituindo a URL do webhook:

   ```js
   var params = JSON.parse(value);

   var req = new HttpRequest();
   req.addHeader('Content-Type: application/json');

   var webhookUrl = 'https://seuservidor.com/notreve-zabbix/webhook/';

   var payload = JSON.stringify({
       phone:          params.phone,
       status:         params.status,
       host:           params.host,
       ip:             params.ip,
       groups:         params.groups,
       trigger:        params.trigger,
       severity:       params.severity,
       value:          params.value,
       date:           params.date,
       time:           params.time,
       eventid:        params.eventid,
       duration:       params.duration,
       user:           params.user,
       update_message: params.update_message
   });

   var response = req.post(webhookUrl, payload);
   var statusCode = req.getStatus();

   if (statusCode !== 200) {
       throw 'Webhook returned HTTP ' + statusCode + ': ' + response;
   }

   return 'OK';
   ```

5. Clique em **Add**

### 3.6 Testar o Media Type no Zabbix

1. Na lista de Media Types, clique no botão **Test** ao lado de Notreve WhatsApp
2. Preencha `phone` com um número de teste e clique em **Test**
3. Verifique se a mensagem chegou no WhatsApp e o log não registrou erros

---

## Seção 4 — Configurar Usuário no Zabbix

Esta seção é **igual para os dois métodos**.

### 4.1 Adicionar Media ao usuário

1. **Administration → Users** → selecione o usuário que receberá os alertas
2. Aba **Media** → clique em **Add**
3. Preencha:
   - **Type:** Notreve WhatsApp
   - **Send to:** número WhatsApp (ex: `5511999999999`) ou JID de grupo (ex: `120363312246943103@g.us`)
   - **When active:** período de recebimento (ex: `1-7,00:00-24:00` para 24/7)
   - **Use if severity:** marque as severidades que deseja receber (ex: Warning, Average, High, Critical)
4. Clique em **Add** e depois **Update**

> Para enviar para um grupo de WhatsApp, consulte a [Seção 8](#seção-8--envio-para-grupos-de-whatsapp).

---

## Seção 5 — Configurar Action — Alertas e Recovery

### 5.1 Criar Action de alerta

1. Navegue para:
   - Zabbix 5.x: **Configuration → Actions → Trigger actions**
   - Zabbix 6.x+: **Alerts → Actions → Trigger actions**
2. Clique em **Create action**
3. Aba **Action**:
   - **Name:** Notreve WhatsApp — Alertas
   - **Conditions:** adicione `Trigger severity >= Warning` (ajuste conforme necessidade)
4. Aba **Operations** → **Add**:
   - **Operation type:** Send message
   - **Send to users:** selecione o(s) usuário(s) configurado(s)
   - **Send only to:** Notreve WhatsApp
5. Aba **Recovery operations** → **Add** com a mesma configuração — para receber mensagem quando o problema for resolvido
6. Clique em **Add** e depois **Update**

### 5.2 Configurar mensagens personalizadas (opcional)

Se quiser customizar o corpo das mensagens para cada tipo de evento:

- **Aba Operations → Message** para PROBLEM
- **Aba Recovery operations → Message** para OK/Recovery
- Use as macros Zabbix: `{HOST.NAME}`, `{TRIGGER.NAME}`, `{TRIGGER.SEVERITY}`, `{ITEM.VALUE}`, `{DATE}`, `{TIME}`, `{EVENT.ID}`, `{EVENT.DURATION}`

> O plugin já formata automaticamente as mensagens com emojis e layout padronizado. Customizar o corpo é opcional.

---

## Seção 6 — Configurar Action — ACK e Updates

### 6.1 Criar Action de atualização de evento

1. Navegue para:
   - Zabbix 5.x: **Configuration → Actions → Event update actions**
   - Zabbix 6.x+: **Alerts → Actions → Event update actions**
2. Clique em **Create action**
3. **Name:** Notreve WhatsApp — ACK e Updates
4. Aba **Operations** → **Add**:
   - **Operation type:** Send message
   - **Send to users:** usuário(s) desejado(s)
   - **Send only to:** Notreve WhatsApp
5. Clique em **Add** e **Update**

O Zabbix enviará automaticamente uma notificação quando:
- Um usuário clicar em **Acknowledge** no evento
- Um comentário for adicionado ao evento
- O status do evento for alterado manualmente

---

## Seção 7 — Teste completo

### 7.1 Criar host e item de teste

No painel do Zabbix:

```
1. Configuration → Hosts → Create host
   - Host name: test-notreve-whatsapp
   - Groups: selecione um grupo existente
   - Interfaces: adicione IP 127.0.0.1 (tipo Agent)

2. Aba Items → Add:
   - Name: Teste CPU
   - Type: Zabbix trapper
   - Key: test.cpu
   - Type of information: Numeric (float)
   - Clique em Add

3. Aba Triggers → Add:
   - Name: CPU alta no host de teste
   - Expression: last(/test-notreve-whatsapp/test.cpu) > 50
   - Severity: High
   - Clique em Add
```

### 7.2 Disparar o alerta

```bash
# Enviar valor acima do threshold (dispara PROBLEM)
zabbix_sender -z localhost -s "test-notreve-whatsapp" -k test.cpu -o 90

# Aguardar ~30 segundos e verificar o WhatsApp
# Acompanhar em tempo real:
tail -f /var/log/zabbix/notreve_whatsapp.log
```

### 7.3 Verificar o recovery

```bash
# Enviar valor abaixo do threshold (dispara OK/Recovery)
zabbix_sender -z localhost -s "test-notreve-whatsapp" -k test.cpu -o 10
```

### 7.4 Testar o ACK

1. No painel Zabbix: **Monitoring → Problems**
2. Localize o evento de teste
3. Clique em **Ack** e adicione um comentário
4. Verifique se a mensagem de acknowledge chegou no WhatsApp

---

## Seção 8 — Envio para Grupos de WhatsApp

### 8.1 Obter o JID do grupo

```bash
# Liste os grupos disponíveis na sua conta Notreve
curl -s -H "token: SEU_TOKEN" https://sua-api.notreve.com.br/group/list
```

O JID do grupo tem o formato: `120363312246943103@g.us`

### 8.2 Configurar o usuário no Zabbix

1. **Administration → Users** → selecione ou crie um usuário (ex: `noc-grupo`)
2. Aba **Media** → **Add**:
   - **Type:** Notreve WhatsApp
   - **Send to:** cole o JID do grupo (ex: `120363312246943103@g.us`)
   - **When active:** `1-7,00:00-24:00`
   - **Use if severity:** marque as severidades desejadas
3. Clique em **Add** e **Update**
4. Inclua este usuário nas Actions criadas nas Seções 5 e 6

### 8.3 Formato compacto para grupos

O plugin detecta automaticamente o `@g.us` e envia a mensagem no formato compacto, adequado para grupos com alto volume de alertas:

```
🔴 [ZABBIX] web-server-01
CPU usage is too high → 94.3% (High)
18/06/2026 14:32 | Evento #48291
```

> Grupos não passam pela validação de WhatsApp nem pela lógica de nono dígito — o JID é usado diretamente.

---

## Seção 9 — Ativar Gráfico Zabbix (opcional)

O plugin pode buscar automaticamente o gráfico do item e enviá-lo como imagem no WhatsApp no momento do alerta.

### 9.1 Habilitar no config.php

```php
'send_graph_image' => true,
'zabbix_url'       => 'https://zabbix.suaempresa.com',
'zabbix_user'      => 'Admin',
'zabbix_password'  => 'sua-senha-zabbix',
'graph_width'      => 900,
'graph_height'     => 300,
'graph_period'     => 3600,  // exibe os últimos 60 minutos no gráfico
```

### 9.2 Como o plugin busca o gráfico

1. Autentica na API JSON-RPC do Zabbix (`POST /api_jsonrpc.php → user.login`)
2. Localiza o host pelo nome (`host.get`)
3. Busca o gráfico associado ao trigger (`graph.get`)
4. Baixa a imagem PNG (`GET /chart2.php?graphid=X&width=900&height=300&period=3600`)
5. Envia via `/chat/send/image` com caption formatada
6. **Fallback automático:** se qualquer etapa falhar, envia como texto sem interromper o alerta

### 9.3 Requisitos para o gráfico

- O usuário `zabbix_user` precisa ter permissão de leitura nos hosts monitorados
- O servidor que executa o plugin deve alcançar o frontend Zabbix via HTTP/HTTPS
- O item monitorado deve ter pelo menos um gráfico criado no Zabbix

---

## Seção 10 — Solução de Problemas

### Verificar o log de envios

```bash
# Método A (AlertScript)
tail -100 /var/log/zabbix/notreve_whatsapp.log

# Método B (Webhook)
tail -100 /var/log/notreve_whatsapp.log
```

### Verificar a sessão WhatsApp

```bash
curl -s -H "token: SEU_TOKEN" https://sua-api.notreve.com.br/session/status
# Esperado: {"code":200,"data":{"Connected":true,"LoggedIn":true},"success":true}
```

### Verificar se o script tem permissão (Método A)

```bash
ls -la /usr/lib/zabbix/alertscripts/notreve_whatsapp.php
# Deve exibir: -rwxr-xr-x 1 zabbix zabbix ...

# Verificar PHP disponível
php -r "echo phpversion();"
```

### Verificar se o endpoint responde (Método B)

```bash
curl -s -o /dev/null -w "%{http_code}" \
  -X POST https://seuservidor.com/notreve-zabbix/webhook/ \
  -H "Content-Type: application/json" \
  -d '{"phone":"5511999999999","status":"PROBLEM","host":"test","trigger":"test","severity":"High","value":"1","date":"01/01/2026","time":"00:00","eventid":"1"}'
# Deve retornar: 200
```

### Tabela de problemas comuns

| Sintoma | Causa provável | Solução |
|---|---|---|
| `config.php not found` | Caminho incorreto | Verifique `$pluginDir` no script |
| `api_url is required` | config.php vazio ou inválido | Preencha `api_url` e `api_token` |
| `Phone has no WhatsApp` | Número sem conta WA | Verifique o número ou desative `validate_whatsapp` |
| `WhatsApp session not active` | Sessão desconectada | Reconecte no painel da Notreve |
| `cURL error` | Sem acesso à API Notreve | Verifique firewall e URL |
| Exit code 1 (Método A) | Qualquer falha no script | Verifique o log para detalhes |
| HTTP 500 (Método B) | Erro no webhook PHP | Verifique o log e permissões do PHP |
| HTTP 403 (Método B) | `.htaccess` bloqueando | Verifique configuração do Apache/Nginx |
| Permissão negada no log | Diretório sem permissão | `chown zabbix /var/log/zabbix` ou `chown www-data /var/log` |
| Zabbix não executa o script | Arquivo sem `chmod 755` | `chmod 755 notreve_whatsapp.php` |
| Mensagem não chega no grupo | JID incorreto | Verifique via `GET /group/list` na API Notreve |

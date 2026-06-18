# Notreve WhatsApp para Zabbix

O **Notreve WhatsApp para Zabbix** é um plugin desenvolvido para integrar o envio de alertas automáticos via WhatsApp diretamente ao Zabbix, mantendo sua equipe informada em cada evento de monitoramento — de problemas críticos a recoveries, acknowledges e atualizações.

Com ele, você configura dois métodos de integração (AlertScript ou Webhook), suporte a grupos de NOC, envio automático de gráficos do Zabbix e acompanha tudo em tempo real pelo log de envios.

---

## ⚙️ Funcionalidades

**Notificações automáticas por evento**
- Problema detectado (PROBLEM) com emoji e severidade colorida
- Problema resolvido (OK/Recovery) com duração do incidente
- Alerta reconhecido (Acknowledged) com nome do responsável e mensagem
- Atualização de evento (Update/comentário) com contexto completo
- Suporte a números individuais e grupos de WhatsApp (JID `@g.us`)

**Formatação inteligente**
- Emojis por severidade: ⚪ Not classified · 🔵 Information · 🟡 Warning · 🟠 Average · 🔴 High · ⛔ Critical
- Mensagem compacta automática para grupos de NOC
- Envio de gráfico PNG do Zabbix como imagem com caption (opcional)
- Fallback automático para texto se o gráfico falhar

**Recursos de integração**
- **Método A — AlertScript:** script PHP executado diretamente pelo Zabbix (compatível com Zabbix 2.x+)
- **Método B — Webhook:** endpoint HTTP chamado pelo Zabbix via Media Type (Zabbix 5.0+)
- Templates YAML e XML prontos para importar no Zabbix 5.x, 6.x e 7.x
- Validação de número WhatsApp com cache em arquivo e fallback do nono dígito brasileiro
- Log completo em arquivo com níveis INFO, WARNING e ERROR

---

## 🧩 Requisitos

- Zabbix 5.0 ou superior (recomendado 6.x+)
- PHP 7.4 ou superior (no servidor Zabbix, para Método A)
- Extensão PHP: cURL
- Acesso ao painel de administração do Zabbix
- Conta na **Notreve WhatsApp API** — veja abaixo

---

## 📡 API Notreve WhatsApp

Este plugin é **gratuito e de código aberto**. Para utilizá-lo, é necessário contratar a **Notreve WhatsApp API** junto à Notreve Tecnologia LTDA.

A API é o serviço responsável pelo envio efetivo das mensagens WhatsApp. Sem ela, o plugin não envia mensagens.

Contrate e saiba mais: **[notreve.com.br](https://notreve.com.br)**

---

## 📦 Instalação

1. Copie `alertscript/notreve_whatsapp.php` para `/usr/lib/zabbix/alertscripts/` e dê permissão `chmod 755`
2. Copie `config.example.php` para `config.php` e preencha `api_url` e `api_token`
3. Importe o template em **Administration → Media types → Import** (YAML para 6.x, XML para 5.x)
4. Configure o usuário em **Administration → Users → Media → Add** com o número WhatsApp no campo "Send to"
5. Crie uma Action em **Configuration → Actions → Trigger actions** apontando para o Media Type importado

---

## 📄 Guia completo de configuração

Consulte o arquivo [ZABBIX-SETUP.md](ZABBIX-SETUP.md) para o manual detalhado com configuração de Actions, envio para grupos, ativação de gráficos e solução de problemas.

---

## 📄 Histórico de versões

Confira todas as mudanças no arquivo [CHANGELOG.md](CHANGELOG.md)

---

## 📄 Licença

Este plugin é gratuito e de código aberto. A redistribuição é permitida desde que mantida a atribuição de autoria.

A utilização requer a contratação da **Notreve WhatsApp API** junto à Notreve Tecnologia LTDA.

© 2025 [Notreve Tecnologia LTDA](https://notreve.com.br) — Todos os direitos reservados.

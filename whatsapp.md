# Integração WhatsApp (Evolution API v2 / Baileys)

Documentação técnica e operacional da integração de notificações automáticas via WhatsApp no sistema **Empório & Adega Express** (Laravel 11 + MariaDB Multi-Loja).

---

## 1. Arquitetura Geral

- **Zero pacotes Composer externos:** o Laravel comunica-se com a **Evolution API v2** (motor Baileys em Docker) usando exclusivamente `Illuminate\Support\Facades\Http` com o header `apikey`.
- **Processamento 100% assíncrono:** todas as mensagens entram na fila dedicada `whatsapp` (`QUEUE_CONNECTION=database`) somente após o commit da transação (`->afterCommit()`).
- **Rate Limiting anti-banimento:** 1 envio a cada **2 segundos por instância** via `RateLimiter::for('whatsapp')` (compatível com `CACHE_STORE=database`).
- **Circuit Breaker (30s) + Contingência (5 min):** se a instância desconectar (ex.: queda de protocolo da Meta), o Job alerta o administrador na 1ª tentativa e retém o envio (`release(300)`) por até 2 horas (`$tries = 24`) aguardando reconexão.
- **Resolução do 9º dígito brasileiro:** consulta `/chat/whatsappNumbers/{instance}` com variantes com/sem 9º dígito, envia apenas os dígitos limpos confirmados pela Meta (ex.: `559281614980`) e faz cache por **30 dias** apenas quando `exists === true`.
- **Pronto para Multi-Loja:** o serviço suporta `forInstance(string $instance)` e as mensagens já exibem o nome da loja do pedido (`$pedido->loja->col_nome_loja`), o link de rastreio (`ped_token_rastreio`) e o nome/placa do motoboy vinculado no Delivery.

---

## 2. Arquivos Envolvidos no Projeto

| Arquivo | Responsabilidade |
|---|---|
| `config/services.php` | Bloco `services.whatsapp` (`enabled`, `url`, `key`, `instance`, `timeout`, `alert_webhook_url`, `alert_email`) |
| `app/Services/WhatsAppService.php` | Cliente HTTP Evolution API v2 (`isEnabled`, `forInstance`, `isConnected`, `resolveBrazilianJid`, `sendText`, `notificarAlerta`) |
| `app/Jobs/NotificarStatusPedidoWhatsAppJob.php` | Job na fila `whatsapp`, Rate-Limit, deduplicação 45s, contingência `release(300)` e formatação das mensagens |
| `app/Observers/PedidoObserver.php` | Dispara notificações em `created` (`novo`), mudanças de `ped_status` e confirmação de pagamento `ped_status_pagamento = 'pago'` |
| `app/Providers/AppServiceProvider.php` | Registra `PedidoObserver` e `RateLimiter::for('whatsapp')` (`Limit::perSecond(1, 2)`) |
| `routes/console.php` | Comando `whatsapp:check-connection` agendado `*/5 * * * *` para alertar quedas (`true -> false`) e reconexões (`false -> true`) |
| `deploy/whatsapp/local/docker-compose.yml` | Ambiente local (`127.0.0.1:8080`, Evolution API v2.2.3 + PostgreSQL 16 + Redis 7 dedicados) |
| `deploy/whatsapp/producao/docker-compose.yml` | Produção VPS Hostinger (`evolution_api` na rede externa `docker-flex_flex-network`) |
| `deploy/whatsapp/producao/supervisor-whatsapp.conf` | Worker persistente do Supervisor para a fila `whatsapp,default` |

---

## 3. Eventos Disparados Automaticamente (`pedidos`)

| Evento | Gatilho no Model `Pedido` | Destaque na Mensagem |
|---|---|---|
| `novo` | Criação do pedido (`created`) | Recibo completo: nome da loja, `#ped_codigo`, **lista de produtos (variação, temperatura, adicionais e obs.)**, subtotal, cupom/desconto, entrega/retirada, total, forma de pagamento/troco, endereço, previsão de tempo e link de rastreio |
| `pix_copia_cola` | Agendado automaticamente (+3s) após o `novo` quando Pix pendente | Envia uma **2ª mensagem contendo somente o código Pix Copia e Cola puro** (facilita copiar com 1 toque no celular; cancelado automaticamente se o Pix já tiver sido pago antes do disparo) |
| `pagamento_aprovado` | `ped_status_pagamento` alterado para `pago` (sem conclusão simultânea) | Confirmação de pagamento Pix e link de acompanhamento |
| `preparo` | `ped_status` alterado para `preparo` | Pedido em preparo pela equipe da loja |
| `entrega` | `ped_status` alterado para `entrega` | Diferencia **Delivery** (com nome/placa do motoboy, se vinculado) de **Retirada no balcão** |
| `concluido` | `ped_status` alterado para `concluido` | Agradecimento pela preferência (sem duplicar mensagem de pagamento em dinheiro/cartão) |
| `cancelado` | `ped_status` alterado para `cancelado` | Informa o cancelamento e inclui `ped_motivo_cancelamento` quando preenchido |

---

## 4. Configuração `.env`

### Ambiente Local (Windows / Localhost)
```env
QUEUE_CONNECTION=database
CACHE_STORE=database

WHATSAPP_ENABLED=true
WHATSAPP_URL=http://127.0.0.1:8080
WHATSAPP_KEY=SUA_CHAVE_AQUI
WHATSAPP_INSTANCE=pedidos_dev
WHATSAPP_ALERT_WEBHOOK_URL=
WHATSAPP_ALERT_EMAIL=
```

> **Atenção:** nunca coloque links em formato Markdown (como `[http://...](http://...)`) no `.env`. Sempre use a URL pura (`http://127.0.0.1:8080` localmente ou `http://evolution_api:8080` na VPS).

### Ambiente de Produção (VPS Hostinger — container `flex-php8`)
```env
QUEUE_CONNECTION=database
CACHE_STORE=database

WHATSAPP_ENABLED=true
WHATSAPP_URL=http://evolution_api:8080
WHATSAPP_KEY=SUA_CHAVE_FORTE_DE_PRODUCAO
WHATSAPP_INSTANCE=pedidos_prod
WHATSAPP_ALERT_WEBHOOK_URL=https://discord.com/api/webhooks/...
WHATSAPP_ALERT_EMAIL=admin@seudominio.com.br
```

---

## 5. Comandos Úteis de Operação & Testes

### Rodar o worker da fila localmente
```powershell
php artisan queue:work --queue=whatsapp,default
```
> **Importante:** sempre que alterar o `.env` ou o código do `WhatsAppService` / `Job`, reinicie o `queue:work` (`Ctrl+C` e execute novamente), pois workers mantêm a configuração antiga em memória.

### Verificar saúde da instância WhatsApp manualmente
```powershell
php artisan whatsapp:check-connection
```

### Limpar caches e fila `whatsapp` (útil após testes)
```powershell
php artisan config:clear
php artisan cache:clear
php artisan queue:clear --queue=whatsapp
```

### Teste direto na Evolution API (PowerShell)
```powershell
curl.exe -X POST "http://127.0.0.1:8080/message/sendText/pedidos_dev" `
  -H "apikey: SUA_CHAVE_AQUI" `
  -H "Content-Type: application/json" `
  -d "{\"number\": \"559281614980\", \"text\": \"Teste direto Evolution API\"}"
```

### Produção (VPS Hostinger — `/var/www/suaempresa` no container `flex-php8`)
- **Worker 24/7 (`systemd` — `suaempresa-worker.service`):**
  ```bash
  sudo systemctl status suaempresa-worker
  sudo systemctl restart suaempresa-worker
  sudo journalctl -u suaempresa-worker -f
  ```
- **Monitorar tamanho da fila e saúde da conexão:**
  ```bash
  docker exec -w /var/www/suaempresa flex-php8 php artisan queue:monitor whatsapp,default
  docker exec -w /var/www/suaempresa flex-php8 php artisan whatsapp:check-connection
  ```
- **Scheduler (Cron no host da VPS):**
  ```cron
  * * * * * docker exec -w /var/www/suaempresa flex-php8 php artisan schedule:run >> /dev/null 2>&1
  ```

---

## 6. Diagnóstico Rápido (Troubleshooting)

1. **Mensagem não chega, mas `curl.exe` funciona:**
   - Verifique `storage/logs/laravel.log` para o erro exato.
   - Confirme se `WHATSAPP_ENABLED=true` e `WHATSAPP_URL=http://127.0.0.1:8080` (sem colchetes/espaços) no `.env`.
   - Rode `php artisan config:clear && php artisan cache:clear` e **reinicie** `php artisan queue:work --queue=whatsapp,default`.
2. **Erro de conexão após atualizar WhatsApp Web (Meta):**
   - Atualize `CONFIG_SESSION_PHONE_VERSION` no `docker-compose.yml` e recrie o container (`docker compose up -d --force-recreate evolution-api`).
3. **Verificando se há jobs travados ou falhos:**
   ```powershell
   php artisan queue:failed
   ```

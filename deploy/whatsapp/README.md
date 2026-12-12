# Deploy WhatsApp — Evolution API v2 (Baileys)

Estes arquivos preparam a infraestrutura isolada da **Evolution API v2** (com PostgreSQL + Redis leves dedicados) para as **Fases 1 (Localhost)** e **3 (VPS Hostinger `flex-php8`)**, sem interferir no `flex-mariadb` nem no `composer.json` do Laravel.

---

## Fase 1 — Ambiente Local (Testes em `127.0.0.1:8080`)

1. Copie `deploy/whatsapp/local/docker-compose.yml` para uma pasta **fora** do projeto Laravel (ex.: `../whatsapp-api/docker-compose.yml`) e suba os containers:
   ```bash
   docker compose up -d
   ```

2. Crie a instância `pedidos_dev` (enviando o header `apikey`):
   ```bash
   curl -X POST http://127.0.0.1:8080/instance/create \
     -H "Content-Type: application/json" \
     -H "apikey: sua_chave_local" \
     -d '{"instanceName":"pedidos_dev","integration":"WHATSAPP-BAILEYS","qrcode":true}'
   ```

3. Gere/leia o QR Code para parear o número de testes:
   ```bash
   curl -X GET http://127.0.0.1:8080/instance/connect/pedidos_dev \
     -H "apikey: sua_chave_local"
   ```

4. No `.env` local do Laravel, ative a integração:
   ```env
   QUEUE_CONNECTION=database
   WHATSAPP_ENABLED=true
   WHATSAPP_URL=http://127.0.0.1:8080
   WHATSAPP_KEY=sua_chave_local
   WHATSAPP_INSTANCE=pedidos_dev
   ```

5. Rode o worker dedicado da fila localmente:
   ```bash
   php artisan queue:work --queue=whatsapp,default
   ```

---

## Fase 3 — Produção na VPS Hostinger (`flex-php8` + rede `docker-flex_flex-network`)

1. Copie `deploy/whatsapp/producao/docker-compose.yml` para `/opt/whatsapp-api/docker-compose.yml` na VPS.
2. **Importante:** Troque `TROQUE_ESTA_SENHA_FORTE_POSTGRES` e `MinhaChaveSecretaSuperForte2026` por senhas fortes antes de subir.
3. Suba os containers:
   ```bash
   cd /opt/whatsapp-api
   docker compose up -d
   ```
4. Crie a instância `pedidos_prod` e pareie via QR Code:
   ```bash
   curl -X POST http://127.0.0.1:8080/instance/create \
     -H "Content-Type: application/json" \
     -H "apikey: MinhaChaveSecretaSuperForte2026" \
     -d '{"instanceName":"pedidos_prod","integration":"WHATSAPP-BAILEYS","qrcode":true}'
   ```
5. Configure o `.env` de produção no Laravel (usando o hostname interno do container na rede Docker):
   ```env
   QUEUE_CONNECTION=database
   WHATSAPP_ENABLED=true
   WHATSAPP_URL=http://evolution_api:8080
   WHATSAPP_KEY=MinhaChaveSecretaSuperForte2026
   WHATSAPP_INSTANCE=pedidos_prod
   WHATSAPP_ALERT_WEBHOOK_URL=https://discord.com/api/webhooks/... # opcional
   WHATSAPP_ALERT_EMAIL=admin@seudominio.com.br                    # opcional
   ```
6. **Supervisor (worker persistente no container `flex-php8`):**
   - Copie `deploy/whatsapp/producao/supervisor-whatsapp.conf` para `/etc/supervisor/conf.d/laravel-whatsapp-worker.conf` (ajustando o caminho `/var/www/html` para o diretório real do seu projeto).
   - Recarregue o Supervisor:
     ```bash
     supervisorctl reread
     supervisorctl update
     supervisorctl start laravel-whatsapp-worker:*
     ```
7. **Cron (monitoramento proativo a cada 5 minutos):**
   ```cron
   * * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
   ```
   - Para testar manualmente o monitoramento:
     ```bash
     php artisan whatsapp:check-connection
     ```

---

## Dica Operacional (Protocolo WhatsApp Web / Meta)
Se a Meta atualizar a versão mínima do WhatsApp Web no futuro e o pareamento falhar, basta atualizar a variável `CONFIG_SESSION_PHONE_VERSION` no `docker-compose.yml` e recriar o container (`docker compose up -d --force-recreate evolution-api`).

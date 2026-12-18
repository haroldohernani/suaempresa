# Guia Completo Passo a Passo — Deploy na VPS Hostinger (`h3.app.br`)

Este guia foi escrito de forma **didática e autoexplicativa** para você subir o sistema **Empório & Adega Express (Multi-Loja + WhatsApp)** do seu computador local para a **VPS da Hostinger**, mesmo sendo iniciante em Linux/Docker.

---

## Visão Geral — Como tudo funciona na sua VPS

Pense na sua VPS como um prédio onde cada **container Docker** é uma sala especializada, todas conectadas pelo mesmo corredor interno chamado **`docker-flex_flex-network`**:

| Container | Papel na prática |
|---|---|
| `docker-flex-caddy-1` | **Porteiro HTTPS**: recebe quem acessa `https://h3.app.br`, cuida do cadeado SSL automático e encaminha para o PHP |
| `flex-php8` | **Motor do sistema (Laravel)**: executa o site, o KDS, a fila do WhatsApp e o agendador |
| `flex-mariadb` | **Banco de dados do sistema**: guarda lojas, produtos, clientes, pedidos, bairros, cupons, motoboys e usuários |
| `evolution_api` | **Servidor de WhatsApp (Baileys)**: dispara as mensagens automáticas dos pedidos |
| `evolution_postgres` | **Banco interno do WhatsApp**: guarda as sessões da Evolution API (totalmente isolado do seu `flex-mariadb`) |
| `evolution_redis` | **Cache interno do WhatsApp**: acelera a Evolution API |

> **Regra de ouro do Docker na VPS:**
> No seu computador local, o Laravel fala com o WhatsApp usando `http://127.0.0.1:8080`.
> **Na VPS**, dentro do container `flex-php8`, `127.0.0.1` aponta para o próprio container PHP! Por isso, em produção o Laravel usa os **nomes dos containers**:
> - Banco de dados: `DB_HOST=flex-mariadb`
> - WhatsApp: `WHATSAPP_URL=http://evolution_api:8080`

---

## Pré-requisito — Apontar o Domínio `h3.app.br` para a VPS

No painel de DNS do seu domínio (`h3.app.br`), garanta que existe um registro tipo **`A`**:
- **Nome / Host:** `@` (e opcionalmente `www`)
- **Valor / Aponta para:** IP público da sua VPS Hostinger
- **TTL:** padrão (ex.: 300 ou 3600)

> Se no futuro você quiser usar um subdomínio (ex.: `pedidos.h3.app.br`), basta criar o registro `A` com nome `pedidos` e trocar `h3.app.br` por `pedidos.h3.app.br` nos passos abaixo.

---

## Etapa 1 — Enviar o projeto do seu computador Windows para o GitHub

Seu repositório no GitHub é: **`https://github.com/haroldohernani/suaempresa`**
*(Recomendação de segurança: mantenha esse repositório como **Privado** no GitHub.)*

O arquivo `.gitignore` **já protege** seu `.env` (senhas locais), `/vendor`, `/node_modules` e `/public/build`, ou seja, eles **não** sobem para o GitHub.

1. Abra o **PowerShell** na pasta do projeto (`c:\Users\familia\Documents\sistemas\suaempresa`).
2. Inicialize o Git e conecte ao seu repositório GitHub (rode um bloco por vez):

```powershell
git init
git branch -M main
git remote add origin https://github.com/haroldohernani/suaempresa.git
```

3. Verifique o que será enviado (confirme que `.env` **NÃO** aparece na lista):

```powershell
git status
```

4. Crie o primeiro commit e envie para o GitHub:

```powershell
git add .
git commit -m "Versao inicial pronta para producao (Multi-Loja + WhatsApp)"
git push -u origin main
```

> **Dica:** Se o GitHub pedir login/senha no PowerShell, ele abrirá uma janela do navegador para autorizar (Git Credential Manager) ou pedirá um *Personal Access Token* (no GitHub: *Settings → Developer settings → Personal access tokens*).

---

## Etapa 2 — Conectar na VPS e baixar o projeto em `~/projetos/suaempresa`

1. No PowerShell do Windows, conecte na VPS via SSH (substitua `SEU_USUARIO` e `IP_DA_VPS`):

```bash
ssh SEU_USUARIO@IP_DA_VPS
```

2. Crie a pasta `~/projetos` (se ainda não existir) e baixe o código do GitHub:

```bash
mkdir -p ~/projetos
cd ~/projetos
git clone https://github.com/haroldohernani/suaempresa.git suaempresa
cd ~/projetos/suaempresa
```

3. **Passo importante — descobrir como `~/projetos/suaempresa` aparece dentro do `flex-php8`:**
   Execute este comando na VPS para ver qual pasta da VPS está mapeada para dentro do container `flex-php8`:

```bash
docker inspect -f '{{range .Mounts}}{{.Source}} -> {{.Destination}}{{"\n"}}{{end}}' flex-php8
```

   Você verá algo parecido com:
   `/home/usuario/projetos -> /var/www/html` (ou `/var/www`).
   - Se mostrar `.../projetos -> /var/www/html`, então dentro do container `flex-php8` o seu projeto fica em **`/var/www/suaempresa`**.
   - Se o caminho de destino for diferente (por exemplo `/var/www/suaempresa`), basta usar esse caminho no lugar de `/var/www/suaempresa` nos comandos abaixo!

---

## Etapa 3 — Criar o banco de dados no `flex-mariadb` e configurar o `.env`

### 3.1. Criar o banco `pedidosonline` no container `flex-mariadb`
Execute na VPS (vai pedir a senha `root` do seu `flex-mariadb`):

```bash
docker exec -it flex-mariadb mariadb -u root -p -e "CREATE DATABASE IF NOT EXISTS pedidosonline CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

*(Opcional mais seguro: você também pode criar um usuário exclusivo do banco para a aplicação em vez de usar `root`.)*

### 3.2. Criar e editar o arquivo `.env` de produção
Ainda dentro de `~/projetos/suaempresa`:

```bash
cp .env.example .env
nano .env
```

Deixe o `.env` da VPS seguindo este modelo (substituindo todas as senhas pelos valores reais fortes da sua VPS):

```env
APP_NAME="Empório & Adega Express"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=America/Sao_Paulo
APP_URL=https://h3.app.br

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=flex-mariadb
DB_PORT=3306
DB_DATABASE=pedidosonline
DB_USERNAME=root
DB_PASSWORD=COLOQUE_AQUI_A_SENHA_DO_FLEX_MARIADB

SESSION_DRIVER=database
SESSION_LIFETIME=480
SESSION_SECURE_COOKIE=true

FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=log

# Opcional: segredo para webhook Pix quando integrar banco real
PIX_WEBHOOK_SECRET=

# WhatsApp (Evolution API v2 via rede interna Docker)
WHATSAPP_ENABLED=true
WHATSAPP_URL=http://evolution_api:8080
WHATSAPP_KEY=TROQUE_POR_UMA_CHAVE_FORTE_IGUAL_AO_DOCKER_COMPOSE
WHATSAPP_INSTANCE=pedidos_prod
WHATSAPP_ALERT_WEBHOOK_URL=
WHATSAPP_ALERT_EMAIL=

VITE_APP_NAME="${APP_NAME}"
```

Para salvar no `nano`: pressione **`Ctrl + O`**, depois **`Enter`**, e para sair pressione **`Ctrl + X`**.

---

## Etapa 4 — Instalar dependências, compilar o Vite, criar tabelas e permissões

Execute os comandos abaixo na VPS (substitua `/var/www/suaempresa` caso o `docker inspect` da Etapa 2 tenha mostrado outro caminho interno):

### 4.1. Instalar pacotes PHP (Composer) e gerar a chave `APP_KEY`
```bash
docker exec -w /var/www/suaempresa flex-php8 composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
docker exec -w /var/www/suaempresa flex-php8 php artisan key:generate --force
```

### 4.2. Compilar o CSS e JavaScript (Vite)
Como a pasta `public/build` não sobe para o GitHub, geramos os arquivos otimizados direto na VPS:
- **Se sua VPS já tiver Node.js (`npm -v` funciona):**
  ```bash
  cd ~/projetos/suaempresa
  npm ci
  npm run build
  ```
- **Se sua VPS NÃO tiver Node.js instalado (usa um container temporário que apaga sozinho ao terminar):**
  ```bash
  docker run --rm -v ~/projetos/suaempresa:/app -w /app node:20-alpine sh -c "npm ci && npm run build"
  ```

### 4.3. Criar as tabelas no MariaDB, dados iniciais, link de imagens e permissões Linux
```bash
docker exec -w /var/www/suaempresa flex-php8 php artisan migrate --force
docker exec -w /var/www/suaempresa flex-php8 php artisan db:seed --force
docker exec -w /var/www/suaempresa flex-php8 php artisan storage:link
docker exec -w /var/www/suaempresa flex-php8 sh -c "chown -R www-data:www-data storage bootstrap/cache && chmod -R 775 storage bootstrap/cache"
docker exec -w /var/www/suaempresa flex-php8 php artisan optimize
```

> **Atenção:** o comando `php artisan db:seed --force` cria o usuário inicial `admin@emporioexpress.com.br` (`admin123`) e a loja inicial. **Assim que fizer o primeiro login em `https://h3.app.br/login`, vá em `Operação → Usuários & Permissões` e troque imediatamente a senha padrão do Administrador (e do Atendente)!**
> Em produção (`APP_ENV=production`), a tela `/login` já abre com e-mail e senha vazios por segurança.

---

## Etapa 5 — Configurar o domínio `h3.app.br` no Caddy (`docker-flex-caddy-1`)

Abra o arquivo `Caddyfile` usado pelo seu container `docker-flex-caddy-1` e adicione o bloco abaixo apontando para a pasta **`public`** do Laravel (ajuste `/var/www/suaempresa/public` se o mapeamento interno do seu Caddy/PHP usar outro prefixo):

```caddy
h3.app.br {
    root * /var/www/suaempresa/public
    encode gzip zstd

    php_fastcgi flex-php8:9000
    file_server

    @blocked {
        path /.env* /.git* /storage/*.key
    }
    respond @blocked 404
}
```

Depois recarregue o Caddy **sem derrubar** outros sites que já rodam na VPS:

```bash
docker exec docker-flex-caddy-1 caddy reload --config /etc/caddy/Caddyfile
```

Teste no navegador: acesse **`https://h3.app.br`**. O Caddy gera o certificado SSL (cadeado HTTPS) automaticamente em poucos segundos!

> **Por que HTTPS funciona sem erro de login/CSRF?**
> Já ativamos `$middleware->trustProxies(at: '*')` em `bootstrap/app.php` para que o Laravel reconheça automaticamente que está atrás do Caddy em HTTPS.

---

## Etapa 6 — Subir o servidor de WhatsApp em produção com `docker compose up -d`

Seu projeto já possui os arquivos prontos em:
- `deploy/whatsapp/local/docker-compose.yml` → usado no seu computador local
- `deploy/whatsapp/producao/docker-compose.yml` → pronto para a VPS (já configurado na rede externa `docker-flex_flex-network`, com `evolution_api`, `evolution_postgres` e `evolution_redis`)

1. Copie o `docker-compose.yml` de produção para `/opt/whatsapp-api` na VPS:

```bash
sudo mkdir -p /opt/whatsapp-api
sudo cp ~/projetos/suaempresa/deploy/whatsapp/producao/docker-compose.yml /opt/whatsapp-api/docker-compose.yml
sudo nano /opt/whatsapp-api/docker-compose.yml
```

2. Dentro do arquivo `/opt/whatsapp-api/docker-compose.yml`, troque **antes de subir**:
   - `TROQUE_ESTA_SENHA_FORTE_POSTGRES` (nos 2 lugares: `POSTGRES_PASSWORD` e `DATABASE_CONNECTION_URI`) por uma senha forte para o Postgres interno da Evolution;
   - `MinhaChaveSecretaSuperForte2026` (`AUTHENTICATION_API_KEY`) pela **mesma chave exata** que você colocou em `WHATSAPP_KEY` no `.env` do Laravel!
   - Salve (`Ctrl + O`, `Enter`, `Ctrl + X`).

3. Suba os containers do WhatsApp usando **`docker compose up -d`** (sem "r", lendo o `docker-compose.yml` e ligando `evolution_api`, `evolution_postgres` e `evolution_redis`):

```bash
cd /opt/whatsapp-api
docker compose up -d
```

4. Confira se os 3 containers do WhatsApp estão de pé:

```bash
docker compose ps
```

5. Crie a instância **`pedidos_prod`** enviando sua chave no header `apikey`:

```bash
curl -X POST http://127.0.0.1:8080/instance/create \
  -H "Content-Type: application/json" \
  -H "apikey: SUA_WHATSAPP_KEY_FORTE" \
  -d '{"instanceName":"pedidos_prod","integration":"WHATSAPP-BAILEYS","qrcode":true}'
```

6. Solicite o QR Code para parear o chip oficial da loja:

```bash
curl -X GET http://127.0.0.1:8080/instance/connect/pedidos_prod \
  -H "apikey: SUA_WHATSAPP_KEY_FORTE"
```

   *(A resposta traz o campo `base64` da imagem do QR Code — você pode colar esse `data:image/png;base64,...` no navegador para escanear com o WhatsApp do celular em "Aparelhos conectados".)*

7. Teste a comunicação **de dentro do container `flex-php8`** até o `evolution_api`:

```bash
docker exec -w /var/www/suaempresa flex-php8 php artisan whatsapp:check-connection
```

   Resultado esperado:
   **`Instância 'pedidos_prod': CONECTADA`**

---

## Etapa 7 — Manter a Fila 24h, Monitoramento (5 min) e Backup Diário

### 7.1. Fila do WhatsApp 24h (`queue:work`)
Para que as mensagens dos pedidos sejam enviadas automaticamente 24h por dia, o worker precisa ficar sempre rodando:

- **Opção 1 (Supervisor dentro do `flex-php8` — se tiver Supervisor instalado):**
  Use o arquivo pronto em `deploy/whatsapp/producao/supervisor-whatsapp.conf` (ajustando o caminho do projeto) em `/etc/supervisor/conf.d/laravel-whatsapp-worker.conf` e rode:
  ```bash
  docker exec flex-php8 supervisorctl reread
  docker exec flex-php8 supervisorctl update
  docker exec flex-php8 supervisorctl start laravel-whatsapp-worker:*
  ```

- **Opção 2 (Serviço `systemd` no host da VPS — mais simples e sobrevive a reinícios da VPS!):**
  Crie o serviço na VPS:
  ```bash
  sudo nano /etc/systemd/system/suaempresa-worker.service
  ```
  Cole o conteúdo abaixo (ajuste `/var/www/suaempresa` se necessário):
  ```ini
  [Unit]
  Description=Laravel Queue Worker (WhatsApp) — suaempresa
  After=docker.service
  Requires=docker.service

  [Service]
  Type=simple
  User=root
  Restart=always
  RestartSec=5
  ExecStart=/usr/bin/docker exec -w /var/www/suaempresa flex-php8 php artisan queue:work --queue=whatsapp,default --sleep=3 --tries=24 --max-time=3600
  ExecStop=/usr/bin/docker exec -w /var/www/suaempresa flex-php8 php artisan queue:restart

  [Install]
  WantedBy=multi-user.target
  ```
  Ative e inicie o serviço:
  ```bash
  sudo systemctl daemon-reload
  sudo systemctl enable --now suaempresa-worker
  sudo systemctl status suaempresa-worker
  ```

### 7.2. Agendador (Monitoramento a cada 5 min) + Backup Diário Automático do Banco
Abra o agendador (`crontab`) da VPS:

```bash
crontab -e
```

Adicione estas 2 linhas no final (ajuste `/var/www/suaempresa` e a senha do MariaDB):

```cron
# 1. Scheduler do Laravel (verifica conexão do WhatsApp a cada 5 minutos)
* * * * * docker exec -w /var/www/suaempresa flex-php8 php artisan schedule:run >> /dev/null 2>&1

# 2. Backup diário do banco pedidosonline às 03:00 (mantém últimos 7 dias)
0 3 * * * mkdir -p ~/backups && docker exec flex-mariadb mariadb-dump -u root -p'SENHA_MARIADB' pedidosonline | gzip > ~/backups/pedidosonline_$(date +\%F).sql.gz && find ~/backups -name "pedidosonline_*.sql.gz" -mtime +7 -delete
```

---

## Etapa 8 — Como atualizar o sistema no futuro (Deploy em 1 comando!)

Já criamos o script pronto **[deploy/deploy.sh](deploy/deploy.sh)** dentro do projeto!
Sempre que você fizer uma nova alteração ou melhoria aqui no seu computador:

1. **No seu computador Windows (PowerShell):**
   ```powershell
   git add .
   git commit -m "Descricao da melhoria"
   git push origin main
   ```

2. **Na VPS Hostinger (SSH):**
   ```bash
   cd ~/projetos/suaempresa
   bash deploy/deploy.sh
   ```

   **O que o `deploy/deploy.sh` faz automaticamente para você (sem apagar nenhum pedido ou dado):**
   1. `git pull origin main` (baixa suas novidades do GitHub)
   2. `composer install --no-dev --optimize-autoloader` (atualiza dependências PHP)
   3. Compila CSS/JS do Vite (`npm ci && npm run build`, usando `node:20-alpine` automaticamente se a VPS não tiver Node)
   4. `php artisan migrate --force` (aplica novas migrations sem perder dados)
   5. Garante `storage:link` e permissões corretas em `storage` e `bootstrap/cache`
   6. `php artisan optimize:clear && php artisan optimize` (atualiza caches)
   7. `php artisan queue:restart` (reinicia o worker do WhatsApp com o código novo!)

   *(Se o caminho interno no `flex-php8` for diferente de `/var/www/suaempresa`, rode assim:)*
   ```bash
   CONTAINER_APP_DIR=/caminho/interno/suaempresa bash deploy/deploy.sh
   ```

---

## Checklist Final Pós-Deploy

- [ ] `https://h3.app.br` abre com cadeado HTTPS e cardápio estilizado (CSS/JS carregando)
- [ ] `https://h3.app.br/login` abre com campos **vazios** (sem senha pré-preenchida)
- [ ] Senha padrão do Administrador (`admin123`) e do Atendente (`atendente123`) alteradas em **Operação → Usuários**
- [ ] Upload de foto/logo testado (confirma `storage:link` e permissões `www-data`)
- [ ] `whatsapp:check-connection` retorna **`Instância 'pedidos_prod': CONECTADA`**
- [ ] Pedido de teste feito em `https://h3.app.br`: aparece no KDS com **Som Ativo** e dispara a mensagem completa (com itens + 2ª mensagem Pix Copia e Cola) no WhatsApp
- [ ] **Lembrete futuro (Pix Real):** o botão *"Simular Confirmação Pix (Webhook Demo)"* foi mantido na tela de acompanhamento conforme sua orientação; assim que integrar o webhook oficial do seu banco/PSP, recomenda-se desativar esse botão demo e configurar `PIX_WEBHOOK_SECRET` no `.env`.

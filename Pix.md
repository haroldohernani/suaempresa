# Guia Passo a Passo — Pagamento Pix Automático via Asaas (`suaempresa.h3.app.br`)

Este guia explica de forma **didática e completa** como configurar o pagamento via **Pix oficial do Asaas (API v3)** no sistema, gerando **QR Code + Pix Copia e Cola** logo após o cliente finalizar o pedido — **sem exigir CPF no checkout** — com **baixa automática no KDS e disparo imediato de WhatsApp ("Pagamento confirmado!")** assim que o cliente paga.

---

## 1. Como funciona a arquitetura implementada

- **Sem pedir CPF:** usa o endpoint oficial `POST /v3/pix/qrCodes/static` com `allowsMultiplePayments: false` (uso único), valor exato do pedido e expiração automática (padrão: 30 minutos).
- **Fluxo completo do pedido:**
  1. Cliente finaliza o pedido escolhendo **Pix**.
  2. O `AsaasPixService` chama a API do Asaas e recebe o `payload` (Pix Copia e Cola) e o `id` (salvo em `ped_pix_txid`).
  3. O cliente vê imediatamente o **QR Code + botão "Copiar código Pix"** na tela de acompanhamento **E** recebe a **2ª mensagem no WhatsApp** somente com o código Pix Copia e Cola puro.
  4. Assim que o cliente paga no aplicativo do banco, o **Asaas chama automaticamente** `POST https://suaempresa.h3.app.br/api/webhooks/asaas`.
  5. O Laravel valida o token `asaas-access-token`, marca o pedido como **Pago** no banco e no KDS em tempo real e dispara o WhatsApp **"✅ Pagamento confirmado!"**.
  6. **Rede de segurança (Reconciliação Automática + Botão KDS):** mesmo que um Webhook falhe por instabilidade temporária de rede, o comando agendado `pix:reconciliar-asaas` roda a cada **1 minuto** no Scheduler consultando a API do Asaas (`GET /v3/payments`) para pedidos Pix pendentes das últimas 2 horas, e o operador também tem o botão **"Verificar Pix"** direto no card do KDS.
- **Troca segura por `.env`:**
  - `PIX_DRIVER=brcode` → usa o gerador local (modo demonstração/offline).
  - `PIX_DRIVER=asaas` + `ASAAS_ENV=sandbox` → usa o ambiente de **testes grátis** do Asaas (sem dinheiro real).
  - `PIX_DRIVER=asaas` + `ASAAS_ENV=production` → usa **dinheiro real** na sua conta Asaas (e oculta automaticamente o botão *"Simular Confirmação Pix (Webhook Demo)"* na tela do cliente).

---

## 2. O que você precisa pegar no painel do Asaas (Checklist)

Antes de editar o `.env`, tenha em mãos estes **3 itens** do painel do Asaas:

| Item | Onde encontrar no painel do Asaas | Variável no `.env` |
|---|---|---|
| **1. Chave de API (`access_token`)** | *Menu → Integrações → Chaves de API → Gerar nova chave de API* (começa com `$aact_...`) | `ASAAS_API_KEY` |
| **2. Chave Pix cadastrada no Asaas** | *Menu → Pix → Minhas Chaves* (crie ou copie uma **Chave Aleatória EVP** ou CNPJ/e-mail ativa dentro da sua conta Asaas) | `ASAAS_PIX_ADDRESS_KEY` |
| **3. Token Secreto do Webhook** | Uma senha forte que **você mesmo cria** (ex.: `AsaasWhk_H3_2026_SegredoForte!`) e coloca igual no Asaas e no `.env` | `ASAAS_WEBHOOK_TOKEN` |

> **ATENÇÃO — Pegadinha clássica do Asaas no Laravel:**
> A chave de API do Asaas começa com o símbolo **`$`** (exemplo: `$aact_YTU5YTE0...`).
> No arquivo `.env`, **SEMPRE coloque entre aspas simples (`'...'`)**, assim:
> ```env
> ASAAS_API_KEY='$aact_SUA_CHAVE_AQUI'
> ```
> Se você esquecer as aspas simples, o Laravel tenta ler `$aact_...` como uma variável vazia e o Asaas devolve erro `401 Unauthorized`!

---

## 3. Etapa 1 — Testar primeiro no Asaas Sandbox (Grátis, sem dinheiro real)

Recomendamos sempre testar 1 pedido completo no **Sandbox** antes de ativar em Produção:

1. Acesse o painel Sandbox do Asaas: **`https://sandbox.asaas.com`** (faça login com sua conta ou crie a conta Sandbox gratuita).
2. No Sandbox:
   - Vá em **Pix → Minhas Chaves** e crie uma **Chave Aleatória (EVP)** de teste; copie essa chave.
   - Vá em **Integrações → Chaves de API**, gere uma chave de API Sandbox (`$aact_...`) e copie.
3. No `.env` do seu ambiente (local ou VPS):
   ```env
   PIX_DRIVER=asaas
   ASAAS_ENV=sandbox
   ASAAS_API_KEY='$aact_SUA_CHAVE_SANDBOX_AQUI'
   ASAAS_PIX_ADDRESS_KEY=cole-aqui-a-chave-pix-evp-do-sandbox
   ASAAS_WEBHOOK_TOKEN=CrieUmTokenForteParaWebhook2026
   ASAAS_PIX_EXPIRATION_SECONDS=1800
   ```
4. Limpe o cache de configuração:
   - Local: `php artisan config:clear`
   - VPS: `docker exec -w /var/www/suaempresa flex-php8 php artisan optimize:clear`
5. Faça um pedido de teste escolhendo **Pix**:
   - Na tela de acompanhamento deve aparecer **"Pix Automático (Asaas)"**, o QR Code e o código Copia e Cola oficial gerado pela API Sandbox.
   - No WhatsApp, a 2ª mensagem enviará exatamente o código Copia e Cola do Asaas!

### 3.1. Como simular o pagamento e a baixa automática no Sandbox (Passo a Passo)

> **Importante entender a diferença entre testar no seu PC (`localhost`) vs testar na VPS (`https://suaempresa.h3.app.br`):**
> - No seu **PC local**, o seu Laravel gera o QR Code **real** na API do Asaas Sandbox (`api-sandbox.asaas.com`), mas o servidor do Asaas na internet **não consegue acessar `http://localhost:8000`** para entregar o Webhook sozinho.
> - Na **VPS (`https://suaempresa.h3.app.br`)**, o Asaas consegue chamar `https://suaempresa.h3.app.br/api/webhooks/asaas` automaticamente!

#### Passo A — Gerar o pedido com QR Code real do Asaas Sandbox
1. Abra a loja no navegador (`http://localhost:8000` ou `https://suaempresa.h3.app.br`).
2. Adicione 1 produto ao carrinho, preencha os dados do cliente, escolha **Pagamento via Pix** e clique em **Finalizar Pedido**.
3. Na tela de acompanhamento do pedido:
   - Anote o **código do pedido** (ex.: `PED-20261217-XXXXXX`);
   - Copie o **código Pix Copia e Cola** exibido na tela (ou na 2ª mensagem do WhatsApp).

#### Passo B — Simular o pagamento no Sandbox do Asaas (opcional via API ou painel)
No ambiente **Sandbox**, o Asaas disponibiliza o endpoint de pagamento de QR Code Pix (`POST /v3/pix/qrCodes/pay`) ou você pode testar diretamente o Webhook:

**Opção 1 — Testar a baixa automática chamando o endpoint real de Webhook do sistema (funciona no PC local e na VPS):**
- Substitua `SEU_TOKEN_WEBHOOK_SANDBOX`, `CODIGO_DO_PEDIDO` (ex.: `PED-20261217-XXXXXX`) e, se quiser, o `TXID_DO_ASAAS` (opcional, o sistema localiza pelo `externalReference` ou pelo `pixQrCodeId`).
- **No Windows (PowerShell):**
  ```powershell
  $body = '{"event":"PAYMENT_RECEIVED","payment":{"id":"pay_sandbox_teste_001","status":"RECEIVED","billingType":"PIX","externalReference":"CODIGO_DO_PEDIDO"}}'
  curl.exe -X POST "http://127.0.0.1:8000/api/webhooks/asaas" `
    -H "Content-Type: application/json" `
    -H "asaas-access-token: SEU_TOKEN_WEBHOOK_SANDBOX" `
    -d $body
  ```
- **No Linux / VPS (`https://suaempresa.h3.app.br`):**
  ```bash
  curl -X POST "https://suaempresa.h3.app.br/api/webhooks/asaas" \
    -H "Content-Type: application/json" \
    -H "asaas-access-token: SEU_TOKEN_WEBHOOK_SANDBOX" \
    -d '{"event":"PAYMENT_RECEIVED","payment":{"id":"pay_sandbox_teste_001","status":"RECEIVED","billingType":"PIX","externalReference":"CODIGO_DO_PEDIDO"}}'
  ```
- **Resposta esperada (`HTTP 200`):**
  ```json
  {"ok":true,"mensagem":"Pagamento Pix confirmado para o pedido CODIGO_DO_PEDIDO.","pedido":{"codigo":"CODIGO_DO_PEDIDO","status":"novo","status_pagamento":"pago","pago_em":"..."}}
  ```

**Opção 2 — Pagar o QR Code direto na API Sandbox do Asaas (para o próprio Asaas disparar o Webhook para `https://suaempresa.h3.app.br`):**
- Exige saldo fictício positivo na sua conta Sandbox (se retornar `Saldo insuficiente para realizar a operação`, gere saldo fictício no painel Sandbox criando uma cobrança avulsa e clicando em *Confirmar recebimento em dinheiro*). Caso prefira não mexer no saldo Sandbox, use a **Opção 1** acima.
  ```powershell
  $body = '{"qrCode":{"payload":"COLE_AQUI_O_PIX_COPIA_E_COLA"},"value":10.00}'
  curl.exe -X POST "https://api-sandbox.asaas.com/v3/pix/qrCodes/pay" `
    -H "Content-Type: application/json" `
    -H "access_token: $aact_SUA_CHAVE_SANDBOX" `
    -d $body
  ```

**Opção 3 — Botão de demonstração na própria tela do cliente (apenas em `ASAAS_ENV=sandbox`):**
- Enquanto `ASAAS_ENV=sandbox`, o botão **"Simular Confirmação Pix (Webhook Demo)"** continua visível na tela de acompanhamento para testes rápidos de interface/KDS/WhatsApp. Assim que você mudar para `ASAAS_ENV=production`, esse botão desaparece automaticamente.

#### Passo C — Conferir a baixa automática em 3 lugares
1. **Tela de acompanhamento do cliente:** atualiza automaticamente (ou ao recarregar) de **Aguardando Pagamento** para **Pago** (com data/hora).
2. **Painel KDS (`/admin/kds`):** o selo do pedido muda para **Pago** em tempo real.
3. **WhatsApp do cliente:** se o worker estiver rodando (`php artisan queue:work` no local ou `suaempresa-worker` na VPS), o cliente recebe automaticamente **"✅ Pagamento confirmado!"**.

---

## 4. Etapa 2 — Configurar o Webhook no Asaas (Baixa Automática)

Para o Asaas avisar seu sistema na VPS assim que o cliente pagar o Pix:

1. No painel do Asaas (Sandbox para teste ou **Produção `https://www.asaas.com`** para valer):
   - Vá em **Integrações → Webhooks → Adicionar Webhook** (ou *Configurações de Webhook*).
2. Preencha os campos:
   - **Nome:** `Pedidos Online H3 - Pix`
   - **URL do Webhook:** `https://suaempresa.h3.app.br/api/webhooks/asaas`
   - **E-mail para notificações de erro:** seu e-mail administrativo
   - **Versão da API:** `v3`
   - **Token de autenticação (`asaas-access-token`):** cole exatamente o mesmo valor que você colocou em `ASAAS_WEBHOOK_TOKEN` no `.env`
   - **Fila de sincronização / Ativo:** **Ativo**
   - **Eventos para enviar:** marque:
     - `PAYMENT_RECEIVED` *(obrigatório — disparado quando o Pix cai na conta)*
     - `PAYMENT_CONFIRMED` *(recomendado)*
3. Salve o Webhook no Asaas.

---

## 5. Etapa 3 — Ativar em Produção na VPS (`https://suaempresa.h3.app.br`)

1. No painel **Produção** do Asaas (`https://www.asaas.com`):
   - Copie sua **Chave Pix real** cadastrada no Asaas (*Pix → Minhas Chaves*).
   - Gere sua **Chave de API de Produção** (*Integrações → Chaves de API*).
   - Cadastre o Webhook apontando para `https://suaempresa.h3.app.br/api/webhooks/asaas` com o seu `ASAAS_WEBHOOK_TOKEN` (Etapa 2).
2. Na VPS, edite `/root/projetos/suaempresa/.env`:
   ```bash
   nano /root/projetos/suaempresa/.env
   ```
   Configure:
   ```env
   PIX_DRIVER=asaas
   ASAAS_ENV=production
   ASAAS_API_KEY='$aact_SUA_CHAVE_DE_PRODUCAO_AQUI'
   ASAAS_PIX_ADDRESS_KEY=cole-aqui-sua-chave-pix-ativa-no-asaas
   ASAAS_WEBHOOK_TOKEN=ColeAquiOMesmoTokenConfiguradoNoWebhookDoAsaas
   ASAAS_PIX_EXPIRATION_SECONDS=1800
   ```
3. Recarregue os caches e reinicie o worker na VPS:
   ```bash
   docker exec -w /var/www/suaempresa flex-php8 php artisan optimize:clear
   docker exec -w /var/www/suaempresa flex-php8 php artisan optimize
   sudo systemctl restart suaempresa-worker
   ```
4. Faça um teste real de valor baixo (ex.: R$ 1,00 ou R$ 5,00) em `https://suaempresa.h3.app.br`:
   - Escaneie o QR Code ou copie o Pix Copia e Cola do WhatsApp e pague no seu banco.
   - Em poucos segundos:
     - O status na tela do cliente muda automaticamente para **Pago**;
     - O card no **KDS** muda para **Pago**;
     - O cliente recebe no WhatsApp **"✅ Pagamento confirmado!"**.

---

## 6. Diagnóstico Rápido (Troubleshooting)

1. **Erro ao finalizar pedido Pix ("Não foi possível gerar o QR Code Pix"):**
   - Veja o motivo exato no log da VPS:
     ```bash
     tail -n 50 /root/projetos/suaempresa/storage/logs/laravel.log | grep -i asaas
     ```
   - **Status `401`:** normalmente faltou colocar aspas simples em `ASAAS_API_KEY='$aact_...'` ou a chave usada é de Sandbox enquanto `ASAAS_ENV=production` (ou vice-versa).
   - **Status `400` (`addressKey`):** a chave Pix informada em `ASAAS_PIX_ADDRESS_KEY` precisa estar **cadastrada e ativa dentro da sua conta Asaas** (não pode ser uma chave Pix de outro banco!).
2. **Pagamento feito no banco, mas não mudou para Pago no KDS:**
   - Confira no painel do Asaas em *Integrações → Webhooks → Logs/Histórico* se a chamada para `https://suaempresa.h3.app.br/api/webhooks/asaas` retornou `200 OK`, `401` ou `525`.
   - **Erro `525` (Cloudflare SSL handshake failed):** acontece quando a URL do Webhook aponta para um domínio sem bloco/certificado no Caddy (ex.: `https://h3.app.br` em vez de `https://suaempresa.h3.app.br`). Confirme o subdomínio exato do seu Caddy (`docker logs --tail 40 docker-flex-caddy-1`) e atualize a URL no painel do Asaas.
   - **Erro `401`:** confirme se `ASAAS_WEBHOOK_TOKEN` no `.env` da VPS está **idêntico** ao campo *Token de autenticação* do webhook de **Produção** no Asaas (não misturar com o token do Sandbox) e rode `php artisan optimize:clear`.
   - **Reconciliação sob demanda (KDS ou terminal):** clique em **"Verificar Pix"** no card do pedido no KDS, ou rode na VPS:
     ```bash
     docker exec -w /var/www/suaempresa flex-php8 php artisan pix:reconciliar-asaas --horas=24
     ```
     O sistema também executa `pix:reconciliar-asaas` automaticamente a cada **1 minuto** via Scheduler como rede de segurança.
3. **Como voltar temporariamente para o Pix local sem Asaas:**
   - Basta mudar `PIX_DRIVER=brcode` no `.env` e rodar `php artisan optimize:clear`.

---

## 7. Evolução Futura (Multi-Loja com Contas Asaas Separadas)
Atualmente todas as lojas cadastradas compartilham a conta Asaas configurada no `.env`. Quando você quiser que cada loja receba diretamente em sua própria conta/subconta Asaas (ou usar Split de pagamento do Asaas), a arquitetura via `PaymentGatewayInterface` já está pronta: bastará adicionar `col_asaas_api_key` e `col_asaas_pix_key` na tabela `configuracoes_loja`.

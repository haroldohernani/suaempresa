# Empório & Adega Express — Sistema WebApp de Pedidos Online (MVP Híbrido)

Sistema completo de delivery próprio em **PHP 8.2 + Laravel 11 + Bootstrap 5 + TypeScript + MariaDB** (com compatibilidade imediata também em SQLite), estruturado no **modelo híbrido** para atender **bebidas com controle rígido de estoque/packs/+18/temperatura** e **lanches/porções artesanais com adicionais e observações**.

## Funcionalidades Implementadas

### 1. Experiência do Cliente (PWA Mobile-First)
- **Catálogo & Busca Instantânea**: filtro por categoria e busca por nome/descrição sem recarregar a página.
- **Regras Híbridas por Produto**:
  - Bebidas com **controle rígido de estoque**, **packs/fardos** com fator de baixa (`1`, `6`, `12` un.), seletor **Gelada / Temperatura Ambiente** e **trava de maioridade (+18)**.
  - Lanches/porções feitos na hora com **adicionais pagos** e observações livres.
- **Carrinho Inteligente em TypeScript (`localStorage`)**:
  - Offcanvas lateral + barra flutuante mobile.
  - Sugestão automática de itens complementares (**Upsell**).
  - Aplicação de **cupom de desconto** validado via API (`BEMVINDO10`, `DESCONTO5`, `ADEGA15`).
  - Entrega por **bairro com taxa fixa** ou **Retirada no Balcão grátis**.
  - **Guest Checkout** sem cadastro (salva dados do cliente no navegador para próximas compras).
  - **Validação de troco em dinheiro** no TypeScript e no Laravel.
- **Pix BR Code Nativo + Simulador de Webhook**:
  - Gera payload **EMV® QRCPS-MPM / BACEN** válido com CRC16-CCITT + QR Code Canvas + Copia e Cola.
  - Botão **Simular Confirmação Pix (Webhook)** que aciona `POST /api/webhooks/pix` e muda o status para **Pago** automaticamente.
  - Arquitetura desacoplada via `PaymentGatewayInterface` pronta para Mercado Pago ou Asaas.
- **Acompanhamento em Tempo Real (`/pedido/{token}`) + WhatsApp**:
  - Barra de progresso atualizada automaticamente a cada 5s + botão pronto para enviar o resumo formatado no WhatsApp da loja.

### 2. Painel Administrativo (Laravel Breeze + Bootstrap 5)
- **Acesso padrão (Demo)**: `http://127.0.0.1:8000/login`
  - **E-mail**: `admin@emporioexpress.com.br`
  - **Senha**: `admin123`
- **Painel KDS (`/admin/kds`)**:
  - Colunas `Novos → Em Preparo → Entrega/Retirada → Concluídos Hoje`.
  - **Polling automático a cada 5s** com **alerta sonoro HTML5 (`new Audio()`)** e botão explícito para ativar/destravar o som.
  - Botão rápido **Abrir/Fechar Loja**, confirmação rápida de Pix, **cancelamento com estorno automático de estoque** e **impressão térmica 80mm/58mm** (`/admin/pedidos/{id}/imprimir`).
- **Gestão de Cardápio & Estoque (`/admin/cardapio`)**:
  - Cadastro/edição de categorias, produtos, variações/packs, adicionais, interruptor rápido de pausa e ajuste rápido de estoque (`-1`, `+1`, `+12`).
- **Operação, Bairros & Cupons (`/admin/operacao`)**:
  - Configuração de nome, horário, WhatsApp, pedido mínimo, chave Pix, bairros atendidos e cupons.
- **Relatórios Financeiros (`/admin/relatorios`)**:
  - Filtros por período (`Hoje`, `7 dias`, `30 dias`, `Tudo`), KPIs (Faturamento, Pedidos, Ticket Médio, Cancelados), distribuição por forma de pagamento, ranking de mais vendidos e alerta de estoque baixo.

---

## Como Rodar Localmente

### Modo Rápido (já pronto para rodar agora)
```powershell
php artisan serve
```
Acesse:
- **Loja do Cliente**: http://127.0.0.1:8000
- **Painel Admin / KDS**: http://127.0.0.1:8000/login

### Conectando ao MariaDB Local (Windows)
1. Crie o banco `pedidosonline` no seu MariaDB:
```sql
CREATE DATABASE IF NOT EXISTS pedidosonline CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
2. Configure o `.env` com suas credenciais locais (não versione senhas reais no Git):
```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pedidosonline
DB_USERNAME=root
DB_PASSWORD=SUA_SENHA_AQUI
```
3. Execute as migrations e o seeder de demonstração:
```powershell
php artisan migrate:fresh --seed
```

---

## Roteiro Sugerido para Apresentação ao Vivo
1. Abra **duas janelas lado a lado**: à esquerda a **Loja** (`/` em modo celular no DevTools) e à direita o **KDS** (`/admin/kds`) com o botão **"Ativar Som"** ligado.
2. Na Loja, clique na **Heineken Long Neck** → mostre a **trava +18**, escolha **Pack com 6 unidades**, **Gelada** e adicione.
3. Clique no **Smash Burger Duplo Bacon** → marque **Bacon Extra**, digite `"Sem cebola"` e adicione.
4. Abra o Carrinho → mostre o **Upsell**, aplique o cupom **`BEMVINDO10`**, selecione o bairro **Centro** e finalize no **Pix**.
5. Na hora, o **KDS à direita toca o alerta sonoro** e exibe o novo pedido na coluna **Novos**!
6. Clique em **"Simular Confirmação Pix (Webhook)"** → o status muda para **Pago** automaticamente nas duas telas.
7. No KDS, clique em **Comanda** (mostre o preview 80mm/58mm), avance o pedido para **Em Preparo → Saiu para Entrega → Concluído** e veja a barra de progresso atualizar ao vivo na janela do cliente!
8. Mostre o **Cardápio & Estoque** (estoque da Heineken reduzido em 6 unidades automaticamente) e os **Relatórios Financeiros**.

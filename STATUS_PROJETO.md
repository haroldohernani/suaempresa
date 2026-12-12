# Histórico e Status do Projeto — Empório & Adega Express

> Arquivo de referência para dar continuidade às correções e ao novo planejamento de melhorias.
> **Preferência registrada:** Toda a comunicação, documentação, planos e sugestões devem ser **100% em português do Brasil (pt-BR)**.
> **Registro obrigatório de alterações:** Toda alteração aplicada no projeto deve ser registrada em `observacoes.md` dentro das tags `<< DD/MM/AAAA descrição da alteração >>` ... `<< DD/MM/AAAA fim da alteração >>`.

---

## 1. Decisões Aprovadas
- **Documento de origem:** `pedidosonline.md` e `observacoes.md`
- **Stack:** PHP 8.2 + **Laravel 11** + **Laravel Breeze** (autenticação admin) + **Bootstrap 5** + **TypeScript (Vite)** + **MariaDB 12** (`pedidosonline`).
- **Modelo de negócio:** **Híbrido** (loja única configurável com bebidas de estoque rígido/packs/+18/temperatura + lanches/porções com adicionais pagos e observações).
- **Pagamento Pix:** **Pix BR Code nativo (EMV®/BACEN com CRC16-CCITT)** + **Simulador de Webhook** (`POST /api/webhooks/pix`) + interface `PaymentGatewayInterface` pronta para Mercado Pago ou Asaas.
- **Escopo enxuto incluído:** Cupons de desconto (`BEMVINDO10`, `DESCONTO5`, `ADEGA15`) + Dashboard de Relatórios Financeiros.
- **WhatsApp da loja:** `559281614980` (com adição automática do DDI `55` para números BR de 10/11 dígitos).

---

## 2. Padrão Obrigatório de Nomenclatura do Banco de Dados (Regra Permanente)
> **Para todas as tabelas de negócio atuais e futuras:**
- **Nomes das tabelas:** `snake_case` em plural com underscore (`configuracoes_loja`, `produto_variacoes`, `produto_adicionais`, `pedido_itens`, etc.).
- **Prefixo de 3 letras + `_` em todos os campos de negócio e chaves estrangeiras (Opção A):**
  - Tabela de **1 palavra** → 3 primeiras letras: `categorias` (`cat_`), `produtos` (`pro_`), `bairros` (`bai_`), `cupons` (`cup_`), `pedidos` (`ped_`).
  - Tabela **composta (2 palavras)** → 2 primeiras letras da 1ª palavra + 1ª letra da 2ª palavra: `configuracoes_loja` (`col_`), `produto_variacoes` (`prv_`), `produto_adicionais` (`pra_`), `pedido_itens` (`pei_`).
- **Chaves primárias e timestamps:** manter padrão Laravel (`id`, `created_at`, `updated_at`) e tabelas nativas do framework (`users`, `sessions`, `cache`, `jobs`) sem prefixo.
- **Sem acentos ou espaços:** sempre ASCII minúsculo (`pra_preco`, `pra_ativo`).
- **Novos campos demográficos em `bairros`:** `bai_zona`, `bai_area`, `bai_populacao`, `bai_densidade`, `bai_domicilios` (todos `nullable`).

---

## 3. O que já está Implementado e Validado
- **Banco de Dados MariaDB (`pedidosonline`) & Seeders:**
  - Migrations e Models 100% refatorados com o padrão de prefixos (`col_`, `cat_`, `pro_`, `prv_`, `pra_`, `bai_`, `cup_`, `ped_`, `pei_`).
  - Seeder populado com 5 categorias, 12 produtos com ilustrações SVG locais (`public/images/produtos/`), 6 bairros (com `bai_zona`), 3 cupons, 5 pedidos de demonstração e som de alerta (`public/sounds/novo-pedido.wav`).
- **Vitrine do Cliente (`/` e `/pedido/{token}`):**
  - Layout Mobile-First com suporte PWA (`manifest.webmanifest` + `sw.js`).
  - APIs públicas de Guest Checkout (`/api/pedidos`, `/api/cupons/validar`, `/api/pedidos/{token}/status`, `/api/webhooks/pix`) isoladas em `routes/api.php` (stateless + `throttle`) e URLs relativas — eliminando erros `419 CSRF token mismatch`.
  - Contratos JSON da API desacoplados dos nomes físicos de coluna, preservando compatibilidade total com `loja.ts`, `acompanhar.ts` e `kds.ts`.
  - Painel Admin/KDS protegido por CSRF com helper `resources/ts/http.ts` (`apiFetch` com auto-refresh transparente via `GET /csrf-token` em caso de `419`) e `SESSION_LIFETIME=480` (8h).
- **Regras Críticas no Backend (`app/Services/OrderService.php`):**
  - Recálculo 100% no servidor, baixa de estoque com `DB::transaction` + `lockForUpdate()` usando `pei_quantidade * prv_fator_estoque` e estorno automático de estoque ao cancelar pedido.
- **Painel Administrativo (`/login` — `admin@emporioexpress.com.br` / `admin123`):**
  - `/admin/kds`, `/admin/cardapio`, `/admin/operacao`, `/admin/relatorios` e `/admin/pedidos/{id}/imprimir`.

---

## 4. Próximos Passos
- [ ] Importar/popular dados reais dos bairros (com `bai_zona`, `bai_area`, `bai_populacao`, `bai_densidade`, `bai_domicilios`), se desejado.
- [ ] Definir o novo planejamento de melhorias (V2 / ajustes visuais e funcionais para a apresentação).

<< 24/11/2026 observação >>

**1. no arquivo README.md troquei as informações é assim que está configurado no Banco de Dados**

DB\_CONNECTION=mariadb

DB\_HOST=127.0.0.1

DB\_PORT=3306

DB\_DATABASE=**pedidosonline**

DB\_USERNAME=**root**

DB\_PASSWORD=**Herman1905@**



2\.**Nas Tabelas os campos por padrão iniciam pelas 3 letras iniciais do nome da tabela seguidas pelo sinal "\_". Agora é Seguir este padrão nas próximas tabelas e campos a serem criadas futuramente.**



**3. Modificar no Models conforme a lista abaixo os campos das tabelas.**

* ###### **tabela**: configuracoes\_loja **campos**: col\_nome\_loja,

###### col\_subtitulo, 

###### col\_telefone\_whatsapp,

###### col\_endereco\_loja,

###### col\_horario\_funcionamento,

###### col\_aberta,

###### col\_tempo\_preparo\_min,

###### col\_tempo\_preparo\_max,

###### col\_pedido\_minimo,

###### col\_pix\_chave,

###### col\_pix\_titular,

###### col\_pix\_cidade,

###### col\_aceita\_retirada,

###### col\_cor\_primaria



* ###### **tabela**: categorias **campos**: cat\_nome, cat\_slug, cat\_icone, cat\_ordem, cat\_ativa



* ###### **tabela**: produtos **campos**: pro\_nome, pro\_slug, pro\_descricao, pro\_preco,

###### pro\_imagem\_url, pro\_ativo, pro\_destaque\_upsell,

###### pro\_controlar\_estoque,

###### pro\_est\_quantidade,

###### pro\_exige\_maioridade,

###### pro\_permite\_temperatura,

###### pro\_permite\_adicionais,

###### pro\_ordem



* ###### **tabela**: produtovariacoes **campos**: prv\_nome, prv\_preco, prv\_fator\_estoque, prv\_ativo, prv\_ordem;



* ###### **tabela**: produtoadicionais **campos**: pra\_nome, pra\_preço, pra ativo;



* ###### **tabela**: bairros **campos**: bai\_nome, bai\_taxa\_entrega, bai\_tempo\_estimado\_min, bai\_ativo, bai\_zona, bai\_area, bai\_populacao, bai\_densidade, bai\_domicilios, 



* ###### **tabela**: cupons **campos**: cup\_codigo, cup\_tipo, cup\_valor, cup\_pedido\_minimo, cup\_uso\_maximo, cup\_usos\_atual, cup\_valido\_ate, cup\_ativo



* ###### **tabela:** pedidos 

###### **campos**: 

###### ped\_codigo, ped\_token\_rastreio,

###### ped\_cliente\_nome, ped\_cliente\_whatsapp,

###### ped\_tipo\_entrega, ped\_bairro\_id,

###### ped\_bairro\_nome\_snapshot, ped\_endereco\_rua,

###### ped\_endereco\_numero, ped\_endereco\_complemento,

###### ped\_endereco\_referencia, ped\_forma\_pagamento,

###### ped\_troco\_para, ped\_status\_pagamento,

###### ped\_status, ped\_cupom\_id, ped\_cupom\_codigo,

###### ped\_subtotal, ped\_desconto, ped\_taxa\_entrega,

###### ped\_total, ped\_pix\_payload, ped\_pix\_txid, ped\_pago\_em,

###### ped\_observacao, ped\_confirmou\_maioridade, ped\_estoque\_baixado,

###### ped\_motivo\_cancelamento



* ###### **tabela**: pedido\_itens

###### **campos**:

###### pedido\_id,

###### produto\_id,

###### pei\_variacao\_id,

###### pei\_produto\_nome,

###### pei\_variacao\_nome,

###### pei\_temperatura,

###### pei\_adicionais\_json,

###### pei\_fator\_estoque,

###### pei\_quantidade,

###### pei\_preco\_unitario,

###### pei\_subtotal,

###### pei\_observacao



<< 24/11/2026 fim da observação >>



<< 25/11/2026 observação >>

1. Ao finalizar Pedido aparece a seguinte mensagem:  **CSRF token mismatch**.

2. fiz uma compra PEDIDO #PED-WXVRN aonde possui taxa de entrega de R$ 9,00 reais. O pedido foi concluído, porém o carrinho está (0) mas está com o valor 9,00. Corrigir e sugerir solução viáveis e escaláveis

3. Quando realizo o pedido e confirmo o pagamento via Pix e PRESSIONO O BOTÃO Enviar Resumo do Pedido no WhatsApp. Recebo a mensagem porém com este status: Pagamento: Pix (Aguardando Pix).
Porém no Painel de Pedidos (KDS) Já está como PAGO.

4. Ao visualizar os itens do meu carrinho de compras existe Aproveite e leve também, estes itens sempre estão em todos os produtos: 
* Batata Frita Cheddar & Bacon (500g)
* Anéis de Cebola Empanados (300g)
* Coca-Cola Original
* Gelo em Cubos Filtrado 3kg
Não encontrei nenhum produto que eu possa desabilitar Adicionais Pagos

5. Não estou conseguindo salvar imagem do produto

6. Na tabela configuracoes_loja cria o campo col_logo para upload da logo da empresa e possa aceitar o tipo png

<< 25/11/2026 fim da observação >>



<< 25/11/2026 descrição da alteração >>

1. **Migração para MariaDB (`pedidosonline`) e Padronização de Nomenclatura com Prefixos de 3 Letras (Opção A — FKs Prefixadas):**
   - Atualizado `.env` para `DB_CONNECTION=mariadb` apontando para o banco `pedidosonline` (`127.0.0.1:3306`) e removida a senha real do `README.md` (substituída por placeholder).
   - Refatoradas as 5 migrations (`database/migrations/2026_01_01_*`) mantendo nomes de tabelas com underscore (`configuracoes_loja`, `categorias`, `produtos`, `produto_variacoes`, `produto_adicionais`, `bairros`, `cupons`, `pedidos`, `pedido_itens`) e aplicando prefixos de 3 letras em todos os campos de negócio e chaves estrangeiras (`col_`, `cat_`, `pro_`, `prv_`, `pra_`, `bai_`, `cup_`, `ped_`, `pei_`).
   - Corrigidos os campos `pra_preco` e `pra_ativo` em `produto_adicionais`.
   - Adicionados em `bairros` os 5 novos campos demográficos (`nullable`): `bai_zona` (com índice), `bai_area`, `bai_populacao`, `bai_densidade` e `bai_domicilios`.
   - Atualizados todos os Models (`app/Models/*`), Services (`OrderService`, `PixBrCodeService`), Controllers (`LojaController`, `PixWebhookController`, `Admin/*`), Views Blade (`resources/views/*`), `DatabaseSeeder` e `PedidosOnlineTest`.
   - Executado `php artisan migrate:fresh --seed --force` no MariaDB `pedidosonline` com criação e carga das 18 tabelas.

2. **Correção Definitiva do Erro `419 CSRF token mismatch` ao Finalizar Pedido (Opção A — Arquitetura Híbrida):**
   - Criado `routes/api.php` (registrado em `bootstrap/app.php`) movendo os 4 endpoints públicos de Guest Checkout e Webhook para API stateless com rate limiting: `POST /api/cupons/validar` (`throttle:30,1`), `POST /api/pedidos` (`throttle:15,1`), `GET /api/pedidos/{token}/status` (`throttle:60,1`) e `POST /api/webhooks/pix` (`throttle:60,1`).
   - Adicionada rota `GET /csrf-token` em `routes/web.php` para renovação transparente de token CSRF no painel autenticado.
   - Criado `resources/ts/http.ts` (`apiFetch`) com `credentials: 'same-origin'` e renovação automática + retry transparente em caso de HTTP `419` (e redirecionamento em `401`) no Painel Admin/KDS (`kds.ts` e `admin/cardapio.blade.php`).
   - Convertidas todas as URLs de API nas views (`loja/index.blade.php`, `loja/acompanhar.blade.php`, `admin/kds.blade.php`) para URLs relativas.
   - Ampliado `SESSION_LIFETIME` para `480` minutos (8 horas) no `.env`.
   - Adicionado teste de regressão em `tests/Feature/PedidosOnlineTest.php`, recompilados assets (`tsc --noEmit` + `npm run build`) e validada a suíte completa (**8 testes / 47 asserções passando**).

3. **Correção do Carrinho Zerado Exibindo Taxa de Entrega Residual (`Carrinho (0) | R$ 9,00`):**
   - Criado módulo puro de precificação `resources/ts/pricing.ts` (`calcularTotaisCarrinho`), garantindo a invariante de domínio: quando o carrinho tem `0` itens (ou subtotal `0`), `subtotal`, `desconto`, `taxa` e `total` são sempre `R$ 0,00`, mesmo com bairro salvo no `localStorage`.
   - Atualizado `resources/ts/loja.ts` para usar `calcularTotaisCarrinho`, limpar completamente o estado visual de cupom ao zerar o carrinho/finalizar pedido (`limparEstadoCupom()`), re-renderizar o carrinho antes do redirecionamento e restaurar corretamente a preferência `tipo_entrega` do cliente salvo.
   - Assets recompilados com `npx tsc --noEmit` e `npm run build`.

4. **Correção do Status Desatualizado no Botão "Enviar Resumo do Pedido no WhatsApp" (Opção A — Rota Dinâmica Sob Demanda):**
   - Criada rota `GET /pedido/{token}/whatsapp` (`LojaController::redirecionarWhatsApp`) que consulta o status mais recente do pedido direto no MariaDB no instante do clique e redireciona para o `https://wa.me/...` sempre atualizado (zero defasagem com o KDS/Webhook).
   - Atualizado `Pedido::gerarLinkWhatsApp()` para incluir o horário confirmado do pagamento quando pago (`Pagamento: Pix (Pago às HH:mm)`).
   - Atualizados `acompanhar.blade.php` e `KdsController::poll()` para usar a rota dinâmica `pedido.whatsapp`, mantendo o polling de 5s leve e escalável.
   - Adicionada validação automatizada em `tests/Feature/PedidosOnlineTest.php` cobrindo o redirecionamento antes (`Aguardando Pix`) e depois (`Pago às HH:mm`) da confirmação do Webhook Pix.

5. **Upsell Contextual por Produto ("Aproveite e leve também") + Gestão Completa de Adicionais Pagos (Opção A1 + Parte B):**
   - Criada migration incremental `2026_01_02_000001_add_upsell_controls_and_produto_upsells_table.php` adicionando `col_exibir_upsell` em `configuracoes_loja` e criando a tabela relacional `produto_upsells` (`pru_produto_id`, `pru_sugestao_produto_id`, `pru_ordem`, `pru_ativo`) preservando pedidos existentes no MariaDB `pedidosonline`.
   - Criado model `App\Models\ProdutoUpsell`, atualizado `ConfiguracaoLoja`, `Produto`, `LojaController`, `OperacaoController`, `ProdutoController` e `DatabaseSeeder` com sugestões contextuais (ex.: cervejas sugerem gelo/anéis; lanches sugerem batata/refrigerante).
   - Atualizado `resources/ts/loja.ts` para respeitar o interruptor global `col_exibir_upsell` e exibir sugestões contextuais com base nos itens do carrinho (com fallback global apenas quando não houver regra específica).
   - Atualizado `admin/operacao.blade.php` com checkbox global **"Exibir 'Aproveite e leve também' no carrinho"**.
   - Atualizado `admin/cardapio.blade.php` com toggles rápidos em 1 clique na tabela (`Adicionais ON/OFF` e `Upsell Global ON/OFF`), ocultação dinâmica do bloco de adicionais no modal, gestão estruturada com pausa individual por adicional (`pra_ativo`) via `PATCH /admin/api/adicionais/{adicional}/toggle` e checklist de sugestões específicas por produto.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php`, migrado o MariaDB `pedidosonline` (sem perder pedidos), recompilados assets (`tsc --noEmit` + `npm run build`) e validada a suíte completa.

6. **Remoção do Fallback de Sugestões Globais em "Aproveite e leve também":**
   - Atualizado `resources/ts/loja.ts` para exibir exclusivamente sugestões configuradas em `produto_upsells` — quando um produto fica sem sugestões marcadas, a seção "Aproveite e leve também" não exibe nenhum item.
   - Atualizado `resources/views/admin/cardapio.blade.php` removendo os controles de "Upsell Global" e ajustando o texto explicativo no modal do produto.
   - Recompilados assets (`npx tsc --noEmit` + `npm run build`) e limpo cache de views.

7. **Correção do Erro "A opção selecionada não está disponível" ao Editar Produtos com Variações (Blindagem em 3 Camadas):**
   - Refatorado `ProdutoController::sincronizarVariacoesEAdicionais()` para usar **UPSERT não-destrutivo** (atualizando variações e adicionais existentes no lugar mantendo seus `id`s originais), com **desativação lógica (`prv_ativo = false`)** para variações removidas que já possuem histórico em `pedido_itens`, preservando integridade referencial.
   - Adicionada rota `PATCH /admin/api/variacoes/{variacao}/toggle` (`toggleVariacaoIndividual`) e atualizado `admin/cardapio.blade.php` com editor estruturado de Variações/Packs (preservando IDs e permitindo pausa individual `prv_ativo`) e envio de `id` oculto nos Adicionais.
   - Atualizado `resources/ts/loja.ts` com **auto-reconciliação do carrinho** no `localStorage` ao carregar a vitrine (auto-cura de `variacao_id` obsoleto pelo nome da variação, sincronização de preços/adicionais ativos e remoção limpa de itens indisponíveis) + botão rápido **"Atualizar cardápio"** no erro de checkout `422`.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php`, recompilados assets (`tsc --noEmit` + `npm run build`) e validada toda a suíte.

8. **Ocultação Automática do Campo "Cupom de desconto" Quando Não Há Cupons Disponíveis:**
   - Criado scope reutilizável `Cupom::disponiveis()` em `app/Models/Cupom.php` validando simultaneamente `cup_ativo = true`, validade (`cup_valido_ate`) e limite de usos (`cup_usos_atual < cup_uso_maximo`).
   - Atualizado `LojaController::index()` e `resources/views/loja/index.blade.php` para ocultar completamente a caixa "Cupom de desconto" no carrinho quando não houver nenhum cupom utilizável (e exibir o código real de um cupom ativo no placeholder quando houver).
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo cupons desativados e cupons com limite de uso esgotado.

9. **Correção Definitiva e Escalável do Upload de Imagens de Produtos (Opção A — `ProductImageService`):**
   - Criada junction NTFS `public/storage -> storage/app/public` (eliminando 404 das fotos enviadas no Windows).
   - Criado serviço dedicado `app/Services/ProductImageService.php` com disco configurável (`PRODUCT_IMAGES_DISK`, padrão `public`, pronto para S3/R2), redimensionamento/otimização automática via PHP GD (máx. 800×800 em WebP/JPEG) e remoção automática de arquivos antigos órfãos ao trocar foto ou excluir produto.
   - Atualizado `ProdutoController.php` para aceitar `jpg,jpeg,png,webp` até **5 MB** com mensagens em pt-BR, preservar fotos já enviadas em edições futuras e delegar armazenamento/limpeza ao `ProductImageService`.
   - Atualizado `resources/views/admin/cardapio.blade.php` adicionando opção **"Foto enviada atual (manter)"** no `<select>` (corrigindo a sobrescrita para `heineken.svg`) e **preview instantâneo** ao selecionar nova foto ou ilustração.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo upload otimizado, preservação em edições subsequentes e remoção automática da imagem anterior.

10. **Correção do Enquadramento e Dimensões das Imagens de Produtos (Garrafas/Latas Sem Corte):**
   - Atualizado `resources/scss/app.scss` para usar `object-fit: contain` com padding e fundo limpo em `.product-thumb` (`185px`) e `.product-modal-img` (`220px`) para fotos reais enviadas (garrafas, latas, embalagens verticais aparecem 100% inteiras), preservando `object-fit: cover` via classe `.is-svg-banner` apenas para ilustrações SVG padrão.
   - Atualizados `resources/views/loja/index.blade.php`, `resources/ts/loja.ts` e `resources/views/admin/cardapio.blade.php` (miniaturas `56×56` e previews `84×84` com `object-fit: contain`).
   - Recompilados assets (`npx tsc --noEmit` + `npm run build`) e limpo cache de views.

<< 25/11/2026 fim da alteração >>



<< 26/11/2026 descrição da alteração >>

1. **Upload e Exibição da Logo da Empresa (`configuracoes_loja.col_logo`) em PNG, JPG e WebP:**
   - Criada migration incremental `2026_01_02_000002_add_col_logo_to_configuracoes_loja_table.php` adicionando `col_logo` (`VARCHAR(255) NULL`) em `configuracoes_loja` (preservando os dados no MariaDB `pedidosonline`) e atualizado `App\Models\ConfiguracaoLoja`.
   - Expandido `App\Services\ProductImageService` com `armazenarLogo()` (armazenamento em `loja/`, redimensionamento proporcional até 512×512 preservando 100% da transparência PNG e remoção automática de logos antigas ao trocar ou remover).
   - Atualizado `OperacaoController::atualizarLoja()` para aceitar `png,jpg,jpeg,webp` até 3 MB com mensagens em pt-BR e suporte a `remover_logo`.
   - Atualizado `admin/operacao.blade.php` com `enctype="multipart/form-data"`, upload de logo, preview instantâneo e opção **"Remover logo atual"**.
   - Exibição da logo adicionada em: vitrine (`loja/index.blade.php`), acompanhamento (`loja/acompanhar.blade.php`), login (`auth/login.blade.php`), navbar do painel (`layouts/admin.blade.php`), favicon (`layouts/loja.blade.php` e `layouts/admin.blade.php`) e topo da **comanda térmica 80mm/58mm** (`admin/comanda.blade.php`) em alto contraste/escala de cinza.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo upload PNG, exibição na vitrine e na comanda térmica e remoção com limpeza do arquivo.

2. **Correção do Teclado Virtual em Tablets + Checkout em 2 Etapas (Opção A — Padrão iFood / Zé Delivery):**
   - Atualizado `resources/views/loja/index.blade.php` dividindo o carrinho em **Etapa 1 (Carrinho: itens, upsell, cupom)** e **Etapa 2 (Entrega & Pagamento)**, habilitando `data-bs-scroll="true"` no `#cartOffcanvas` e adicionando atributos nativos touch (`inputmode`, `autocomplete`, `autocapitalize`, `enterkeyhint`) em todos os campos.
   - Atualizado `resources/scss/app.scss` aplicando `height: 100dvh`, `font-size: 16px` e `min-height: 44px` nos inputs do checkout (eliminando o bug de auto-zoom/cancelamento de foco em iPadOS/Android) e padding inferior dinâmico via `--keyboard-inset`.
   - Atualizado `resources/ts/loja.ts` usando `bootstrap.Offcanvas.getOrCreateInstance()`, desativando o `FocusTrap` agressivo no evento `shown.bs.offcanvas` / `focusin` (impedindo o roubo de foco dos inputs), integrando `window.visualViewport` e `scrollIntoView` ao focar qualquer campo e implementando a navegação entre as 2 etapas do carrinho.
   - Recompilados assets (`npx tsc --noEmit` + `npm run build`), limpo cache de views e validada toda a suíte de testes.

3. **Padronização e Correção do Grid de Bairros em `/admin/operacao` (Itens 2, 3, 4 e 5):**
   - Corrigido o HTML inválido (`<form>` direto dentro de `<tr>`) que impedia o salvamento do status dos bairros ao desmarcar o checkbox.
   - Criada rota `PATCH /admin/operacao/bairros/{bairro}/toggle` (`OperacaoController::toggleBairro`) e atualizado `updateBairro()` para editar nome (com validação `unique` ignorando o próprio registro), zona, taxa, tempo e status.
   - Padronizado o grid de Bairros igual ao de Cupons: coluna renomeada para **Status** exibindo badge **`Ativo`** / **`Pausado`**, botão **Ativar/Pausar (`bi-power`)** e botão **Alterar (`bi-pencil`)** no lugar da Lixeira.
   - Criado **modal único reutilizável** (`#modalEditarBairro`) com campos operacionais (Nome, Zona, Taxa, Tempo e Status) + **busca rápida por nome e filtro por zona** com tabela rolável, preparado para a importação em escala dos bairros.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo pausa/reativação (`toggle`) e alteração completa de bairro.

4. **Edição de Cupons com Modal Único, Remoção da Lixeira e Busca Rápida (Item 6):**
   - Adicionada rota `PUT /admin/operacao/cupons/{cupom}` (`OperacaoController::updateCupom`) com normalização de código em maiúsculas, validação `Rule::unique` ignorando o próprio cupom, trava de percentual `<= 100%` (aplicada também em `storeCupom`) e preservação do contador de auditoria `cup_usos_atual`.
   - Atualizado `resources/views/admin/operacao.blade.php` substituindo o ícone de Lixeira (`bi-trash3`) pelo ícone **Alterar (`bi-pencil`)** no grid de Cupons, adicionando **busca rápida por código + filtro por status** com tabela rolável e criando o **modal único reutilizável** (`#modalEditarCupom`) com os campos Código, Tipo, Valor, Pedido Mínimo, Limite de Usos (com exibição somente leitura de usos realizados), Válido até e Status (`Ativo`/`Pausado`).
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo edição completa de cupom, preservação de `cup_usos_atual` e validação de desconto percentual máximo.

5. **Módulo de Motoboys (`mot_*`), Foto (`mot_foto`), Vínculo no Delivery (Opção A) e Botão `Criar` em Bairros (Itens 7, 7.1, 7.2, 7.3 e 8):**
   - Criada migration incremental `2026_01_02_000003_create_motoboys_table_and_link_to_pedidos.php` criando a tabela `motoboys` (`mot_nome`, `mot_telefone`, `mot_documento`, `mot_veiculo_tipo`, `mot_veiculo_modelo`, `mot_veiculo_placa`, `mot_foto`, `mot_chave_pix`, `mot_ativo`) e adicionando `ped_motoboy_id` (FK `nullOnDelete`) + `ped_motoboy_nome_snapshot` em `pedidos` (aplicada no MariaDB `pedidosonline` preservando dados existentes).
   - Criado model `App\Models\Motoboy`, atualizado `Pedido`, `DatabaseSeeder` e expandido `ProductImageService` com `armazenarFotoMotoboy()` (otimização GD até 400×400 em `motoboys/` e limpeza automática de fotos antigas).
   - Adicionada gestão completa de **Motoboys & Entregadores** em `/admin/operacao` no mesmo padrão do grid de Cupons (cadastro rápido com `Criar`, busca por nome/telefone/placa, filtro por status, `Ativo`/`Pausado`, `bi-power`, `bi-pencil` sem lixeira e modal único `#modalEditarMotoboy` com preview/remoção de foto) e substituído o botão `+` por **`Criar`** no grid de Bairros (Item 8).
   - Implementada a **Opção A** no Delivery: `OrderService::atribuirMotoboy()` e `atualizarStatus()` com trava de domínio (bloqueia vínculo em pedidos Retirada ou motoboy pausado), rota `PATCH /admin/api/pedidos/{pedido}/motoboy`, seleção rápida no **KDS** (`#modalDespacharMotoboy` + seletor inline + envio da rota por WhatsApp ao motoboy), exibição na **Comanda Térmica** (`admin/comanda.blade.php`) e card público de segurança (foto, nome e veículo/placa, sem expor telefone/CPF) na tela **Acompanhar Pedido** (`loja/acompanhar.blade.php` + polling em `acompanhar.ts`).
   - Recompilados assets (`npx tsc --noEmit` + `npm run build`) e validada toda a suíte de testes automatizados.

6. **Gestão Completa de Categorias (Opção A — Abas `Produtos & Estoque` | `Categorias`) + Busca/Filtro de Produtos (Item 9):**
   - Adicionadas rotas `PUT /admin/cardapio/categorias/{categoria}` (`updateCategoria`) e `PATCH /admin/cardapio/categorias/{categoria}/toggle` (`toggleCategoria`) em `routes/web.php` e `ProdutoController.php`, aprimorando `storeCategoria()` com validação `unique` em `cat_nome`, slug único limpo e redirecionamento preservando a aba `categorias`.
   - Atualizado `resources/views/admin/cardapio.blade.php` com abas **Produtos & Estoque** e **Categorias** (`?aba=categorias`), busca rápida + filtro por categoria/status na listagem de Produtos, badge `(Pausada)` para categorias inativas, cadastro rápido de categorias com seletor visual de ícone e botão **`Criar`**, busca + filtro de status, ações padronizadas (`bi-power` e `bi-pencil` sem lixeira) e **modal único reutilizável** (`#modalEditarCategoria`).
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` comprovando criação, alteração, pausa (ocultação imediata da categoria na vitrine `/`) e reativação.

<< 26/11/2026 fim da alteração >>

<< 26/11/2026 observação >>
1. Estou usando um tablet para simular uma compra, no carrinho ao tentar digitar o nome do comprador o teclado do tablet não aparece.

2. no app administrativo, o módulo Operação Bairros & Cupons. Desativei o check dos bairros e quando salvei retornou todos os bairros com os checks marcados novamente.

3. Quero que retire o ícone de Lixeira do Grid Bairros e mude para o ícone alterar e quando pressionado traga as informações do registro específico para edição e coloque a opção de salvar;

4 . Quero que o ícone Ativar/Pausar do Grid Bairros tenha o mesmo padrão do Grid cupons de Desconto ;

5. A nomenclatura da coluna Ativo mudar para Status e o resultado para Pausado ou Ativo;

6. No Grid Cupons de Desconto o ícone de lixeira retire e mude para o ícone alterar e quando pressionado traga as informações do registro específico para edição e coloque a opção de salvar;

7. crie uma tabela chamada motoboys com os principais campos, os campos iniciando com mot_
7.1 Essa tabela terá foto do motoboy mot_foto
7.2 vincular o Motoboy ao Pedido quando a entrega for do tipo Delivery;
7.3 A gestão dos Motoboys será feita no módulo Operação seguindo os padrões da grid de Cupons de Desconto;

8. Ícone com sinal de + da grid Bairros substituir pela palavra Criar;

9. No módulo Cardápio & Estoque existe o botão Nova Categoria, porém não existe gestão dele. Não posso inativar, cadastrar, alterar por conta desta deficiência.
<< 26/11/2026 fim da observação >>

<< 29/11/2026 observação >>
1. Ao logar no app administrativo no módulo KDS o botão do Som já seja ativado de imediato;

2. No app de vendas online, onde Pauso/Habilito temporariamente esta mensagem (Pedido mínimo: R$ 0,99);

3. Acrescentar na  tabela users os campos use_foto, use_status (Ativo/Inativo),  use_tipo ENUM ('Administrador', 'Atendente'). Esta funcionalidade CRUD do usuário ficará no módulo Operação, Bairros & Cupons.
3.1 - O usuário do tipo Atendente só poderá acessar os módulos: KDS Pedidos e Cardápio & Estoque. E o usuário do tipo Administrador acessará todos os módulos;
<< 29/11/2026 fim da observação >>

<< 29/11/2026 descrição da alteração >>

1. **Alerta Sonoro do KDS Ativado de Imediato ao Logar (Item 1):**
   - Atualizados `resources/views/admin/kds.blade.php` e `resources/ts/kds.ts` para o botão `#btnToggleSom` já iniciar ativado (`Som Ativo`, salvo em `localStorage` sob `kds_som_ativo`) com tentativa automática de desbloqueio silencioso do áudio na carga da página e fallback inteligente (desbloqueio automático no primeiro toque/tecla + aviso discreto `#kdsAudioUnlockBanner` caso a política de autoplay do navegador bloqueie o som na abertura direta).

2. **Controle de Exibição e Exigência do Pedido Mínimo na Loja (Item 2):**
   - Criada migration incremental `2026_01_02_000004_add_user_profile_and_pedido_minimo_toggle.php` adicionando `col_exibir_pedido_minimo` (padrão `true`) em `configuracoes_loja` (preservando dados existentes no MariaDB `pedidosonline`).
   - Adicionado `ConfiguracaoLoja::pedidoMinimoEfetivo()`, atualizado `OrderService::criarPedido()`, `OperacaoController::atualizarLoja()`, `resources/views/admin/operacao.blade.php` (checkbox **"Exigir e exibir Pedido Mínimo na loja"**) e `resources/views/loja/index.blade.php`: ao desmarcar, oculta a mensagem `Pedido mínimo: R$ ...` do topo da loja e libera compras de qualquer valor preservando o valor configurado para reativação em 1 clique.

3. **Gestão de Usuários (`users`) com Foto, Status, Perfil e Controle de Acesso RBAC (Itens 3 e 3.1):**
   - Na mesma migration incremental, adicionados em `users` os campos `use_foto` (`VARCHAR(255) NULL`), `use_status` (`ENUM('Ativo', 'Inativo')`, padrão `'Ativo'`) e `use_tipo` (`ENUM('Administrador', 'Atendente')`, padrão `'Administrador'`).
   - Expandido `ProductImageService` com `armazenarFotoUsuario()` (máx. 400×400 em `usuarios/` com remoção automática da foto anterior) e atualizados `App\Models\User` (incluindo helper centralizado `podeAlterarStatusLoja()`, hoje liberado para Atendente e Administrador e pronto para restrição futura em 1 linha) e `DatabaseSeeder` (usuário demo `atendente@emporioexpress.com.br`).
   - Criados middlewares `EnsureUserIsActive` (`active.user`) e `EnsureUserIsAdmin` (`admin.only`), registrados em `bootstrap/app.php`, integrados ao `AuthenticatedSessionController` (bloqueia login de usuários inativos) e aplicados em `routes/web.php`: **Atendente** acessa apenas **KDS Pedidos** e **Cardápio & Estoque** (com menus de *Operação* e *Relatórios* ocultos em `layouts/admin.blade.php` e bloqueio direto por rota/API); **Administrador** acessa todos os módulos.
   - Implementado o CRUD completo de **Usuários & Permissões** em `/admin/operacao` (`storeUsuario`, `updateUsuario`, `toggleUsuario` + grid padrão Cupons/Motoboys sem lixeira + busca/filtros + modal único `#modalEditarUsuario` com preview/remoção de foto e travas impedindo inativar a si mesmo ou o último Administrador ativo).
   - Adicionados testes automatizados em `tests/Feature/PedidosOnlineTest.php`, compilados assets (`tsc --noEmit` + `npm run build`), aplicada migration no MariaDB `pedidosonline` e validada toda a suíte.
<< 29/11/2026 fim da alteração >>

<< 30/11/2026 início observação >>
1. Este sistema vai gerenciar várias lojas, quero que crie um CRUD, gestão para as lojas serem criadas.

2. Quero que o login do tipo Administrador gerencie as lojas cadastradas, sem a necessidade de criar o login do tipo Administrador para cada loja cadastrada.


<< 30/11/2026 fim observação >>

<< 30/11/2026 descrição da alteração >>

1. **Arquitetura Multi-Loja (Opção A — Isolamento Total + Opção 1 — Raiz `/` na Loja Principal) — Itens 1 e 2:**
   - Criada migration incremental `2026_01_02_000005_add_multi_loja_support_across_tables.php` (aplicada no MariaDB `pedidosonline` preservando 100% dos registros existentes atribuídos automaticamente à Loja Principal `#1`):
     - Adicionados em `configuracoes_loja`: `col_slug` (`UNIQUE`), `col_ativa` e `col_padrao`.
     - Adicionadas chaves estrangeiras de isolamento `cat_loja_id`, `pro_loja_id`, `bai_loja_id`, `cup_loja_id`, `mot_loja_id`, `ped_loja_id` (com índices `UNIQUE` compostos por loja em slug/nome/código) e `use_loja_id` em `users` (`NULL` para Administrador global; ID da loja para Atendente).
   - Criado serviço central `App\Services\LojaContext` e View Composer em `AppServiceProvider`:
     - **Administrador único (Item 2):** um único login do tipo `Administrador` (`use_loja_id = NULL`) alterna livremente entre todas as lojas cadastradas pelo **Seletor de Loja Ativa** na barra superior (`POST /admin/lojas/selecionar`) sem precisar criar um login admin por loja.
     - **Atendente:** permanece estritamente isolado na sua loja vinculada (`use_loja_id`), acessando apenas KDS e Cardápio daquela loja.
   - Criado o módulo completo **Gestão de Lojas** (`/admin/lojas`, `Admin\LojaGestaoController` + `resources/views/admin/lojas.blade.php`, exclusivo para Administradores):
     - Cadastro de nova loja (`+ Nova Loja`) com slug automático editável, logo PNG/JPG/WebP, dados Pix/WhatsApp, opção **"Definir como Loja Principal (`/`)"** e checkbox opcional **"Copiar bairros e taxas da loja atual"**.
     - Listagem com busca/filtro por status, contadores (`produtos`, `pedidos`, `bairros`, `atendentes`), botão **`Gerenciar`** (abre o KDS já na loja selecionada), link direto para a vitrine (`/loja/{slug}`), **Ativar/Pausar (`bi-power`)** com proteção contra pausar a última loja ativa e **Alterar (`bi-pencil`)** com modal único `#modalEditarLoja` (sem lixeira).
   - Isolados todos os fluxos por loja: `OrderService` (impede misturar produtos/bairros/cupons entre lojas), `LojaController` (`/` abre a Loja Principal e `/loja/{slug}` abre qualquer loja ativa), `KdsController`, `ProdutoController`, `OperacaoController` (incluindo seletor de loja para Atendentes no CRUD de Usuários), `RelatorioController`, `acompanhar.blade.php` e carrinho isolado por loja no `localStorage` em `resources/ts/loja.ts` (`emporio_cart_v2_loja_{id}`).
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo criação de 2ª loja, cópia de bairros, troca de contexto pelo mesmo Admin, isolamento de vitrine/checkout/KDS e travamento do Atendente na sua loja.

<< 30/11/2026 fim da alteração >>

<< 01/12/2026 início da observação >>
# Especificação Técnica: Integração WhatsApp (Baileys) no Sistema de Pedidos Laravel

## 1. Premissas Arquiteturais e Infraestrutura (LEIA ANTES DE EXECUTAR)
- **Stack da Aplicação:** PHP 8.2+ / Laravel / MariaDB (`utf8mb4_unicode_ci`).
- **NÃO instalar pacotes via Composer:** O Baileys (`@whiskeysockets/baileys`) é Node.js/TypeScript e NÃO possui pacote Composer. O Laravel deve usar exclusivamente o cliente HTTP nativo (`Illuminate\Support\Facades\Http`) sem alterar o `composer.json`.
- **Motor WhatsApp:** **Evolution API v2** (motor Baileys) rodando isolada em container Docker (`evolution_api`) na porta `8080`, fora da pasta raiz do Laravel.
- **Autenticação Evolution API v2:** Todas as requisições HTTP para a Evolution API devem enviar o cabeçalho `'apikey' => config('services.whatsapp.key')` (não utilizar `Bearer`).
- **Topologia Docker de Produção (VPS Hostinger):**
  - O PHP roda no container `flex-php8`, o banco no `flex-mariadb` e o proxy reverso no `docker-flex-caddy-1`.
  - Todos compartilham a rede externa `docker-flex_flex-network`.
  - Em produção, o Laravel NÃO acessa `127.0.0.1:8080` (que apontaria para dentro do próprio container PHP), mas sim o hostname interno do container na rede Docker: `http://evolution_api:8080`.
- **Escalabilidade:** Toda comunicação deve ser assíncrona via fila dedicada (`--queue=whatsapp`), com controle de vazão (rate-limiting) e preparada para múltiplas instâncias/lojas no futuro.

## 2. Alinhamento com o Banco de Dados Existente (`pedidos`)
O desenvolvimento deve respeitar exatamente a nomenclatura já definida na tabela `pedidos` e no model `App\Models\Pedido`:
- **Telefone do destinatário:** `cliente_whatsapp`
- **Código público do pedido:** `codigo`
- **Link/Token de rastreio:** `token_rastreio`
- **Tipo de entrega:** `tipo_entrega` (`delivery` | `retirada`)
- **Coluna `status`:** `'novo'`, `'preparo'`, `'entrega'`, `'concluido'`, `'cancelado'`
- **Coluna `status_pagamento`:** `'pendente'`, `'pago'`, `'na_entrega'`, `'estornado'`
- **Motivo de cancelamento:** `motivo_cancelamento`

## 3. Fase 1: Ambiente Local (Localhost) para Testes
1. Criar diretório separado do projeto Laravel (ex.: `../whatsapp-api`) com `docker-compose.yml` contendo o serviço `atendai/evolution-api:latest` mapeado para `127.0.0.1:8080:8080`, volume persistente `/evolution/instances`, `DEL_INSTANCE=false` e `CONFIG_SESSION_PHONE_VERSION=2.3000.1015901307`.
2. Subir o container (`docker compose up -d`), criar a instância `pedidos_dev` via `POST /instance/create` (enviando header `apikey`) e parear um número de teste via QR Code.
3. Configurar no `.env` e `.env.example` locais:
   - `WHATSAPP_URL=[http://127.0.0.1:8080](http://127.0.0.1:8080)`
   - `WHATSAPP_KEY=sua_chave_local`
   - `WHATSAPP_INSTANCE=pedidos_dev`
4. Rodar `php artisan queue:work --queue=whatsapp,default` localmente para validar o fluxo antes de subir para a VPS.

## 4. Fase 2: Implementação no Código Laravel (Escalável e Resiliente)

### 4.1. Configuração (`config/services.php`)
Registrar o bloco `whatsapp` lendo `url`, `key` e `instance` do `.env` (permitindo sobrescrever a `instance` dinamicamente caso o sistema escale para múltiplas lojas/números):
- `'url' => env('WHATSAPP_URL', '[http://127.0.0.1:8080](http://127.0.0.1:8080)')`
- `'key' => env('WHATSAPP_KEY')`
- `'instance' => env('WHATSAPP_INSTANCE', 'pedidos_dev')`

### 4.2. Serviço Centralizado (`app/Services/WhatsAppService.php`)
Implementar métodos desacoplados utilizando header `apikey`:
- `forInstance(string $instance): self` — permite escalar para múltiplos números/lojas sem alterar a lógica de envio.
- `isConnected(): bool` — consulta `GET /instance/connectionState/{instance}` com cache de 30s (`Circuit Breaker`) para evitar sobrecarga.
- `resolveBrazilianJid(string $phone): ?string` — higieniza o número (`55` + DDD + número) e consulta `POST /chat/whatsappNumbers/{instance}` para obter o JID exato registrado na Meta (resolvendo o problema do 9º dígito brasileiro). Armazenar o JID validado em cache por 30 dias (`Cache::remember`) para não repetir consultas nas etapas seguintes do mesmo pedido.
- `sendText(string $phone, string $message): bool` — resolve o JID, dispara `POST /message/sendText/{instance}` e, em caso de falha de conexão, invalida imediatamente o cache do `isConnected()`.

### 4.3. Fila Resiliente com Rate-Limit e Contingência (`app/Jobs/NotificarStatusPedidoWhatsAppJob.php`)
- Configurar `$this->onQueue('whatsapp')` e `$tries = 24`.
- Aplicar middleware de Rate Limiting (`RateLimited` com janela de 1 envio a cada 2 segundos por instância) para evitar banimento do chip em horários de pico.
- **Lógica de Resiliência (Queda de Protocolo da Meta):**
  1. Se `!$whatsapp->isConnected()`: na 1ª tentativa (`$this->attempts() === 1`), registrar log de alerta / disparar fallback caso configurado, e chamar `$this->release(300)` para reter o job na fila por 5 minutos até a instância voltar.
  2. Se online: formatar mensagem personalizada usando `codigo`, `cliente_nome`, `total`, `tipo_entrega` e link com `token_rastreio`, cobrindo os eventos de:
     - **Status do pedido (`status`):** `novo`, `preparo`, `entrega` (diferenciando delivery de retirada no balcão), `concluido` e `cancelado` (incluindo `motivo_cancelamento` se preenchido).
     - **Confirmação de pagamento (`status_pagamento`):** disparo específico quando alterado para `pago` (ex.: confirmação automática de PIX).

### 4.4. Gatilho Automático (`app/Observers/PedidoObserver.php`)
- Registrar observer no model `App\Models\Pedido` dentro de `AppServiceProvider::boot()`.
- Disparar `NotificarStatusPedidoWhatsAppJob::dispatch($pedido, $evento)->afterCommit()` nos seguintes cenários:
  - Evento `created` (novo pedido criado).
  - Evento `updated` quando `$pedido->wasChanged('status')` (mudança de etapa operacional).
  - Evento `updated` quando `$pedido->wasChanged('status_pagamento') && $pedido->status_pagamento === 'pago'` (confirmação de pagamento PIX).

### 4.5. Monitoramento Proativo de Desconexão (`routes/console.php`)
- Agendar verificação a cada 5 minutos chamando `$whatsapp->isConnected()`.
- Comparar com o último estado salvo em cache (`whatsapp_last_known_state`): quando mudar de `true` para `false`, disparar alerta imediato (Webhook Telegram/Discord ou E-mail administrativo) informando que a instância desconectou ou sofreu quebra de protocolo da Meta.

## 5. Fase 3: Infraestrutura e Deploy na VPS Hostinger (`flex-php8`)

### 5.1. Container WhatsApp na Rede Docker Existente (`/opt/whatsapp-api/docker-compose.yml`)
Gerar o arquivo pronto para deploy na VPS mantendo o serviço conectado à rede externa `docker-flex_flex-network` (com indentação YAML de 2 espaços):
- Serviço `evolution-api` usando imagem `atendai/evolution-api:latest` e `container_name: evolution_api`
- Porta mapeada: `"127.0.0.1:8080:8080"`
- Variáveis de ambiente: `SERVER_URL=http://evolution_api:8080`, `AUTHENTICATION_API_KEY`, `CONFIG_SESSION_PHONE_VERSION=2.3000.1015901307`, `DEL_INSTANCE=false`
- Volume persistente `evolution_instances:/evolution/instances`
- Rede externa `docker-flex_flex-network`

### 5.2. Variáveis `.env` de Produção (VPS)
- `QUEUE_CONNECTION=database`
- `WHATSAPP_URL=http://evolution_api:8080`
- `WHATSAPP_KEY=MinhaChaveSecretaSuperForte2026`
- `WHATSAPP_INSTANCE=pedidos_prod`

### 5.3. Persistência da Fila e Agendador (`flex-php8`)
Documentar/gerar configuração para manter ativos via **Supervisor** e **Cron** no container PHP:
- **Worker da Fila:** `php artisan queue:work --queue=whatsapp,default --sleep=3 --tries=24 --max-time=3600`
- **Scheduler (Monitoramento de 5 min):** `* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1`
<< 01/12/2026 fim da observação >>

<< 01/12/2026 descrição da alteração >>

1. **Fase 2 — Integração WhatsApp (Evolution API v2 / Baileys via HTTP Nativo, sem alterar `composer.json`):**
   - Atualizados `config/services.php`, `.env` e `.env.example` com o bloco `whatsapp` (`WHATSAPP_ENABLED`, `WHATSAPP_URL`, `WHATSAPP_KEY`, `WHATSAPP_INSTANCE`, `WHATSAPP_ALERT_WEBHOOK_URL`, `WHATSAPP_ALERT_EMAIL`).
   - Criado `app/Services/WhatsAppService.php` utilizando exclusivamente `Http` com header `apikey`, `forInstance()` (pronto para multi-instância/multi-loja), `isConnected()` com Circuit Breaker de 30s, `resolveBrazilianJid()` com variantes do 9º dígito brasileiro e cache de 30 dias, `sendText()` com invalidação imediata do Circuit Breaker em falhas e `notificarAlerta()` (Webhook + E-mail).
   - Criado `app/Jobs/NotificarStatusPedidoWhatsAppJob.php` na fila dedicada `whatsapp`, `$tries = 24`, `retryUntil` de 2h, Rate Limiting `RateLimited('whatsapp')` (1 envio a cada 2s por instância via `RateLimiter::for('whatsapp')` compatível com `CACHE_STORE=database`), deduplicação de 45s, contingência `release(300)` em caso de queda da instância e mensagens formatadas usando os campos reais `ped_*` (incluindo nome da loja do pedido, diferenciação delivery/retirada, nome/placa do motoboy e motivo de cancelamento).
   - Criado `app/Observers/PedidoObserver.php` (registrado em `AppServiceProvider::boot()`) disparando `afterCommit()` nos eventos `created` (`novo`), mudança de `ped_status` (`preparo`, `entrega`, `concluido`, `cancelado`) e confirmação de pagamento `ped_status_pagamento = 'pago'` (evitando disparo duplicado quando pedidos `na_entrega` são concluídos e pagos no mesmo save).
   - Atualizado `routes/console.php` com o comando `whatsapp:check-connection` agendado a cada 5 minutos (`->everyFiveMinutes()->withoutOverlapping()`), detectando quedas (`true -> false`) e reconexões (`false -> true`) via `whatsapp_last_known_state`.
   - Adicionados testes automatizados em `tests/Feature/PedidosOnlineTest.php` cobrindo Observer, `WhatsAppService` (`apikey`, Circuit Breaker, JID brasileiro), Job e comando de monitoramento.

2. **Fases 1 e 3 — Arquivos de Infraestrutura Docker & Supervisor em `deploy/whatsapp/`:**
   - Criados `deploy/whatsapp/local/docker-compose.yml` (Fase 1 — Localhost `127.0.0.1:8080` com `atendai/evolution-api:v2.2.3` + `postgres:16-alpine` + `redis:7-alpine` dedicados), `deploy/whatsapp/producao/docker-compose.yml` (Fase 3 — VPS Hostinger conectado à rede externa `docker-flex_flex-network` com bancos dedicados isolados do `flex-mariadb`), `deploy/whatsapp/producao/supervisor-whatsapp.conf` e guia passo a passo `deploy/whatsapp/README.md`.

<< 01/12/2026 fim da alteração >>

<< 02/12/2026 descrição da alteração >>

1. **Correção da URL no `.env`, Evolução do `WhatsAppService` e Documentação `whatsapp.md`:**
   - Corrigida a causa raiz identificada no `storage/logs/laravel.log`: `WHATSAPP_URL` estava salva em formato Markdown (`[http://127.0.0.1:8080](http://127.0.0.1:8080)`) na linha 68 do `.env` (corrigida para `http://127.0.0.1:8080` e removida a linha duplicada `QUEUE_CONNECTION=database`).
   - Evoluído `app/Services/WhatsAppService.php` mantendo 100% dos métodos do projeto (`isEnabled`, `getInstance`, `forInstance`, `isConnected($forceRefresh)`, `notificarAlerta`) e incorporando: higienização defensiva de URL, envio do número limpo (sem `@s.whatsapp.net`) após confirmação via `/chat/whatsappNumbers` (com cache de 30 dias apenas quando confirmado), fallback seguro para o 9º dígito brasileiro e log explícito de sucesso no envio.
   - Criada a documentação dedicada `whatsapp.md` na raiz do projeto (arquitetura, eventos, `.env` local/VPS, comandos operacionais e troubleshooting).
   - Limpos caches (`config:clear`, `cache:clear`), fila `whatsapp` acumulada dos testes anteriores (`queue:clear --queue=whatsapp`) e validada toda a suíte de testes automatizados.

2. **Lista Completa de Produtos na Mensagem Inicial (`novo`) + 2ª Mensagem Isolada de Pix Copia e Cola:**
   - Criado método reutilizável `Pedido::formatarLinhasItensWhatsApp()` em `app/Models/Pedido.php` (DRY — compartilhado entre o link manual WhatsApp e o envio automático da Evolution API).
   - Atualizado `app/Jobs/NotificarStatusPedidoWhatsAppJob.php` para carregar `fresh(['loja', 'motoboy', 'bairro', 'itens'])`, incluir na mensagem `novo` a lista completa de produtos (quantidade, nome, variação/pack, temperatura, adicionais pagos, observações), subtotal, desconto/cupom, taxa de entrega ou retirada grátis, total, forma de pagamento/troco, endereço, previsão de tempo e link de rastreio, mantendo as etapas seguintes curtas e objetivas.
   - Adicionado o evento `pix_copia_cola` disparado automaticamente com `delay(3s)` após o envio do `novo` quando o pedido for Pix pendente (enviando apenas o código EMV puro para copiar em 1 toque no celular, respeitando o rate-limit e ignorando o envio caso o cliente já tenha pago antes do disparo).
   - Atualizados `whatsapp.md` e `tests/Feature/PedidosOnlineTest.php` validando ambos os disparos.

<< 02/12/2026 fim da alteração >>


<< 10/12/2026 início observação >>
1- Quero agora um passo a passo para subir o meu projeto para a vps da hosting,
eu sou leigo e você será o meu instrutor que terá que ser bem didático, bem autoexplicativo para comigo:
1.1 - possuo no GitHub https://github.com/haroldohernani/suaempresa
2- detalhes do meu vps o sistema será instalado na pasta ~/projetos/suaempresa (pasta já está criada)
3- o meu vps possui 3 contêiner (docker-flex-caddy-1, flex-mariadb e flex-php8)
4- o projeto suaempresa local (na minha máquina) possui a pasta suaempresa\deploy\whatsapp\local e \producao
5- quero no passo a passo o comando docker compose up -d (sem "r") é o comando que lê o arquivo docker-compose.yml e liga os containers do WhatsApp (evolution_api, evolution_postgres e evolution_redis). Que eu usei esse comando no meu computador local e vai usá-lo novamente na VPS para subir o servidor de WhatsApp em produção;
6- Se tiver alguma sugestão que seja escalável, liste estas sugestões. Mas só faça alterações após a minha análise
7- Criar o arquivo vps.md com estes passo a passo
<< 10/12/2026 fim observação >>

<< 16/12/2026 início observação >>
1- Preciso implementar o pagamento através de Pix usando a plataforma asaas,
onde possuo uma conta;
2- Gerar o qrcode e link de copia e cola após o comprador finalizar o pedido;
3- vou precisar que você oriente passo a passo como configurar;
4- o que será preciso de informações que eu preciso ter do asaas
5- as orientações do passo a passo gravar no Pix.md;
5.1- Se houver alguma sugestão escalável pode fazer a sugestão;
6- Não faça nenhuma alteração enquanto eu não autorizar;
<< 16/12/2026 fim da observação >>

<< 16/12/2026 descrição da alteração >>

1. **Sincronização Local ↔ Produção VPS (WhatsApp Evolution API + `systemd` + Caminho `/var/www/suaempresa`):**
   - Corrigido `WhatsAppService::isEnabled()` em `app/Services/WhatsAppService.php` substituindo `filter_var(..., FILTER_VALIDATE_URL)` (que no PHP rejeita hostnames Docker com underscore como `http://evolution_api:8080`) por validação regex compatível com hostnames internos Docker (`urlValida()`), mantendo proteção contra URLs inválidas.
   - Atualizado `deploy/deploy.sh` para usar o caminho real do container na VPS (`/var/www/suaempresa`) como padrão e reiniciar automaticamente o serviço `suaempresa-worker` via `systemctl` após `queue:restart`.
   - Atualizados `vps.md` e `whatsapp.md` com o caminho real `/var/www/suaempresa` e os comandos reais de operação/monitoramento (`suaempresa-worker.service`, `journalctl`, `queue:monitor`).
   - Adicionado teste de regressão em `tests/Feature/PedidosOnlineTest.php` garantindo que `http://evolution_api:8080` seja sempre aceito por `WhatsAppService::isEnabled()`.

2. **Integração Pix Oficial via Asaas API v3 (Modo 1 — Sem CPF via `/v3/pix/qrCodes/static`) + Guia `Pix.md`:**
   - Adicionados blocos `pix` (`PIX_DRIVER=brcode|asaas`) e `asaas` em `config/services.php`, `.env` e `.env.example` (com alerta de aspas simples para a chave `$aact_...`).
   - Criado `app/Services/AsaasPixService.php` implementando `PaymentGatewayInterface` via `Http` nativo do Laravel (headers `access_token` e `User-Agent`, `allowsMultiplePayments: false`, expiração configurável, valor fixo exato e `externalReference`), com rollback limpo em caso de erro de rede/API.
   - Atualizado `app/Providers/AppServiceProvider.php` para alternar automaticamente entre `AsaasPixService` e `PixBrCodeService` conforme `PIX_DRIVER`.
   - Criado `app/Http/Controllers/AsaasWebhookController.php`, rota `POST /api/webhooks/asaas` em `routes/api.php` e método `OrderService::confirmarPagamentoPixPorReferencia()` (validação via `asaas-access-token`, conciliação idempotente por `pixQrCodeId` / `externalReference` nos eventos `PAYMENT_RECEIVED` e `PAYMENT_CONFIRMED`).
   - Atualizado `resources/views/loja/acompanhar.blade.php` para ocultar automaticamente o botão demo de simulação apenas quando `PIX_DRIVER=asaas` em `ASAAS_ENV=production`.
   - Criado o guia passo a passo completo `Pix.md` na raiz do projeto (Sandbox, Produção em `h3.app.br`, Webhook e Troubleshooting) e adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php`.

<< 16/12/2026 fim da alteração >>

<< 17/12/2026 início observação >>
1- Chave de API: h3asaasapi
1.1- Chave cadastrada: [CHAVE_PIX_PRODUCAO_OCULTADA]
1.2- Tipo de chave: aleatória

2- Nome do Webhook no ASAAS: h3asaaswebhook
2.1- URL do Webhook: https://h3.app.br/api/webhooks/asaas
2.2- E-mail: hhernani@gmail.com
2.3- Token de autenticação: [TOKEN_WEBHOOK_PRODUCAO_OCULTADO]
2.4- Chaves de API: '[CHAVE_API_PRODUCAO_OCULTADA]'
2.4- Tipo de Envio: Não sequencial

No sandbox da asaas Webhook:
* Nome do Webhook: Pedidos Online H3 - Pix
* Url do Webhook: https://h3.app.br/api/webhooks/asaas
* Email: hhernani@gmail.com
1- Minhas Chaves: [CHAVE_PIX_SANDBOX_OCULTADA]
1.2- Chaves de Api: 
'[CHAVE_API_SANDBOX_OCULTADA]'
1.3 Token de autenticação: [TOKEN_WEBHOOK_SANDBOX_OCULTADO]

* Faça um teste simulando uma venda e sendo dado baixa via sandbox;
* mostre passo a passo como fazer;
* Não sei como fazer esse teste me ajuda;
<< 17/12/2026 fim observação >>

<< 17/12/2026 descrição da alteração >>

1. **Configuração Asaas Sandbox Local + Isolamento de Testes + Proteção de Credenciais:**
   - Configurado o `.env` local exclusivamente com as credenciais do **Asaas Sandbox** (`PIX_DRIVER=asaas`, `ASAAS_ENV=sandbox`, `ASAAS_API_KEY` protegida entre aspas simples, chave Pix EVP Sandbox e `ASAAS_WEBHOOK_TOKEN` Sandbox). Credenciais de produção não foram gravadas no `.env` local.
   - Ocultadas todas as chaves de API, chaves Pix e tokens de Webhook (Produção e Sandbox) coladas em `observacoes.md` para evitar vazamento ao subir para o GitHub.
   - Adicionadas as variáveis `<env name="PIX_DRIVER" value="brcode"/>` e `<env name="WHATSAPP_ENABLED" value="false"/>` em `phpunit.xml` para garantir que `php artisan test` permaneça 100% determinístico e offline independentemente da configuração do `.env` local.
   - Atualizado `Pix.md` (Seção 3.1) com o guia passo a passo completo para simular uma venda e validar a baixa automática via Webhook no Sandbox (local e VPS `h3.app.br`).
   - Executado teste real ponta a ponta contra `https://api-sandbox.asaas.com/v3/pix/qrCodes/static`: gerado o pedido `#PED-OLQZU` (R$ 0,20) com TXID oficial do Asaas (`HAROLDOH00000002701583ASA`) e EMV Pix Copia e Cola real, validado bloqueio de token inválido no Webhook (`HTTP 401`) e validada baixa automática via `POST /api/webhooks/asaas` (`PAYMENT_RECEIVED` → `HTTP 200`, `pendente` → `pago`).

2. **Reconciliação Automática Asaas Pix + Botão "Verificar Pix" no KDS + Ajuste URL `suaempresa.h3.app.br`:**
   - Adicionados `AsaasPixService::estaAtivo()` e `AsaasPixService::consultarPagamentoRecebido(Pedido $pedido)` em `app/Services/AsaasPixService.php` (consulta oficial `GET /v3/payments?externalReference={ped_codigo}&billingType=PIX` validando status `RECEIVED`/`CONFIRMED`).
   - Criado comando agendado `pix:reconciliar-asaas` em `routes/console.php` rodando a cada 1 minuto (`->everyMinute()->withoutOverlapping()`) como rede de segurança caso algum Webhook falhe por instabilidade temporária.
   - Adicionada rota `POST /admin/api/pedidos/{pedido}/verificar-pix` (`routes/web.php`), action `KdsController::verificarPix()` (com isolamento Multi-Loja) e botão **"Verificar Pix"** no card do KDS (`resources/views/admin/kds.blade.php` + `resources/ts/kds.ts`, ocultando o botão demo de simulação em `ASAAS_ENV=production`).
   - Atualizados `Pix.md` e `vps.md` trocando `h3.app.br` pelo subdomínio real do Caddy (`suaempresa.h3.app.br`) e documentando a reconciliação automática e o diagnóstico do erro `525` Cloudflare/Caddy.
   - Adicionado teste automatizado em `tests/Feature/PedidosOnlineTest.php` cobrindo `pix:reconciliar-asaas` e `POST /admin/api/pedidos/{pedido}/verificar-pix`.

<< 17/12/2026 fim da alteração >>

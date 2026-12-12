@extends('layouts.loja')

@section('title', $loja->col_nome_loja . ' — Peça Online')

@push('vite')
    @vite(['resources/ts/loja.ts'])
@endpush

@section('content')
    {{-- Cabeçalho / Hero Mobile-First --}}
    <header class="store-hero py-4">
        <div class="container">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    @if ($loja->col_logo)
                        <div class="bg-white rounded-4 shadow-sm d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 74px; height: 74px; padding: 6px;">
                            <img src="{{ $loja->col_logo }}"
                                 alt="{{ $loja->col_nome_loja }}"
                                 style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                    @endif
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            @if ($loja->col_aberta)
                                <span class="badge bg-success px-3 py-2 rounded-pill">
                                    <i class="bi bi-circle-fill me-1" style="font-size: 0.55rem;"></i>Aberto agora
                                </span>
                            @else
                                <span class="badge bg-danger px-3 py-2 rounded-pill">
                                    <i class="bi bi-lock-fill me-1"></i>Fechado no momento
                                </span>
                            @endif
                            <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                <i class="bi bi-clock me-1"></i>{{ $loja->col_tempo_preparo_min }}-{{ $loja->col_tempo_preparo_max }} min
                            </span>
                        </div>
                        <h1 class="h3 fw-bold mb-1">{{ $loja->col_nome_loja }}</h1>
                        <p class="mb-2 text-white-50">{{ $loja->col_subtitulo }}</p>
                        <div class="d-flex flex-wrap gap-3 small text-white-50">
                            <span><i class="bi bi-calendar-week me-1"></i>{{ $loja->col_horario_funcionamento }}</span>
                            @if ($loja->pedidoMinimoEfetivo() > 0)
                                <span><i class="bi bi-bag-check me-1"></i>Pedido mínimo: R$ {{ number_format($loja->pedidoMinimoEfetivo(), 2, ',', '.') }}</span>
                            @endif
                            @if ($loja->col_aceita_retirada)
                                <span><i class="bi bi-shop me-1"></i>Retirada no balcão grátis</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light fw-semibold d-none d-md-inline-flex align-items-center gap-2"
                            data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
                        <i class="bi bi-cart3 text-primary"></i>
                        <span>Carrinho (<span class="js-cart-count">0</span>)</span>
                        <span class="badge bg-primary js-cart-total">R$ 0,00</span>
                    </button>
                    <a href="{{ route('admin.kds') }}" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-speedometer2 me-1"></i>Painel Admin
                    </a>
                </div>
            </div>
        </div>
    </header>

    @if (! $loja->col_aberta)
        <div class="bg-danger-subtle border-bottom border-danger-subtle py-2">
            <div class="container text-center text-danger-emphasis small fw-semibold">
                <i class="bi bi-info-circle-fill me-1"></i>
                Estamos fechados no momento ({{ $loja->col_horario_funcionamento }}). Você pode navegar pelo cardápio em modo vitrine!
            </div>
        </div>
    @endif

    {{-- Barra de Busca + Categorias Fixa --}}
    <div class="category-strip py-3 shadow-sm">
        <div class="container">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" id="buscaProduto" class="form-control border-start-0" placeholder="Buscar cerveja, lanche, gelo...">
                        <button type="button" id="btnLimparBusca" class="btn btn-outline-secondary d-none" title="Limpar busca">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-md-8">
                    <div class="d-flex gap-2 overflow-x-auto pb-1">
                        <button type="button" class="btn btn-outline-secondary category-pill active" data-categoria="todas">
                            <i class="bi bi-grid-fill me-1"></i>Todos
                        </button>
                        @foreach ($categorias as $cat)
                            @if ($cat->produtos->isNotEmpty())
                                <button type="button" class="btn btn-outline-secondary category-pill" data-categoria="{{ $cat->id }}">
                                    <i class="bi {{ $cat->cat_icone }} me-1"></i>{{ $cat->cat_nome }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Faixa de Cupons Ativos (Conversão) --}}
    @if ($cuponsAtivosDemo->isNotEmpty())
        <div class="container mt-3">
            <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-0">
                <div class="small fw-semibold">
                    <i class="bi bi-ticket-perforated-fill text-primary me-1"></i>
                    Cupons ativos hoje:
                    @foreach ($cuponsAtivosDemo as $c)
                        <span class="badge bg-dark ms-1">
                            {{ $c->cup_codigo }}
                            ({{ $c->cup_tipo === 'percentual' ? number_format((float) $c->cup_valor, 0) . '% OFF' : 'R$ ' . number_format((float) $c->cup_valor, 2, ',', '.') . ' OFF' }})
                        </span>
                    @endforeach
                </div>
                <span class="small text-muted">Aplique no carrinho antes de finalizar</span>
            </div>
        </div>
    @endif

    {{-- Listagem do Cardápio por Categoria --}}
    <main class="container py-4">
        <div id="semResultadosBusca" class="text-center py-5 d-none">
            <i class="bi bi-search fs-1 text-muted"></i>
            <h5 class="mt-2">Nenhum produto encontrado</h5>
            <p class="text-muted small">Tente outro termo ou limpe os filtros.</p>
        </div>

        @foreach ($categorias as $cat)
            @if ($cat->produtos->isNotEmpty())
                <section class="categoria-section mb-4" data-categoria-id="{{ $cat->id }}">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h5 fw-bold mb-0 d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary p-2 rounded-3">
                                <i class="bi {{ $cat->cat_icone }}"></i>
                            </span>
                            {{ $cat->cat_nome }}
                        </h2>
                        <span class="text-muted small">{{ $cat->produtos->count() }} item(ns)</span>
                    </div>

                    <div class="row g-3">
                        @foreach ($cat->produtos as $produto)
                            @php
                                $disponivel = $produto->disponivel;
                                $temVariacoes = $produto->variacoes->isNotEmpty();
                                $precoExibir = $produto->menor_preco;
                            @endphp
                            <div class="col-12 col-sm-6 col-lg-4 produto-col"
                                 data-search-text="{{ $produto->pro_nome }} {{ $produto->pro_descricao }} {{ $cat->cat_nome }}">
                                <div class="product-card h-100 d-flex flex-column {{ $disponivel ? 'js-open-produto' : 'esgotado' }}"
                                     data-produto-id="{{ $produto->id }}">
                                    @php
                                        $imgSrc = $produto->pro_imagem_url ?: '/images/produtos/smash.svg';
                                        $ehSvgPadrao = str_ends_with(strtolower($imgSrc), '.svg');
                                    @endphp
                                    <div class="position-relative product-thumb-wrap">
                                        <img src="{{ $imgSrc }}"
                                             alt="{{ $produto->pro_nome }}"
                                             class="product-thumb {{ $ehSvgPadrao ? 'is-svg-banner' : '' }}"
                                             loading="lazy">
                                        <div class="position-absolute top-0 end-0 p-2 d-flex flex-wrap gap-1 justify-content-end">
                                            @if ($produto->pro_exige_maioridade)
                                                <span class="badge bg-dark">+18</span>
                                            @endif
                                            @if ($produto->pro_permite_temperatura)
                                                <span class="badge bg-info text-dark"><i class="bi bi-snow2 me-1"></i>Gelada</span>
                                            @endif
                                            @if ($temVariacoes)
                                                <span class="badge bg-warning text-dark">Packs / Opções</span>
                                            @endif
                                        </div>
                                        @if (! $disponivel)
                                            <div class="position-absolute top-50 start-50 translate-middle">
                                                <span class="badge bg-danger fs-6 px-3 py-2 shadow">Esgotado</span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="p-3 d-flex flex-column flex-grow-1">
                                        <h3 class="h6 fw-bold mb-1">{{ $produto->pro_nome }}</h3>
                                        <p class="small text-muted mb-3 flex-grow-1">{{ $produto->pro_descricao }}</p>

                                        <div class="d-flex justify-content-between align-items-end mt-auto">
                                            <div>
                                                @if ($temVariacoes)
                                                    <div class="text-muted" style="font-size: 0.72rem;">A partir de</div>
                                                @endif
                                                <div class="fs-5 fw-bold text-primary">
                                                    R$ {{ number_format($precoExibir, 2, ',', '.') }}
                                                </div>
                                                @if ($produto->pro_controlar_estoque && $disponivel)
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        <i class="bi bi-box-seam me-1"></i>{{ $produto->pro_est_quantidade }} un. em estoque
                                                    </div>
                                                @elseif ($produto->pro_permite_adicionais)
                                                    <div class="text-success" style="font-size: 0.72rem;">
                                                        <i class="bi bi-plus-circle me-1"></i>Personalizável
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($disponivel)
                                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                                    <i class="bi bi-plus-lg me-1"></i>Adicionar
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" disabled>
                                                    Indisponível
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    {{-- Barra Flutuante Mobile do Carrinho --}}
    <div id="mobileCartBar" class="mobile-cart-bar d-none">
        <button type="button" class="btn btn-primary w-100 py-3 px-4 d-flex justify-content-between align-items-center btn-cart-floating"
                data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
            <span class="d-flex align-items-center gap-2 fw-bold">
                <span class="badge bg-white text-primary rounded-pill js-cart-count">0</span>
                <span>Ver meu carrinho</span>
            </span>
            <span class="fw-bold fs-6 js-cart-total">R$ 0,00</span>
        </button>
    </div>

    {{-- Modal de Customização do Produto --}}
    <div class="modal fade" id="produtoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg overflow-hidden">
                <div class="position-relative">
                    <img id="modalProdutoImg" src="" alt="" class="product-modal-img">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark bg-opacity-50 p-2 rounded-circle"
                            data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <h4 id="modalProdutoNome" class="h5 fw-bold mb-1"></h4>
                    <div id="modalProdutoBadges" class="d-flex flex-wrap gap-1 mb-2"></div>
                    <p id="modalProdutoDesc" class="small text-muted mb-3"></p>

                    {{-- Variações / Packs --}}
                    <div id="modalVariacoesWrap" class="mb-3 d-none">
                        <label class="form-label fw-bold small text-uppercase text-muted">Escolha a opção / Pack</label>
                        <div id="modalVariacoesList" class="list-group"></div>
                    </div>

                    {{-- Temperatura (Bebidas) --}}
                    <div id="modalTemperaturaWrap" class="mb-3 d-none">
                        <label class="form-label fw-bold small text-uppercase text-muted">Temperatura da Bebida</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="modal_temperatura" id="tempGelada" value="Gelada" checked>
                            <label class="btn btn-outline-primary" for="tempGelada">
                                <i class="bi bi-snow2 me-1"></i>Gelada
                            </label>
                            <input type="radio" class="btn-check" name="modal_temperatura" id="tempAmbiente" value="Temperatura Ambiente">
                            <label class="btn btn-outline-primary" for="tempAmbiente">
                                <i class="bi bi-thermometer-half me-1"></i>Temperatura Ambiente
                            </label>
                        </div>
                    </div>

                    {{-- Adicionais Pagos --}}
                    <div id="modalAdicionaisWrap" class="mb-3 d-none">
                        <label class="form-label fw-bold small text-uppercase text-muted">Adicionais (Opcional)</label>
                        <div id="modalAdicionaisList" class="list-group"></div>
                    </div>

                    {{-- Observações --}}
                    <div class="mb-2">
                        <label for="modalProdutoObs" class="form-label fw-bold small text-uppercase text-muted">Alguma observação?</label>
                        <input type="text" id="modalProdutoObs" class="form-control" maxlength="255" placeholder="Ex: sem cebola, ponto da carne, mandar copo...">
                    </div>

                    <div id="modalErroEstoque" class="alert alert-danger py-2 small mt-2 mb-0 d-none"></div>
                </div>
                <div class="modal-footer justify-content-between bg-light">
                    <div class="input-group" style="width: 122px;">
                        <button class="btn btn-outline-secondary" type="button" id="btnModalQtdMenos">-</button>
                        <input type="text" id="modalProdutoQtd" class="form-control text-center fw-bold" value="1" readonly>
                        <button class="btn btn-outline-secondary" type="button" id="btnModalQtdMais">+</button>
                    </div>
                    <button type="button" id="btnModalAdicionarCarrinho" class="btn btn-primary fw-bold px-4 flex-grow-1">
                        Adicionar • <span id="modalBtnPreco">R$ 0,00</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal de Trava de Maioridade (+18) --}}
    <div class="modal fade" id="maioridadeModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg text-center p-3">
                <div class="modal-body">
                    <div class="display-5 text-danger mb-2"><i class="bi bi-shield-exclamation"></i></div>
                    <h5 class="fw-bold">Verificação de Maioridade (+18)</h5>
                    <p class="text-muted small mb-4">
                        Este item contém bebida alcoólica. Conforme a legislação brasileira (Lei nº 13.106/2015),
                        a venda e entrega de bebidas alcoólicas é proibida para menores de 18 anos.
                    </p>
                    <div class="d-grid gap-2">
                        <button type="button" id="btnConfirmarMaioridade" class="btn btn-primary fw-bold py-2">
                            Sim, tenho 18 anos ou mais
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Cancelar / Voltar ao cardápio
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Offcanvas do Carrinho Inteligente + Guest Checkout em 2 Etapas (Touch/Tablet Friendly) --}}
    <div class="offcanvas offcanvas-end offcanvas-cart"
         tabindex="-1"
         id="cartOffcanvas"
         data-bs-scroll="true"
         data-bs-backdrop="true">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold">
                <i class="bi bi-cart3 text-primary me-2"></i>Seu Carrinho (<span class="js-cart-count">0</span>)
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body" id="cartOffcanvasBody">
            <div id="cartEmptyState" class="text-center py-5">
                <i class="bi bi-bag-x fs-1 text-muted"></i>
                <p class="mt-2 fw-semibold mb-1">Seu carrinho está vazio</p>
                <p class="small text-muted">Escolha seus produtos no cardápio para começar.</p>
            </div>

            <div id="cartFilledState" class="d-none">
                {{-- Indicador de Etapas (Padrão iFood / Zé Delivery) --}}
                <div class="cart-steps-bar mb-3">
                    <button type="button" id="stepPill1" class="cart-step-pill active">
                        <i class="bi bi-bag-check me-1"></i>1. Carrinho
                    </button>
                    <button type="button" id="stepPill2" class="cart-step-pill">
                        <i class="bi bi-geo-alt me-1"></i>2. Entrega &amp; Pagamento
                    </button>
                </div>

                {{-- ETAPA 1: Revisão de Itens, Upsell e Cupom --}}
                <div id="cartStep1">
                    <div id="cartItemsList" class="mb-3"></div>

                    {{-- Sugestão de Itens Complementares (Upsell) --}}
                    <div id="cartUpsellWrap" class="mb-3 d-none">
                        <div class="small fw-bold text-uppercase text-muted mb-2">
                            <i class="bi bi-stars text-primary me-1"></i>Aproveite e leve também
                        </div>
                        <div id="cartUpsellList" class="d-flex gap-2 overflow-x-auto pb-2"></div>
                    </div>

                    {{-- Cupom de Desconto (exibido apenas quando há cupons ativos, válidos e com saldo de uso) --}}
                    @if ($cuponsAtivosDemo->isNotEmpty())
                        <div class="mb-3 p-2 bg-light rounded-3 border">
                            <label for="inputCupom" class="form-label small fw-bold mb-1">Cupom de desconto</label>
                            <div class="input-group">
                                <input type="text"
                                       id="inputCupom"
                                       class="form-control text-uppercase"
                                       style="font-size: 16px;"
                                       inputmode="text"
                                       autocapitalize="characters"
                                       enterkeyhint="done"
                                       placeholder="Ex: {{ $cuponsAtivosDemo->first()->cup_codigo }}">
                                <button class="btn btn-outline-primary fw-semibold" type="button" id="btnAplicarCupom">Aplicar</button>
                            </div>
                            <div id="cupomFeedback" class="small mt-1"></div>
                        </div>
                    @endif

                    <div class="bg-light rounded-3 p-3 border mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal dos itens</span>
                            <span id="resumoSubtotalStep1" class="fw-semibold">R$ 0,00</span>
                        </div>
                        <div id="rowResumoDescontoStep1" class="d-flex justify-content-between mb-1 text-success d-none">
                            <span>Cupom (<span id="resumoCupomLabelStep1"></span>)</span>
                            <span id="resumoDescontoStep1" class="fw-semibold">- R$ 0,00</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            A taxa de entrega ou retirada grátis será calculada na próxima etapa.
                        </div>
                    </div>

                    <div id="alertaPedidoMinimoStep1" class="alert alert-warning py-2 small d-none"></div>

                    <button type="button" id="btnIrParaCheckout" class="btn btn-primary w-100 py-3 fw-bold fs-6">
                        Continuar para Entrega e Pagamento <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>

                {{-- ETAPA 2: Dados do Cliente, Entrega e Pagamento (Touch/Tablet Optimized) --}}
                <div id="cartStep2" class="d-none">
                    <button type="button" id="btnVoltarParaCarrinho" class="btn btn-sm btn-outline-secondary mb-3">
                        <i class="bi bi-arrow-left me-1"></i>Voltar para os itens
                    </button>

                    <form id="formCheckout" class="checkout-form" novalidate>
                        <h6 class="fw-bold border-bottom pb-2 mb-3">
                            <i class="bi bi-person-check text-primary me-1"></i>1. Seus Dados (Sem cadastro!)
                        </h6>
                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1" for="checkoutNome">Seu Nome *</label>
                                <input type="text"
                                       id="checkoutNome"
                                       class="form-control"
                                       inputmode="text"
                                       autocomplete="name"
                                       autocapitalize="words"
                                       enterkeyhint="next"
                                       required
                                       placeholder="Ex: João Silva">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1" for="checkoutWhatsapp">WhatsApp *</label>
                                <input type="tel"
                                       id="checkoutWhatsapp"
                                       class="form-control"
                                       inputmode="tel"
                                       autocomplete="tel"
                                       enterkeyhint="next"
                                       required
                                       placeholder="(92) 99999-9999">
                            </div>
                        </div>

                        <h6 class="fw-bold border-bottom pb-2 mb-3">
                            <i class="bi bi-geo-alt text-primary me-1"></i>2. Entrega ou Retirada
                        </h6>
                        <div class="btn-group w-100 mb-3" role="group">
                            <input type="radio" class="btn-check" name="tipo_entrega" id="entregaDelivery" value="delivery" checked>
                            <label class="btn btn-outline-primary py-2 fw-semibold" for="entregaDelivery">
                                <i class="bi bi-bicycle me-1"></i>Entrega (Delivery)
                            </label>
                            @if ($loja->col_aceita_retirada)
                                <input type="radio" class="btn-check" name="tipo_entrega" id="entregaRetirada" value="retirada">
                                <label class="btn btn-outline-primary py-2 fw-semibold" for="entregaRetirada">
                                    <i class="bi bi-shop me-1"></i>Retirar no Balcão (Grátis)
                                </label>
                            @endif
                        </div>

                        <div id="avisoRetiradaBalcao" class="alert alert-info py-2 small d-none">
                            <i class="bi bi-shop me-1"></i>Retirada em: <strong>{{ $loja->col_endereco_loja }}</strong>
                        </div>

                        <div id="camposEnderecoDelivery" class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1" for="checkoutBairro">Bairro *</label>
                                <select id="checkoutBairro" class="form-select">
                                    <option value="">Selecione seu bairro...</option>
                                    @foreach ($bairros as $b)
                                        <option value="{{ $b->id }}">
                                            {{ $b->bai_nome }} — R$ {{ number_format((float) $b->bai_taxa_entrega, 2, ',', '.') }} (~{{ $b->bai_tempo_estimado_min }} min)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-8">
                                <label class="form-label small fw-semibold mb-1" for="checkoutRua">Rua / Avenida *</label>
                                <input type="text"
                                       id="checkoutRua"
                                       class="form-control"
                                       inputmode="text"
                                       autocomplete="street-address"
                                       enterkeyhint="next"
                                       placeholder="Rua das Flores">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1" for="checkoutNumero">Número *</label>
                                <input type="text"
                                       id="checkoutNumero"
                                       class="form-control"
                                       inputmode="text"
                                       enterkeyhint="next"
                                       placeholder="123">
                            </div>
                            <div class="col-6">
                                <input type="text"
                                       id="checkoutComplemento"
                                       class="form-control"
                                       inputmode="text"
                                       enterkeyhint="next"
                                       placeholder="Apto / Bloco">
                            </div>
                            <div class="col-6">
                                <input type="text"
                                       id="checkoutReferencia"
                                       class="form-control"
                                       inputmode="text"
                                       enterkeyhint="next"
                                       placeholder="Referência">
                            </div>
                        </div>

                        <h6 class="fw-bold border-bottom pb-2 mb-3">
                            <i class="bi bi-wallet2 text-primary me-1"></i>3. Forma de Pagamento
                        </h6>
                        <div class="d-grid gap-2 mb-3">
                            <label class="border rounded-3 p-2 d-flex align-items-center gap-2 bg-white">
                                <input type="radio" name="forma_pagamento" value="pix" class="form-check-input mt-0" checked>
                                <div>
                                    <div class="fw-semibold small"><i class="bi bi-qr-code text-success me-1"></i>Pix (QR Code &amp; Copia e Cola)</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Aprovação automática instantânea</div>
                                </div>
                            </label>
                            <label class="border rounded-3 p-2 d-flex align-items-center gap-2 bg-white">
                                <input type="radio" name="forma_pagamento" value="cartao_entrega" class="form-check-input mt-0">
                                <div>
                                    <div class="fw-semibold small"><i class="bi bi-credit-card text-primary me-1"></i>Cartão na Entrega (Maquininha)</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Crédito ou débito na porta</div>
                                </div>
                            </label>
                            <label class="border rounded-3 p-2 d-flex align-items-center gap-2 bg-white">
                                <input type="radio" name="forma_pagamento" value="dinheiro" class="form-check-input mt-0">
                                <div>
                                    <div class="fw-semibold small"><i class="bi bi-cash-coin text-warning me-1"></i>Dinheiro na Entrega</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Informe o troco abaixo</div>
                                </div>
                            </label>
                        </div>

                        <div id="campoTrocoWrap" class="mb-3 p-2 bg-warning-subtle rounded-3 d-none">
                            <label for="checkoutTrocoPara" class="form-label small fw-bold mb-1">Troco para quanto? (R$) *</label>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   id="checkoutTrocoPara"
                                   class="form-control"
                                   inputmode="decimal"
                                   enterkeyhint="done"
                                   placeholder="Ex: 100.00">
                            <div id="trocoFeedback" class="small mt-1"></div>
                        </div>

                        <div class="mb-3">
                            <textarea id="checkoutObs"
                                      rows="2"
                                      class="form-control"
                                      enterkeyhint="done"
                                      placeholder="Observação geral do pedido (opcional)"></textarea>
                        </div>

                        <div id="checkoutMaioridadeBox" class="form-check mb-3 p-2 ps-4 bg-dark text-white rounded-3 d-none">
                            <input class="form-check-input" type="checkbox" id="checkoutConfirmouMaioridade">
                            <label class="form-check-label small" for="checkoutConfirmouMaioridade">
                                Declaro ser maior de <strong>18 anos</strong> para compra de bebidas alcoólicas.
                            </label>
                        </div>

                        {{-- Resumo dos Valores --}}
                        <div class="bg-light rounded-3 p-3 border mb-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal</span>
                                <span id="resumoSubtotal" class="fw-semibold">R$ 0,00</span>
                            </div>
                            <div id="rowResumoDesconto" class="d-flex justify-content-between mb-1 text-success d-none">
                                <span>Cupom (<span id="resumoCupomLabel"></span>)</span>
                                <span id="resumoDesconto" class="fw-semibold">- R$ 0,00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Taxa de Entrega</span>
                                <span id="resumoTaxa" class="fw-semibold">R$ 0,00</span>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 fs-6 fw-bold">
                                <span>Total</span>
                                <span id="resumoTotal" class="text-primary">R$ 0,00</span>
                            </div>
                        </div>

                        <div id="alertaPedidoMinimo" class="alert alert-warning py-2 small d-none"></div>
                        <div id="checkoutErroBox" class="alert alert-danger py-2 small d-none"></div>

                        <button type="submit" id="btnFinalizarPedido" class="btn btn-primary w-100 py-3 fw-bold fs-6">
                            <i class="bi bi-check2-circle me-1"></i>Finalizar Pedido
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $lojaBootConfig = [
            'loja_id' => $loja->id,
            'loja_slug' => $loja->col_slug,
            'aberta' => $loja->col_aberta,
            'pedido_minimo' => $loja->pedidoMinimoEfetivo(),
            'aceita_retirada' => $loja->col_aceita_retirada,
            'exibir_upsell' => (bool) $loja->col_exibir_upsell,
            'csrf_token' => csrf_token(),
            'url_validar_cupom' => route('api.cupons.validar', [], false),
            'url_criar_pedido' => route('api.pedidos.criar', [], false),
            'produtos' => $catalogoJson,
            'bairros' => $bairros->map(fn ($b) => [
                'id' => $b->id,
                'nome' => $b->bai_nome,
                'taxa_entrega' => (float) $b->bai_taxa_entrega,
                'tempo_estimado_min' => $b->bai_tempo_estimado_min,
            ])->values(),
        ];
    @endphp
    <script>
        window.LOJA_CONFIG = @json($lojaBootConfig);
    </script>
@endpush

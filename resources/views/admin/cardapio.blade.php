@extends('layouts.admin')

@section('title', 'Gestão de Cardápio & Estoque')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0"><i class="bi bi-box-seam-fill text-primary me-2"></i>Cardápio &amp; Estoque</h1>
            <div class="small text-muted">
                Pause itens em falta com 1 clique, habilite/desabilite <strong>Adicionais Pagos</strong> e configure sugestões contextuais de <strong>"Aproveite e leve também"</strong>.
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btnAbrirAbaCategorias" class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="bi bi-folder-plus me-1"></i>Gerenciar Categorias
            </button>
            <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNovoProduto">
                <i class="bi bi-plus-lg me-1"></i>Novo Produto
            </button>
        </div>
    </div>

    {{-- Abas: Produtos & Estoque | Categorias --}}
    <ul class="nav nav-tabs mb-3" id="cardapioTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $abaAtiva === 'produtos' ? 'active' : '' }}"
                    id="tab-produtos-btn"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-produtos"
                    type="button"
                    role="tab"
                    aria-controls="pane-produtos"
                    aria-selected="{{ $abaAtiva === 'produtos' ? 'true' : 'false' }}">
                <i class="bi bi-box-seam me-1"></i>Produtos &amp; Estoque
                <span class="badge bg-light text-dark border ms-1" id="contadorProdutosTab">{{ $produtos->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $abaAtiva === 'categorias' ? 'active' : '' }}"
                    id="tab-categorias-btn"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-categorias"
                    type="button"
                    role="tab"
                    aria-controls="pane-categorias"
                    aria-selected="{{ $abaAtiva === 'categorias' ? 'true' : 'false' }}">
                <i class="bi bi-tags me-1"></i>Categorias
                <span class="badge bg-light text-dark border ms-1" id="contadorCategoriasTab">{{ $categorias->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="cardapioTabContent">
        {{-- Aba 1: Produtos & Estoque --}}
        <div class="tab-pane fade {{ $abaAtiva === 'produtos' ? 'show active' : '' }}" id="pane-produtos" role="tabpanel" aria-labelledby="tab-produtos-btn">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaProduto" class="form-control" placeholder="Filtrar produto por nome...">
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <select id="filtroCategoriaProduto" class="form-select form-select-sm">
                                <option value="">Todas as categorias</option>
                                @foreach ($categorias as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->cat_nome }}{{ $c->cat_ativa ? '' : ' (Pausada)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 d-flex align-items-center gap-2">
                            <select id="filtroStatusProduto" class="form-select form-select-sm">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="pausado">Pausado</option>
                            </select>
                            <span class="badge bg-light text-dark border text-nowrap" id="contadorProdutos">{{ $produtos->count() }} item(ns)</span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Preço Base</th>
                                <th>Regras &amp; Controles Rápidos (1 clique)</th>
                                <th>Estoque (Base)</th>
                                <th class="text-center">Ativo / Pausar</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($produtos as $p)
                                @php
                                    $totalAdd = $p->adicionais->count();
                                    $ativosAdd = $p->adicionais->where('pra_ativo', true)->count();
                                    $qtdUpsells = $p->upsells->where('pru_ativo', true)->count();
                                @endphp
                                <tr class="js-produto-row"
                                    data-nome="{{ mb_strtolower($p->pro_nome) }}"
                                    data-categoria-id="{{ $p->pro_categoria_id }}"
                                    data-status="{{ $p->pro_ativo ? 'ativo' : 'pausado' }}">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $p->pro_imagem_url ?: '/images/produtos/smash.svg' }}" alt="" class="rounded border bg-white" style="width: 56px; height: 56px; object-fit: contain; padding: 2px;">
                                            <div>
                                                <div class="fw-bold small">{{ $p->pro_nome }}</div>
                                                <div class="text-muted" style="font-size: 0.74rem;">
                                                    @if ($p->variacoes->isNotEmpty())
                                                        <span>{{ $p->variacoes->count() }} opção(ões)/packs</span>
                                                    @endif
                                                    @if ($qtdUpsells > 0)
                                                        <span class="{{ $p->variacoes->isNotEmpty() ? 'ms-2' : '' }} text-primary">
                                                            <i class="bi bi-stars"></i> {{ $qtdUpsells }} sugestão(ões)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">
                                        {{ $p->categoria?->cat_nome }}
                                        @if ($p->categoria && ! $p->categoria->cat_ativa)
                                            <span class="badge bg-secondary ms-1">Pausada</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-primary small">R$ {{ number_format((float) $p->pro_preco, 2, ',', '.') }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            @if ($p->pro_controlar_estoque)
                                                <span class="badge bg-info-subtle text-info-emphasis">Estoque Rígido</span>
                                            @else
                                                <span class="badge bg-light text-dark border">Feito na Hora</span>
                                            @endif
                                            @if ($p->pro_exige_maioridade)
                                                <span class="badge bg-dark">+18</span>
                                            @endif
                                            @if ($p->pro_permite_temperatura)
                                                <span class="badge bg-primary-subtle text-primary-emphasis">Gelada/Amb</span>
                                            @endif

                                            {{-- Toggle rápido 1 clique: Adicionais Pagos --}}
                                            <button type="button"
                                                    class="btn btn-sm py-0 px-2 js-toggle-adicionais {{ $p->pro_permite_adicionais ? 'btn-success' : 'btn-outline-secondary' }}"
                                                    style="font-size: 0.72rem;"
                                                    data-id="{{ $p->id }}"
                                                    title="Clique para habilitar ou desabilitar Adicionais Pagos neste produto">
                                                <i class="bi {{ $p->pro_permite_adicionais ? 'bi-plus-circle-fill' : 'bi-slash-circle' }} me-1"></i>
                                                <span class="js-label-adicionais">
                                                    {{ $p->pro_permite_adicionais ? "Adicionais ON ({$ativosAdd}/{$totalAdd})" : 'Adicionais OFF' }}
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($p->pro_controlar_estoque)
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-estoque-btn" data-id="{{ $p->id }}" data-delta="-1">-1</button>
                                                <span id="est-val-{{ $p->id }}" class="badge fs-6 {{ $p->pro_est_quantidade <= 6 ? 'bg-danger' : ($p->pro_est_quantidade <= 12 ? 'bg-warning text-dark' : 'bg-success') }}">
                                                    {{ $p->pro_est_quantidade }}
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-estoque-btn" data-id="{{ $p->id }}" data-delta="1">+1</button>
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 js-estoque-btn" data-id="{{ $p->id }}" data-delta="12" title="Repor fardo (+12)">+12</button>
                                            </div>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block">
                                            <input class="form-check-input js-toggle-produto" type="checkbox" role="switch"
                                                   data-id="{{ $p->id }}" {{ $p->pro_ativo ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditarProduto{{ $p->id }}" title="Editar produto, adicionais e sugestões">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.cardapio.produtos.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Excluir este produto?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Aba 2: Gestão de Categorias (Padrão Cupons / Motoboys) --}}
        <div class="tab-pane fade {{ $abaAtiva === 'categorias' ? 'show active' : '' }}" id="pane-categorias" role="tabpanel" aria-labelledby="tab-categorias-btn">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-tags-fill text-primary me-2"></i>Gestão de Categorias do Cardápio</span>
                    <span class="badge bg-light text-dark border" id="contadorCategorias">{{ $categorias->count() }} categoria(s)</span>
                </div>
                <div class="card-body">
                    {{-- Cadastro rápido de nova categoria --}}
                    <form method="POST" action="{{ route('admin.cardapio.categorias.store') }}" class="row g-2 mb-3 align-items-center">
                        @csrf
                        <div class="col-12 col-md-4">
                            <input type="text" id="novaCategoriaNome" name="nome" class="form-control form-control-sm" placeholder="Nome da nova categoria *" maxlength="80" required>
                        </div>
                        <div class="col-8 col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white text-primary">
                                    <i id="novaCategoriaIconePreview" class="bi bi-cup-straw"></i>
                                </span>
                                <select id="novaCategoriaIcone" name="icone" class="form-select form-select-sm">
                                    @foreach ($iconesCategorias as $iconeClasse => $iconeLabel)
                                        <option value="{{ $iconeClasse }}">{{ $iconeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <input type="number" min="0" max="999" name="ordem" class="form-control form-control-sm" placeholder="Ordem" value="{{ ((int) $categorias->max('cat_ordem')) + 1 }}" title="Ordem de exibição na vitrine">
                        </div>
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Criar</button>
                        </div>
                    </form>

                    {{-- Busca rápida por Nome e Filtro por Status --}}
                    <div class="row g-2 mb-3">
                        <div class="col-7 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaCategoria" class="form-control" placeholder="Filtrar categoria por nome...">
                            </div>
                        </div>
                        <div class="col-5 col-md-3">
                            <select id="filtroStatusCategoria" class="form-select form-select-sm">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="pausado">Pausado</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Categoria</th>
                                    <th>Produtos</th>
                                    <th>Ordem</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaCategoriasBody">
                                @forelse ($categorias as $c)
                                    <tr class="js-categoria-row"
                                        data-nome="{{ mb_strtolower($c->cat_nome) }}"
                                        data-status="{{ $c->cat_ativa ? 'ativo' : 'pausado' }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="rounded bg-light border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="bi {{ $c->cat_icone ?: 'bi-tag' }}"></i>
                                                </span>
                                                <div>
                                                    <div class="fw-semibold">{{ $c->cat_nome }}</div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $c->cat_slug }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $c->produtos_count }} produto(s)</span>
                                        </td>
                                        <td>{{ $c->cat_ordem }}</td>
                                        <td>
                                            <span class="badge {{ $c->cat_ativa ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $c->cat_ativa ? 'Ativo' : 'Pausado' }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="{{ route('admin.cardapio.categorias.toggle', $c) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Pausar">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-categoria"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarCategoria"
                                                    data-action="{{ route('admin.cardapio.categorias.update', $c) }}"
                                                    data-nome="{{ $c->cat_nome }}"
                                                    data-icone="{{ $c->cat_icone ?: 'bi-tag' }}"
                                                    data-ordem="{{ $c->cat_ordem }}"
                                                    data-ativa="{{ $c->cat_ativa ? '1' : '0' }}"
                                                    title="Alterar categoria">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            Nenhuma categoria cadastrada.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mt-2">
                        <i class="bi bi-info-circle me-1"></i>Ao <strong>pausar</strong> uma categoria, ela e seus produtos deixam de aparecer imediatamente na vitrine pública, preservando todos os cadastros.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modais de Edição por Produto --}}
    @foreach ($produtos as $p)
        @php
            $upsellsSelecionados = $p->upsells->where('pru_ativo', true)->pluck('pru_sugestao_produto_id')->all();
        @endphp
        <div class="modal fade" id="modalEditarProduto{{ $p->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <form method="POST" action="{{ route('admin.cardapio.produtos.update', $p) }}" enctype="multipart/form-data" class="modal-content">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="variacoes_estruturado" value="1">
                    <input type="hidden" name="adicionais_estruturado" value="1">
                    <input type="hidden" name="upsells_sync" value="1">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Editar: {{ $p->pro_nome }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Nome do Produto *</label>
                                <input type="text" name="nome" class="form-control" value="{{ $p->pro_nome }}" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Categoria *</label>
                                <select name="categoria_id" class="form-select" required>
                                    @foreach ($categorias as $c)
                                        <option value="{{ $c->id }}" {{ $p->pro_categoria_id === $c->id ? 'selected' : '' }}>{{ $c->cat_nome }}{{ $c->cat_ativa ? '' : ' (Pausada)' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Descrição</label>
                                <textarea name="descricao" rows="2" class="form-control">{{ $p->pro_descricao }}</textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Preço Base (R$) *</label>
                                <input type="number" step="0.01" min="0" name="preco" class="form-control" value="{{ $p->pro_preco }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Qtd. em Estoque (un.)</label>
                                <input type="number" min="0" name="est_quantidade" class="form-control" value="{{ $p->pro_est_quantidade }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Imagem / Ilustração</label>
                                <select name="imagem_url" class="form-select js-imagem-select" data-preview="#previewImg{{ $p->id }}">
                                    @if ($p->pro_imagem_url && ! array_key_exists($p->pro_imagem_url, $imagensDisponiveis))
                                        <option value="{{ $p->pro_imagem_url }}" selected>Foto enviada atual (manter)</option>
                                    @endif
                                    @foreach ($imagensDisponiveis as $url => $label)
                                        <option value="{{ $url }}" {{ $p->pro_imagem_url === $url ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                    <img id="previewImg{{ $p->id }}"
                                         src="{{ $p->pro_imagem_url ?: '/images/produtos/smash.svg' }}"
                                         alt="Preview"
                                         class="rounded border bg-white flex-shrink-0"
                                         style="width: 84px; height: 84px; object-fit: contain; padding: 4px;">
                                    <div class="flex-grow-1">
                                        <label class="form-label small fw-semibold mb-1">Enviar nova foto do produto (opcional)</label>
                                        <input type="file"
                                               name="imagem_upload"
                                               class="form-control form-control-sm js-imagem-upload"
                                               data-preview="#previewImg{{ $p->id }}"
                                               accept="image/jpeg,image/png,image/webp">
                                        <div class="form-text mb-0">JPG, PNG ou WebP até 5 MB — otimizada automaticamente para carregamento rápido.</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border small">
                                    <label class="form-check"><input type="checkbox" name="ativo" value="1" class="form-check-input" {{ $p->pro_ativo ? 'checked' : '' }}> Ativo</label>
                                    <label class="form-check"><input type="checkbox" name="controlar_estoque" value="1" class="form-check-input" {{ $p->pro_controlar_estoque ? 'checked' : '' }}> Controlar Estoque</label>
                                    <label class="form-check"><input type="checkbox" name="exige_maioridade" value="1" class="form-check-input" {{ $p->pro_exige_maioridade ? 'checked' : '' }}> Bebida Alcoólica (+18)</label>
                                    <label class="form-check"><input type="checkbox" name="permite_temperatura" value="1" class="form-check-input" {{ $p->pro_permite_temperatura ? 'checked' : '' }}> Seletor Gelada/Ambiente</label>
                                    <label class="form-check">
                                        <input type="checkbox" name="permite_adicionais" value="1" class="form-check-input js-adicionais-toggle"
                                               data-target="#adicionaisBox{{ $p->id }}"
                                               id="chkPermiteAdd{{ $p->id }}"
                                               {{ $p->pro_permite_adicionais ? 'checked' : '' }}>
                                        <strong>Permitir Adicionais Pagos</strong>
                                    </label>
                                </div>
                            </div>

                            {{-- Variações / Packs estruturados (preservam ID e suportam pausa individual prv_ativo) --}}
                            <div class="col-12">
                                <div class="border rounded p-3 bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-bold mb-0">
                                            <i class="bi bi-boxes text-primary me-1"></i>Variações / Packs (IDs preservados ao salvar)
                                        </label>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 js-add-variacao-row"
                                                data-list="#listaVariacoes{{ $p->id }}">
                                            <i class="bi bi-plus-lg me-1"></i>Nova Opção
                                        </button>
                                    </div>
                                    <div id="listaVariacoes{{ $p->id }}" class="d-flex flex-column gap-2" data-next-idx="{{ $p->variacoes->count() }}">
                                        @foreach ($p->variacoes as $vIdx => $var)
                                            <div class="row g-2 align-items-center js-variacao-row">
                                                <input type="hidden" name="variacoes[{{ $vIdx }}][id]" value="{{ $var->id }}">
                                                <div class="col-5">
                                                    <input type="text" name="variacoes[{{ $vIdx }}][nome]" class="form-control form-control-sm" value="{{ $var->prv_nome }}" placeholder="Ex: Pack com 6">
                                                </div>
                                                <div class="col-2">
                                                    <input type="number" step="0.01" min="0" name="variacoes[{{ $vIdx }}][preco]" class="form-control form-control-sm" value="{{ $var->prv_preco }}" placeholder="R$">
                                                </div>
                                                <div class="col-2">
                                                    <input type="number" min="1" name="variacoes[{{ $vIdx }}][fator_estoque]" class="form-control form-control-sm" value="{{ $var->prv_fator_estoque }}" title="Fator de baixa no estoque (un.)" placeholder="Fator">
                                                </div>
                                                <div class="col-2">
                                                    <div class="form-check form-switch mb-0">
                                                        <input type="checkbox"
                                                               name="variacoes[{{ $vIdx }}][ativo]"
                                                               value="1"
                                                               class="form-check-input js-toggle-variacao-item"
                                                               data-variacao-id="{{ $var->id }}"
                                                               {{ $var->prv_ativo ? 'checked' : '' }}>
                                                        <label class="form-check-label small js-var-status-label {{ $var->prv_ativo ? 'text-success fw-semibold' : 'text-muted' }}">
                                                            {{ $var->prv_ativo ? 'Ativo' : 'Pausado' }}
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-1 text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 js-rm-variacao-row" title="Remover">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="form-text mt-2">
                                        Colunas: <strong>Nome</strong> | <strong>Preço (R$)</strong> | <strong>Fator Estoque (un.)</strong> | <strong>Ativo/Pausado</strong>. Editar nunca quebra carrinhos abertos nem o histórico de pedidos.
                                    </div>
                                </div>
                            </div>

                            {{-- Adicionais Pagos com pausa individual (pra_ativo) e ocultação dinâmica --}}
                            <div class="col-12" id="adicionaisBox{{ $p->id }}">
                                <div class="border rounded p-3 bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-bold mb-0">
                                            <i class="bi bi-plus-circle text-success me-1"></i>Adicionais Pagos deste Produto
                                        </label>
                                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 js-add-adicional-row {{ $p->pro_permite_adicionais ? '' : 'd-none' }}"
                                                data-list="#listaAdicionais{{ $p->id }}">
                                            <i class="bi bi-plus-lg me-1"></i>Novo Adicional
                                        </button>
                                    </div>

                                    <div class="alert alert-secondary py-2 small mb-0 js-adicionais-disabled-msg {{ $p->pro_permite_adicionais ? 'd-none' : '' }}">
                                        <i class="bi bi-eye-slash me-1"></i>Adicionais pagos estão <strong>desabilitados</strong> para este produto. Marque <strong>"Permitir Adicionais Pagos"</strong> acima para configurar ou exibir na loja.
                                    </div>

                                    <div class="js-adicionais-body {{ $p->pro_permite_adicionais ? '' : 'd-none' }}">
                                        <div id="listaAdicionais{{ $p->id }}" class="d-flex flex-column gap-2" data-next-idx="{{ $p->adicionais->count() }}">
                                            @foreach ($p->adicionais as $idx => $add)
                                                <div class="row g-2 align-items-center js-adicional-row">
                                                    <input type="hidden" name="adicionais[{{ $idx }}][id]" value="{{ $add->id }}">
                                                    <div class="col-5">
                                                        <input type="text" name="adicionais[{{ $idx }}][nome]" class="form-control form-control-sm" value="{{ $add->pra_nome }}" placeholder="Ex: Bacon Extra">
                                                    </div>
                                                    <div class="col-3">
                                                        <input type="number" step="0.01" min="0" name="adicionais[{{ $idx }}][preco]" class="form-control form-control-sm" value="{{ $add->pra_preco }}" placeholder="R$">
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="form-check form-switch mb-0">
                                                            <input type="checkbox"
                                                                   name="adicionais[{{ $idx }}][ativo]"
                                                                   value="1"
                                                                   class="form-check-input js-toggle-adicional-item"
                                                                   data-adicional-id="{{ $add->id }}"
                                                                   {{ $add->pra_ativo ? 'checked' : '' }}>
                                                            <label class="form-check-label small js-add-status-label {{ $add->pra_ativo ? 'text-success fw-semibold' : 'text-muted' }}">
                                                                {{ $add->pra_ativo ? 'Ativo' : 'Pausado' }}
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-1 text-end">
                                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 js-rm-adicional-row" title="Remover">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="form-text mt-2">
                                            Use o interruptor ao lado de cada adicional para <strong>pausar/reativar</strong> individualmente em 1 clique sem apagar o preço.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Upsell Contextual por Produto ("Aproveite e leve também") --}}
                            <div class="col-12">
                                <div class="border rounded p-3 bg-light-subtle">
                                    <label class="form-label small fw-bold mb-1">
                                        <i class="bi bi-stars text-primary me-1"></i>"Aproveite e leve também" — Sugestões específicas para este produto
                                    </label>
                                    <div class="small text-muted mb-2">
                                        Marque os produtos que devem ser sugeridos no carrinho quando o cliente escolher <strong>{{ $p->pro_nome }}</strong>. Se deixar vazio, nenhum item será sugerido para este produto.
                                    </div>
                                    <div class="row g-1" style="max-height: 155px; overflow-y: auto;">
                                        @foreach ($produtos as $candidato)
                                            @if ($candidato->id !== $p->id)
                                                <div class="col-12 col-sm-6">
                                                    <label class="form-check small border rounded px-2 py-1 bg-white d-flex align-items-center gap-2">
                                                        <input type="checkbox"
                                                               name="upsells_ids[]"
                                                               value="{{ $candidato->id }}"
                                                               class="form-check-input mt-0"
                                                               {{ in_array($candidato->id, $upsellsSelecionados, true) ? 'checked' : '' }}>
                                                        <span class="text-truncate">{{ $candidato->pro_nome }}</span>
                                                        <span class="ms-auto text-muted" style="font-size: 0.72rem;">R$ {{ number_format((float) $candidato->pro_preco, 2, ',', '.') }}</span>
                                                    </label>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary fw-semibold">Salvar Alterações</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Modal Novo Produto --}}
    <div class="modal fade" id="modalNovoProduto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('admin.cardapio.produtos.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="upsells_sync" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Cadastrar Novo Produto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nome do Produto *</label>
                            <input type="text" name="nome" class="form-control" required placeholder="Ex: Stella Artois Long Neck 330ml">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Categoria *</label>
                            <select name="categoria_id" class="form-select" required>
                                @foreach ($categorias as $c)
                                    <option value="{{ $c->id }}">{{ $c->cat_nome }}{{ $c->cat_ativa ? '' : ' (Pausada)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Descrição</label>
                            <textarea name="descricao" rows="2" class="form-control"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Preço Base (R$) *</label>
                            <input type="number" step="0.01" min="0" name="preco" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Estoque Inicial (un.)</label>
                            <input type="number" min="0" name="est_quantidade" class="form-control" value="24">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ilustração Padrão</label>
                            <select name="imagem_url" class="form-select js-imagem-select" data-preview="#previewImgNovo">
                                @foreach ($imagensDisponiveis as $url => $label)
                                    <option value="{{ $url }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                <img id="previewImgNovo"
                                     src="/images/produtos/heineken.svg"
                                     alt="Preview"
                                     class="rounded border bg-white flex-shrink-0"
                                     style="width: 84px; height: 84px; object-fit: contain; padding: 4px;">
                                <div class="flex-grow-1">
                                    <label class="form-label small fw-semibold mb-1">Ou enviar foto do produto (opcional)</label>
                                    <input type="file"
                                           name="imagem_upload"
                                           class="form-control form-control-sm js-imagem-upload"
                                           data-preview="#previewImgNovo"
                                           accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text mb-0">JPG, PNG ou WebP até 5 MB — otimizada automaticamente para carregamento rápido.</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border small">
                                <label class="form-check"><input type="checkbox" name="ativo" value="1" class="form-check-input" checked> Ativo</label>
                                <label class="form-check"><input type="checkbox" name="controlar_estoque" value="1" class="form-check-input"> Controlar Estoque</label>
                                <label class="form-check"><input type="checkbox" name="exige_maioridade" value="1" class="form-check-input"> Bebida Alcoólica (+18)</label>
                                <label class="form-check"><input type="checkbox" name="permite_temperatura" value="1" class="form-check-input"> Seletor Gelada/Ambiente</label>
                                <label class="form-check">
                                    <input type="checkbox" name="permite_adicionais" value="1" class="form-check-input js-adicionais-toggle" data-target="#adicionaisBoxNovo">
                                    <strong>Permitir Adicionais Pagos</strong>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Variações / Packs (<code>Nome | Preço | FatorEstoque</code>)</label>
                            <textarea name="variacoes_texto" rows="3" class="form-control font-monospace small" placeholder="Unidade | 8.50 | 1&#10;Pack c/ 6 | 47.90 | 6"></textarea>
                        </div>
                        <div class="col-md-6" id="adicionaisBoxNovo">
                            <label class="form-label small fw-semibold">Adicionais Pagos (<code>Nome | Preço</code>)</label>
                            <div class="alert alert-secondary py-2 small mb-0 js-adicionais-disabled-msg">
                                Marque <strong>"Permitir Adicionais Pagos"</strong> acima para cadastrar adicionais.
                            </div>
                            <div class="js-adicionais-body d-none">
                                <textarea name="adicionais_texto" rows="3" class="form-control font-monospace small" placeholder="Bacon Extra | 6.00"></textarea>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold mb-1">
                                <i class="bi bi-stars text-primary me-1"></i>"Aproveite e leve também" — Sugestões específicas (opcional)
                            </label>
                            <div class="row g-1" style="max-height: 130px; overflow-y: auto;">
                                @foreach ($produtos as $candidato)
                                    <div class="col-12 col-sm-6">
                                        <label class="form-check small border rounded px-2 py-1 bg-white d-flex align-items-center gap-2">
                                            <input type="checkbox" name="upsells_ids[]" value="{{ $candidato->id }}" class="form-check-input mt-0">
                                            <span class="text-truncate">{{ $candidato->pro_nome }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Cadastrar Produto</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Único Reutilizável de Edição de Categoria --}}
    <div class="modal fade" id="modalEditarCategoria" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formEditarCategoria" action="" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-tags-fill text-primary me-1"></i>Alterar Categoria
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="editCategoriaNome" class="form-label small fw-semibold">Nome da Categoria *</label>
                            <input type="text" id="editCategoriaNome" name="nome" class="form-control" maxlength="80" required>
                        </div>
                        <div class="col-8">
                            <label for="editCategoriaIcone" class="form-label small fw-semibold">Ícone na Vitrine</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-primary">
                                    <i id="editCategoriaIconePreview" class="bi bi-tag"></i>
                                </span>
                                <select id="editCategoriaIcone" name="icone" class="form-select">
                                    @foreach ($iconesCategorias as $iconeClasse => $iconeLabel)
                                        <option value="{{ $iconeClasse }}">{{ $iconeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-4">
                            <label for="editCategoriaOrdem" class="form-label small fw-semibold">Ordem *</label>
                            <input type="number" min="0" max="999" id="editCategoriaOrdem" name="ordem" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="checkbox" id="editCategoriaAtiva" name="ativo" value="1" class="form-check-input">
                                <label for="editCategoriaAtiva" class="form-check-label small fw-semibold" id="editCategoriaAtivaLabel">
                                    Status: Ativo
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const fetchAdmin = async (url, options = {}) => {
                const run = (token) => fetch(url, {
                    ...options,
                    credentials: 'same-origin',
                    headers: {
                        ...(options.headers || {}),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token,
                    },
                });

                let resp = await run(getCsrf());
                if (resp.status === 419) {
                    const tkResp = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                    if (tkResp.ok) {
                        const { csrf_token } = await tkResp.json();
                        if (csrf_token) {
                            document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', csrf_token);
                            resp = await run(csrf_token);
                        }
                    }
                }
                if (resp.status === 401) {
                    window.location.href = '/login';
                }
                return resp;
            };

            // Preview instantâneo de imagem (upload ou troca da ilustração padrão)
            document.querySelectorAll('.js-imagem-upload').forEach((input) => {
                input.addEventListener('change', () => {
                    const img = document.querySelector(input.dataset.preview);
                    const file = input.files && input.files[0];
                    if (img && file) {
                        img.src = URL.createObjectURL(file);
                    }
                });
            });

            document.querySelectorAll('.js-imagem-select').forEach((sel) => {
                sel.addEventListener('change', () => {
                    const img = document.querySelector(sel.dataset.preview);
                    if (img && sel.value) {
                        img.src = sel.value;
                    }
                });
            });

            // Toggle Ativo/Pausado do Produto
            document.querySelectorAll('.js-toggle-produto').forEach((chk) => {
                chk.addEventListener('change', async () => {
                    const id = chk.dataset.id;
                    await fetchAdmin(`/admin/api/produtos/${id}/toggle`, { method: 'PATCH' });
                });
            });

            // Toggle rápido 1 clique: Adicionais Pagos do Produto
            document.querySelectorAll('.js-toggle-adicionais').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    btn.disabled = true;
                    try {
                        const resp = await fetchAdmin(`/admin/api/produtos/${id}/toggle-adicionais`, { method: 'PATCH' });
                        const data = await resp.json();
                        if (data.ok) {
                            const ativo = Boolean(data.permite_adicionais);
                            btn.className = `btn btn-sm py-0 px-2 js-toggle-adicionais ${ativo ? 'btn-success' : 'btn-outline-secondary'}`;
                            const icon = btn.querySelector('i');
                            if (icon) icon.className = `bi ${ativo ? 'bi-plus-circle-fill' : 'bi-slash-circle'} me-1`;
                            const label = btn.querySelector('.js-label-adicionais');
                            if (label) {
                                label.textContent = ativo
                                    ? `Adicionais ON (${data.adicionais_ativos}/${data.total_adicionais})`
                                    : 'Adicionais OFF';
                            }
                            const modalChk = document.getElementById(`chkPermiteAdd${id}`);
                            if (modalChk) {
                                modalChk.checked = ativo;
                                modalChk.dispatchEvent(new Event('change'));
                            }
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            // Toggle rápido 1 clique: Upsell Global ("Aproveite e leve também")
            document.querySelectorAll('.js-toggle-upsell').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    btn.disabled = true;
                    try {
                        const resp = await fetchAdmin(`/admin/api/produtos/${id}/toggle-upsell`, { method: 'PATCH' });
                        const data = await resp.json();
                        if (data.ok) {
                            const ativo = Boolean(data.destaque_upsell);
                            btn.className = `btn btn-sm py-0 px-2 js-toggle-upsell ${ativo ? 'btn-warning text-dark' : 'btn-outline-secondary'}`;
                            const label = btn.querySelector('.js-label-upsell');
                            if (label) {
                                label.textContent = ativo ? 'Upsell Global ON' : 'Upsell Global OFF';
                            }
                            const modalChk = document.getElementById(`chkUpsellGlobal${id}`);
                            if (modalChk) modalChk.checked = ativo;
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            // Ocultação dinâmica do bloco de Adicionais Pagos dentro dos modais
            document.querySelectorAll('.js-adicionais-toggle').forEach((chk) => {
                chk.addEventListener('change', () => {
                    const box = document.querySelector(chk.dataset.target);
                    if (!box) return;
                    const ativo = chk.checked;
                    box.querySelector('.js-adicionais-body')?.classList.toggle('d-none', !ativo);
                    box.querySelector('.js-add-adicional-row')?.classList.toggle('d-none', !ativo);
                    box.querySelector('.js-adicionais-disabled-msg')?.classList.toggle('d-none', ativo);
                });
            });

            // Pausa individual em 1 clique por adicional (pra_ativo)
            const bindAdicionalRowEvents = (container) => {
                container.querySelectorAll('.js-toggle-adicional-item').forEach((chk) => {
                    if (chk.dataset.bound) return;
                    chk.dataset.bound = '1';
                    chk.addEventListener('change', async () => {
                        const label = chk.closest('.form-switch')?.querySelector('.js-add-status-label');
                        const ativo = chk.checked;
                        if (label) {
                            label.textContent = ativo ? 'Ativo' : 'Pausado';
                            label.className = `form-check-label small js-add-status-label ${ativo ? 'text-success fw-semibold' : 'text-muted'}`;
                        }
                        const addId = chk.dataset.adicionalId;
                        if (addId) {
                            await fetchAdmin(`/admin/api/adicionais/${addId}/toggle`, { method: 'PATCH' });
                        }
                    });
                });

                container.querySelectorAll('.js-rm-adicional-row').forEach((btn) => {
                    if (btn.dataset.bound) return;
                    btn.dataset.bound = '1';
                    btn.addEventListener('click', () => {
                        btn.closest('.js-adicional-row')?.remove();
                    });
                });
            };

            bindAdicionalRowEvents(document);

            // Pausa individual em 1 clique por variação (prv_ativo) + remover linha
            const bindVariacaoRowEvents = (container) => {
                container.querySelectorAll('.js-toggle-variacao-item').forEach((chk) => {
                    if (chk.dataset.bound) return;
                    chk.dataset.bound = '1';
                    chk.addEventListener('change', async () => {
                        const label = chk.closest('.form-switch')?.querySelector('.js-var-status-label');
                        const ativo = chk.checked;
                        if (label) {
                            label.textContent = ativo ? 'Ativo' : 'Pausado';
                            label.className = `form-check-label small js-var-status-label ${ativo ? 'text-success fw-semibold' : 'text-muted'}`;
                        }
                        const varId = chk.dataset.variacaoId;
                        if (varId) {
                            await fetchAdmin(`/admin/api/variacoes/${varId}/toggle`, { method: 'PATCH' });
                        }
                    });
                });

                container.querySelectorAll('.js-rm-variacao-row').forEach((btn) => {
                    if (btn.dataset.bound) return;
                    btn.dataset.bound = '1';
                    btn.addEventListener('click', () => {
                        btn.closest('.js-variacao-row')?.remove();
                    });
                });
            };

            bindVariacaoRowEvents(document);

            // Botão "+ Nova Opção" dinâmico nos modais
            document.querySelectorAll('.js-add-variacao-row').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const list = document.querySelector(btn.dataset.list);
                    if (!list) return;
                    const idx = parseInt(list.dataset.nextIdx || '0', 10);
                    list.dataset.nextIdx = String(idx + 1);
                    const row = document.createElement('div');
                    row.className = 'row g-2 align-items-center js-variacao-row';
                    row.innerHTML = `
                        <div class="col-5">
                            <input type="text" name="variacoes[${idx}][nome]" class="form-control form-control-sm" placeholder="Ex: Pack com 6">
                        </div>
                        <div class="col-2">
                            <input type="number" step="0.01" min="0" name="variacoes[${idx}][preco]" class="form-control form-control-sm" placeholder="R$">
                        </div>
                        <div class="col-2">
                            <input type="number" min="1" name="variacoes[${idx}][fator_estoque]" class="form-control form-control-sm" value="1" placeholder="Fator">
                        </div>
                        <div class="col-2">
                            <div class="form-check form-switch mb-0">
                                <input type="checkbox" name="variacoes[${idx}][ativo]" value="1" class="form-check-input js-toggle-variacao-item" checked>
                                <label class="form-check-label small js-var-status-label text-success fw-semibold">Ativo</label>
                            </div>
                        </div>
                        <div class="col-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 js-rm-variacao-row" title="Remover">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    `;
                    list.appendChild(row);
                    bindVariacaoRowEvents(row);
                });
            });

            // Botão "+ Novo Adicional" dinâmico nos modais
            document.querySelectorAll('.js-add-adicional-row').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const list = document.querySelector(btn.dataset.list);
                    if (!list) return;
                    const idx = parseInt(list.dataset.nextIdx || '0', 10);
                    list.dataset.nextIdx = String(idx + 1);
                    const row = document.createElement('div');
                    row.className = 'row g-2 align-items-center js-adicional-row';
                    row.innerHTML = `
                        <div class="col-5">
                            <input type="text" name="adicionais[${idx}][nome]" class="form-control form-control-sm" placeholder="Nome do adicional">
                        </div>
                        <div class="col-3">
                            <input type="number" step="0.01" min="0" name="adicionais[${idx}][preco]" class="form-control form-control-sm" placeholder="R$">
                        </div>
                        <div class="col-3">
                            <div class="form-check form-switch mb-0">
                                <input type="checkbox" name="adicionais[${idx}][ativo]" value="1" class="form-check-input js-toggle-adicional-item" checked>
                                <label class="form-check-label small js-add-status-label text-success fw-semibold">Ativo</label>
                            </div>
                        </div>
                        <div class="col-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 js-rm-adicional-row" title="Remover">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    `;
                    list.appendChild(row);
                    bindAdicionalRowEvents(row);
                });
            });

            // Ajuste rápido de estoque (-1 / +1 / +12)
            document.querySelectorAll('.js-estoque-btn').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const delta = parseInt(btn.dataset.delta, 10);
                    btn.disabled = true;
                    try {
                        const resp = await fetchAdmin(`/admin/api/produtos/${id}/estoque`, {
                            method: 'PATCH',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ delta }),
                        });
                        const data = await resp.json();
                        const badge = document.getElementById(`est-val-${id}`);
                        if (badge && data.ok) {
                            badge.textContent = data.est_quantidade;
                            badge.className = 'badge fs-6 ' + (data.est_quantidade <= 6 ? 'bg-danger' : (data.est_quantidade <= 12 ? 'bg-warning text-dark' : 'bg-success'));
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            // Botão "Gerenciar Categorias" no cabeçalho leva direto para a aba Categorias
            const btnAbrirAbaCategorias = document.getElementById('btnAbrirAbaCategorias');
            const tabCategoriasBtn = document.getElementById('tab-categorias-btn');
            const novaCategoriaNome = document.getElementById('novaCategoriaNome');
            btnAbrirAbaCategorias?.addEventListener('click', () => {
                tabCategoriasBtn?.click();
                setTimeout(() => novaCategoriaNome?.focus(), 180);
            });

            // Busca rápida + Filtro por Categoria e Status (Produtos)
            const buscaProduto = document.getElementById('buscaProduto');
            const filtroCategoriaProduto = document.getElementById('filtroCategoriaProduto');
            const filtroStatusProduto = document.getElementById('filtroStatusProduto');
            const contadorProdutos = document.getElementById('contadorProdutos');
            const linhasProdutos = Array.from(document.querySelectorAll('.js-produto-row'));

            const filtrarProdutos = () => {
                const termo = (buscaProduto?.value || '').trim().toLowerCase();
                const catId = (filtroCategoriaProduto?.value || '').trim();
                const status = (filtroStatusProduto?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasProdutos.forEach((tr) => {
                    const nome = tr.dataset.nome || '';
                    const rowCat = tr.dataset.categoriaId || '';
                    const rowStatus = tr.dataset.status || '';
                    const ok =
                        (termo === '' || nome.includes(termo)) &&
                        (catId === '' || rowCat === catId) &&
                        (status === '' || rowStatus === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorProdutos) {
                    contadorProdutos.textContent = `${visiveis} item(ns)`;
                }
            };

            buscaProduto?.addEventListener('input', filtrarProdutos);
            filtroCategoriaProduto?.addEventListener('change', filtrarProdutos);
            filtroStatusProduto?.addEventListener('change', filtrarProdutos);

            // Preview de ícone no cadastro rápido de Categoria
            const selNovaCatIcone = document.getElementById('novaCategoriaIcone');
            const icoNovaCatPreview = document.getElementById('novaCategoriaIconePreview');
            selNovaCatIcone?.addEventListener('change', () => {
                if (icoNovaCatPreview) {
                    icoNovaCatPreview.className = `bi ${selNovaCatIcone.value || 'bi-tag'}`;
                }
            });

            // Modal único reutilizável de alteração de Categoria
            const formEditCat = document.getElementById('formEditarCategoria');
            const inpEditCatNome = document.getElementById('editCategoriaNome');
            const selEditCatIcone = document.getElementById('editCategoriaIcone');
            const icoEditCatPreview = document.getElementById('editCategoriaIconePreview');
            const inpEditCatOrdem = document.getElementById('editCategoriaOrdem');
            const chkEditCatAtiva = document.getElementById('editCategoriaAtiva');
            const lblEditCatAtiva = document.getElementById('editCategoriaAtivaLabel');

            const atualizarIconeEditCat = () => {
                if (icoEditCatPreview && selEditCatIcone) {
                    icoEditCatPreview.className = `bi ${selEditCatIcone.value || 'bi-tag'}`;
                }
            };
            const atualizarStatusEditCat = () => {
                if (lblEditCatAtiva && chkEditCatAtiva) {
                    lblEditCatAtiva.textContent = chkEditCatAtiva.checked ? 'Status: Ativo' : 'Status: Pausado';
                }
            };

            selEditCatIcone?.addEventListener('change', atualizarIconeEditCat);
            chkEditCatAtiva?.addEventListener('change', atualizarStatusEditCat);

            document.querySelectorAll('.js-editar-categoria').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEditCat) formEditCat.action = btn.dataset.action || '';
                    if (inpEditCatNome) inpEditCatNome.value = btn.dataset.nome || '';
                    if (inpEditCatOrdem) inpEditCatOrdem.value = btn.dataset.ordem || '1';
                    if (selEditCatIcone) {
                        const icone = btn.dataset.icone || 'bi-tag';
                        const existe = Array.from(selEditCatIcone.options).some((opt) => opt.value === icone);
                        if (!existe) {
                            const opt = document.createElement('option');
                            opt.value = icone;
                            opt.textContent = `Atual (${icone})`;
                            selEditCatIcone.appendChild(opt);
                        }
                        selEditCatIcone.value = icone;
                    }
                    if (chkEditCatAtiva) chkEditCatAtiva.checked = btn.dataset.ativa === '1';
                    atualizarIconeEditCat();
                    atualizarStatusEditCat();
                });
            });

            // Busca rápida por Nome + Filtro por Status (Categorias)
            const buscaCategoria = document.getElementById('buscaCategoria');
            const filtroStatusCategoria = document.getElementById('filtroStatusCategoria');
            const contadorCategorias = document.getElementById('contadorCategorias');
            const linhasCategorias = Array.from(document.querySelectorAll('.js-categoria-row'));

            const filtrarCategorias = () => {
                const termo = (buscaCategoria?.value || '').trim().toLowerCase();
                const status = (filtroStatusCategoria?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasCategorias.forEach((tr) => {
                    const nome = tr.dataset.nome || '';
                    const rowStatus = tr.dataset.status || '';
                    const ok = (termo === '' || nome.includes(termo)) && (status === '' || rowStatus === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorCategorias) {
                    contadorCategorias.textContent = `${visiveis} categoria(s)`;
                }
            };

            buscaCategoria?.addEventListener('input', filtrarCategorias);
            filtroStatusCategoria?.addEventListener('change', filtrarCategorias);
        });
    </script>
@endpush

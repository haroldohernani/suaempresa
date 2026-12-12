@extends('layouts.admin')

@section('title', 'Operação, Bairros & Cupons')

@section('content')
    <h1 class="h4 fw-bold mb-4"><i class="bi bi-sliders text-primary me-2"></i>Operação, Bairros &amp; Cupons</h1>

    <div class="row g-4">
        {{-- Configurações da Loja e Pix --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-shop text-primary me-2"></i>Configurações do Estabelecimento &amp; Pix
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.operacao.loja.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Logo da Empresa (PNG, JPG ou WebP)</label>
                                <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                    <div class="rounded border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                                         style="width: 72px; height: 72px; padding: 4px;">
                                        <img id="previewLogoLoja"
                                             src="{{ $loja->col_logo ?: '/icons/icon.svg' }}"
                                             alt="Logo da loja"
                                             style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file"
                                               id="inputLogoLoja"
                                               name="logo_upload"
                                               class="form-control form-control-sm"
                                               accept="image/png,image/jpeg,image/webp">
                                        <div class="form-text mb-1">PNG (fundo transparente preservado), JPG ou WebP até 3 MB. Exibida na vitrine, login, painel e comanda térmica.</div>
                                        @if ($loja->col_logo)
                                            <label class="form-check form-check-inline mb-0 small text-danger">
                                                <input type="checkbox" name="remover_logo" value="1" class="form-check-input">
                                                <span>Remover logo atual</span>
                                            </label>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Nome da Loja *</label>
                                <input type="text" name="nome_loja" class="form-control" value="{{ $loja->col_nome_loja }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Subtítulo / Slogan</label>
                                <input type="text" name="subtitulo" class="form-control" value="{{ $loja->col_subtitulo }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">WhatsApp (com DDI/DDD) *</label>
                                <input type="text" name="telefone_whatsapp" class="form-control" value="{{ $loja->col_telefone_whatsapp }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Horário de Funcionamento *</label>
                                <input type="text" name="horario_funcionamento" class="form-control" value="{{ $loja->col_horario_funcionamento }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Endereço da Loja (para retirada)</label>
                                <input type="text" name="endereco_loja" class="form-control" value="{{ $loja->col_endereco_loja }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Prep. Mín (min)</label>
                                <input type="number" name="tempo_preparo_min" class="form-control" value="{{ $loja->col_tempo_preparo_min }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Prep. Máx (min)</label>
                                <input type="number" name="tempo_preparo_max" class="form-control" value="{{ $loja->col_tempo_preparo_max }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pedido Mínimo (R$)</label>
                                <input type="number" step="0.01" name="pedido_minimo" class="form-control" value="{{ $loja->col_pedido_minimo }}" required>
                            </div>

                            <div class="col-12"><hr class="my-1"><div class="small fw-bold text-success"><i class="bi bi-qr-code me-1"></i>Dados do Pix BR Code (EMV Nativo)</div></div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Chave Pix *</label>
                                <input type="text" name="pix_chave" class="form-control" value="{{ $loja->col_pix_chave }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Titular / Beneficiário *</label>
                                <input type="text" name="pix_titular" class="form-control" value="{{ $loja->col_pix_titular }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Cidade (sem acento) *</label>
                                <input type="text" name="pix_cidade" class="form-control" value="{{ $loja->col_pix_cidade }}" required>
                            </div>
                            <div class="col-md-6 d-flex flex-column justify-content-end gap-1">
                                <label class="form-check">
                                    <input type="checkbox" name="aberta" value="1" class="form-check-input" {{ $loja->col_aberta ? 'checked' : '' }}>
                                    <span class="small fw-semibold">Loja Aberta para Pedidos</span>
                                </label>
                                <label class="form-check">
                                    <input type="checkbox" name="aceita_retirada" value="1" class="form-check-input" {{ $loja->col_aceita_retirada ? 'checked' : '' }}>
                                    <span class="small fw-semibold">Permitir Retirada no Balcão</span>
                                </label>
                                <label class="form-check">
                                    <input type="checkbox" name="exibir_upsell" value="1" class="form-check-input" {{ $loja->col_exibir_upsell ? 'checked' : '' }}>
                                    <span class="small fw-semibold">Exibir "Aproveite e leve também" no carrinho</span>
                                </label>
                                <label class="form-check">
                                    <input type="checkbox" name="exibir_pedido_minimo" value="1" class="form-check-input" {{ $loja->col_exibir_pedido_minimo ? 'checked' : '' }}>
                                    <span class="small fw-semibold">Exigir e exibir Pedido Mínimo na loja</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold mt-4">
                            <i class="bi bi-check2-circle me-1"></i>Salvar Configurações
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Bairros & Taxas de Entrega + Cupons --}}
        <div class="col-12 col-lg-6 d-flex flex-column gap-4">
            {{-- Bairros --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-geo-alt-fill text-primary me-2"></i>Bairros Atendidos &amp; Taxas Fixas</span>
                    <span class="badge bg-light text-dark border" id="contadorBairros">{{ $bairros->count() }} bairro(s)</span>
                </div>
                <div class="card-body">
                    {{-- Cadastro rápido de novo bairro --}}
                    <form method="POST" action="{{ route('admin.operacao.bairros.store') }}" class="row g-2 mb-3">
                        @csrf
                        <div class="col-4">
                            <input type="text" name="nome" class="form-control form-control-sm" placeholder="Nome do bairro" required>
                        </div>
                        <div class="col-2">
                            <input type="text" name="zona" class="form-control form-control-sm" placeholder="Zona">
                        </div>
                        <div class="col-2">
                            <input type="number" step="0.01" min="0" name="taxa_entrega" class="form-control form-control-sm" placeholder="Taxa R$" required>
                        </div>
                        <div class="col-2">
                            <input type="number" min="5" name="tempo_estimado_min" class="form-control form-control-sm" placeholder="Min" value="30" required>
                        </div>
                        <div class="col-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Criar</button>
                        </div>
                    </form>

                    {{-- Busca rápida por Nome e Filtro por Zona --}}
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaBairro" class="form-control" placeholder="Filtrar bairro por nome...">
                            </div>
                        </div>
                        <div class="col-5">
                            <select id="filtroZonaBairro" class="form-select form-select-sm">
                                <option value="">Todas as zonas</option>
                                @foreach ($zonasBairros as $zona)
                                    <option value="{{ mb_strtolower($zona) }}">{{ $zona }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Bairro</th>
                                    <th>Taxa</th>
                                    <th>Tempo</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaBairrosBody">
                                @foreach ($bairros as $b)
                                    <tr class="js-bairro-row"
                                        data-nome="{{ mb_strtolower($b->bai_nome) }}"
                                        data-zona="{{ mb_strtolower($b->bai_zona ?? '') }}">
                                        <td class="fw-semibold">
                                            {{ $b->bai_nome }}
                                            @if ($b->bai_zona)
                                                <span class="badge bg-light text-muted border ms-1">{{ $b->bai_zona }}</span>
                                            @endif
                                        </td>
                                        <td>R$ {{ number_format((float) $b->bai_taxa_entrega, 2, ',', '.') }}</td>
                                        <td>{{ $b->bai_tempo_estimado_min }} min</td>
                                        <td>
                                            <span class="badge {{ $b->bai_ativo ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $b->bai_ativo ? 'Ativo' : 'Pausado' }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="{{ route('admin.operacao.bairros.toggle', $b) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Pausar">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-bairro"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarBairro"
                                                    data-action="{{ route('admin.operacao.bairros.update', $b) }}"
                                                    data-nome="{{ $b->bai_nome }}"
                                                    data-zona="{{ $b->bai_zona ?? '' }}"
                                                    data-taxa="{{ $b->bai_taxa_entrega }}"
                                                    data-tempo="{{ $b->bai_tempo_estimado_min }}"
                                                    data-ativo="{{ $b->bai_ativo ? '1' : '0' }}"
                                                    title="Alterar bairro">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Cupons de Desconto --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>Cupons de Desconto</span>
                    <span class="badge bg-light text-dark border" id="contadorCupons">{{ $cupons->count() }} cupom(ns)</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.operacao.cupons.store') }}" class="row g-2 mb-3">
                        @csrf
                        <div class="col-3">
                            <input type="text" name="codigo" class="form-control form-control-sm text-uppercase" placeholder="Código" required>
                        </div>
                        <div class="col-3">
                            <select name="tipo" class="form-select form-select-sm">
                                <option value="percentual">% Percentual</option>
                                <option value="fixo">R$ Valor Fixo</option>
                            </select>
                        </div>
                        <div class="col-2">
                            <input type="number" step="0.01" min="0.01" name="valor" class="form-control form-control-sm" placeholder="Valor" required>
                        </div>
                        <div class="col-2">
                            <input type="number" step="0.01" min="0" name="pedido_minimo" class="form-control form-control-sm" placeholder="Mín R$" value="20">
                        </div>
                        <div class="col-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Criar</button>
                        </div>
                    </form>

                    {{-- Busca rápida por Código e Filtro por Status --}}
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaCupom" class="form-control" placeholder="Filtrar cupom por código...">
                            </div>
                        </div>
                        <div class="col-5">
                            <select id="filtroStatusCupom" class="form-select form-select-sm">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="pausado">Pausado</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Código</th>
                                    <th>Desconto</th>
                                    <th>Mínimo</th>
                                    <th>Usos</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaCuponsBody">
                                @foreach ($cupons as $c)
                                    @php
                                        $cupomExpirado = $c->cup_valido_ate && now()->greaterThan($c->cup_valido_ate);
                                    @endphp
                                    <tr class="js-cupom-row"
                                        data-codigo="{{ mb_strtolower($c->cup_codigo) }}"
                                        data-status="{{ $c->cup_ativo ? 'ativo' : 'pausado' }}">
                                        <td>
                                            <div class="fw-bold font-monospace">{{ $c->cup_codigo }}</div>
                                            @if ($c->cup_valido_ate)
                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                    <span class="{{ $cupomExpirado ? 'text-danger fw-semibold' : '' }}">
                                                        {{ $cupomExpirado ? 'Expirou' : 'Até' }} {{ $c->cup_valido_ate->format('d/m/Y H:i') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ $c->cup_tipo === 'percentual' ? number_format((float) $c->cup_valor, 0) . '%' : 'R$ ' . number_format((float) $c->cup_valor, 2, ',', '.') }}</td>
                                        <td>R$ {{ number_format((float) $c->cup_pedido_minimo, 2, ',', '.') }}</td>
                                        <td>{{ $c->cup_usos_atual }}{{ $c->cup_uso_maximo ? '/' . $c->cup_uso_maximo : '' }}</td>
                                        <td>
                                            <span class="badge {{ $c->cup_ativo ? 'bg-success' : 'bg-secondary' }}">{{ $c->cup_ativo ? 'Ativo' : 'Pausado' }}</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="{{ route('admin.operacao.cupons.toggle', $c) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Pausar">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-cupom"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarCupom"
                                                    data-action="{{ route('admin.operacao.cupons.update', $c) }}"
                                                    data-codigo="{{ $c->cup_codigo }}"
                                                    data-tipo="{{ $c->cup_tipo }}"
                                                    data-valor="{{ $c->cup_valor }}"
                                                    data-pedido-minimo="{{ $c->cup_pedido_minimo }}"
                                                    data-uso-maximo="{{ $c->cup_uso_maximo ?? '' }}"
                                                    data-usos-atual="{{ $c->cup_usos_atual }}"
                                                    data-valido-ate="{{ $c->cup_valido_ate ? $c->cup_valido_ate->format('Y-m-d\TH:i') : '' }}"
                                                    data-ativo="{{ $c->cup_ativo ? '1' : '0' }}"
                                                    title="Alterar cupom">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Motoboys / Entregadores (Padrão Grid de Cupons de Desconto) --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bicycle text-primary me-2"></i>Motoboys &amp; Entregadores</span>
                    <span class="badge bg-light text-dark border" id="contadorMotoboys">{{ $motoboys->count() }} motoboy(s)</span>
                </div>
                <div class="card-body">
                    {{-- Cadastro rápido de novo motoboy --}}
                    <form method="POST" action="{{ route('admin.operacao.motoboys.store') }}" enctype="multipart/form-data" class="row g-2 mb-3 align-items-center">
                        @csrf
                        <div class="col-12 col-md-3">
                            <input type="text" name="nome" class="form-control form-control-sm" placeholder="Nome do motoboy *" maxlength="120" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="text" name="telefone" class="form-control form-control-sm" placeholder="WhatsApp *" maxlength="30" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <select name="veiculo_tipo" class="form-select form-select-sm">
                                <option value="moto">Moto</option>
                                <option value="bicicleta">Bicicleta</option>
                                <option value="carro">Carro</option>
                                <option value="a_pe">A pé</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="text" name="veiculo_placa" class="form-control form-control-sm text-uppercase" placeholder="Placa (opc.)" maxlength="15">
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="file" name="foto_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp" title="Foto do motoboy (PNG, JPG ou WebP)">
                        </div>
                        <div class="col-12 col-md-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Criar</button>
                        </div>
                    </form>

                    {{-- Busca rápida por Nome/Placa e Filtro por Status --}}
                    <div class="row g-2 mb-3">
                        <div class="col-7 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaMotoboy" class="form-control" placeholder="Filtrar por nome, telefone ou placa...">
                            </div>
                        </div>
                        <div class="col-5 col-md-3">
                            <select id="filtroStatusMotoboy" class="form-select form-select-sm">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="pausado">Pausado</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Entregador</th>
                                    <th>Telefone</th>
                                    <th>Veículo / Placa</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaMotoboysBody">
                                @forelse ($motoboys as $m)
                                    <tr class="js-motoboy-row"
                                        data-busca="{{ mb_strtolower(trim($m->mot_nome . ' ' . $m->mot_telefone . ' ' . ($m->mot_veiculo_placa ?? '') . ' ' . ($m->mot_veiculo_modelo ?? ''))) }}"
                                        data-status="{{ $m->mot_ativo ? 'ativo' : 'pausado' }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($m->mot_foto)
                                                    <img src="{{ $m->mot_foto }}" alt="{{ $m->mot_nome }}" class="rounded-circle border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;">
                                                @else
                                                    <span class="rounded-circle bg-light border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                                        <i class="bi bi-bicycle"></i>
                                                    </span>
                                                @endif
                                                <div>
                                                    <div class="fw-semibold">{{ $m->mot_nome }}</div>
                                                    @if ($m->mot_documento)
                                                        <div class="text-muted" style="font-size: 0.72rem;">Doc: {{ $m->mot_documento }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $m->mot_telefone }}</td>
                                        <td>{{ $m->veiculo_resumo ?: $m->veiculo_tipo_label }}</td>
                                        <td>
                                            <span class="badge {{ $m->mot_ativo ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $m->mot_ativo ? 'Ativo' : 'Pausado' }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="{{ route('admin.operacao.motoboys.toggle', $m) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Pausar">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-motoboy"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarMotoboy"
                                                    data-action="{{ route('admin.operacao.motoboys.update', $m) }}"
                                                    data-nome="{{ $m->mot_nome }}"
                                                    data-telefone="{{ $m->mot_telefone }}"
                                                    data-documento="{{ $m->mot_documento ?? '' }}"
                                                    data-veiculo-tipo="{{ $m->mot_veiculo_tipo }}"
                                                    data-veiculo-modelo="{{ $m->mot_veiculo_modelo ?? '' }}"
                                                    data-veiculo-placa="{{ $m->mot_veiculo_placa ?? '' }}"
                                                    data-chave-pix="{{ $m->mot_chave_pix ?? '' }}"
                                                    data-foto="{{ $m->mot_foto ?? '' }}"
                                                    data-ativo="{{ $m->mot_ativo ? '1' : '0' }}"
                                                    title="Alterar motoboy">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            Nenhum motoboy cadastrado ainda. Use o formulário acima para adicionar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Usuários & Permissões (Padrão Grid de Cupons / Motoboys) --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people-fill text-primary me-2"></i>Usuários &amp; Permissões de Acesso</span>
                    <span class="badge bg-light text-dark border" id="contadorUsuarios">{{ $usuarios->count() }} usuário(s)</span>
                </div>
                <div class="card-body">
                    {{-- Cadastro rápido de novo usuário --}}
                    <form method="POST" action="{{ route('admin.operacao.usuarios.store') }}" enctype="multipart/form-data" class="row g-2 mb-3 align-items-center">
                        @csrf
                        <div class="col-12 col-md-2">
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Nome *" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-2">
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="E-mail *" maxlength="160" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="password" name="password" class="form-control form-control-sm" placeholder="Senha (mín. 6) *" minlength="6" maxlength="100" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <select name="use_tipo" id="novoUsuarioTipo" class="form-select form-select-sm" required>
                                <option value="Atendente">Atendente</option>
                                <option value="Administrador">Administrador</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <select name="use_loja_id" id="novoUsuarioLoja" class="form-select form-select-sm" title="Loja vinculada ao Atendente">
                                @foreach ($lojas as $lOpt)
                                    <option value="{{ $lOpt->id }}" {{ $loja->id === $lOpt->id ? 'selected' : '' }}>{{ $lOpt->col_nome_loja }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-1">
                            <input type="file" name="foto_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp" title="Foto do usuário (PNG, JPG ou WebP)">
                        </div>
                        <div class="col-12 col-md-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Criar</button>
                        </div>
                    </form>

                    {{-- Busca rápida + Filtros por Perfil e Status --}}
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscaUsuario" class="form-control" placeholder="Filtrar usuário por nome ou e-mail...">
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <select id="filtroTipoUsuario" class="form-select form-select-sm">
                                <option value="">Todos os perfis</option>
                                <option value="administrador">Administrador</option>
                                <option value="atendente">Atendente</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <select id="filtroStatusUsuario" class="form-select form-select-sm">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="inativo">Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Usuário</th>
                                    <th>E-mail</th>
                                    <th>Perfil</th>
                                    <th>Loja</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaUsuariosBody">
                                @foreach ($usuarios as $u)
                                    <tr class="js-usuario-row"
                                        data-busca="{{ mb_strtolower(trim($u->name . ' ' . $u->email . ' ' . ($u->loja?->col_nome_loja ?? 'todas as lojas'))) }}"
                                        data-tipo="{{ mb_strtolower($u->use_tipo ?? 'administrador') }}"
                                        data-status="{{ mb_strtolower($u->use_status ?? 'ativo') }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($u->use_foto)
                                                    <img src="{{ $u->use_foto }}" alt="{{ $u->name }}" class="rounded-circle border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;">
                                                @else
                                                    <span class="rounded-circle bg-light border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                                        <i class="bi bi-person-fill"></i>
                                                    </span>
                                                @endif
                                                <div>
                                                    <div class="fw-semibold">
                                                        {{ $u->name }}
                                                        @if (auth()->id() === $u->id)
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">Você</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="font-monospace">{{ $u->email }}</td>
                                        <td>
                                            <span class="badge {{ $u->isAdministrador() ? 'bg-primary' : 'bg-info text-dark' }}">
                                                {{ $u->use_tipo }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($u->isAdministrador())
                                                <span class="badge bg-dark-subtle text-dark border">Todas as lojas (Global)</span>
                                            @else
                                                <span class="badge bg-light text-dark border">{{ $u->loja?->col_nome_loja ?? $loja->col_nome_loja }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $u->isAtivo() ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $u->use_status }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="{{ route('admin.operacao.usuarios.toggle', $u) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Inativar">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-usuario"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarUsuario"
                                                    data-action="{{ route('admin.operacao.usuarios.update', $u) }}"
                                                    data-name="{{ $u->name }}"
                                                    data-email="{{ $u->email }}"
                                                    data-tipo="{{ $u->use_tipo }}"
                                                    data-status="{{ $u->use_status }}"
                                                    data-loja-id="{{ $u->use_loja_id ?? $loja->id }}"
                                                    data-foto="{{ $u->use_foto ?? '' }}"
                                                    title="Alterar usuário">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mt-2">
                        <i class="bi bi-shield-lock me-1"></i><strong>Atendente</strong> acessa apenas <em>KDS Pedidos</em> e <em>Cardápio &amp; Estoque</em> da sua loja vinculada. <strong>Administrador</strong> possui acesso global a <strong>todas as lojas cadastradas</strong>.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Único Reutilizável de Edição de Bairro --}}
    <div class="modal fade" id="modalEditarBairro" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formEditarBairro" action="" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-geo-alt-fill text-primary me-1"></i>Alterar Bairro
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-7">
                            <label for="editBairroNome" class="form-label small fw-semibold">Nome do Bairro *</label>
                            <input type="text" id="editBairroNome" name="nome" class="form-control" maxlength="100" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label for="editBairroZona" class="form-label small fw-semibold">Zona</label>
                            <input type="text" id="editBairroZona" name="zona" class="form-control" maxlength="40" placeholder="Ex: Norte, Sul...">
                        </div>
                        <div class="col-6">
                            <label for="editBairroTaxa" class="form-label small fw-semibold">Taxa de Entrega (R$) *</label>
                            <input type="number" step="0.01" min="0" id="editBairroTaxa" name="taxa_entrega" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label for="editBairroTempo" class="form-label small fw-semibold">Tempo Estimado (min) *</label>
                            <input type="number" min="5" max="180" id="editBairroTempo" name="tempo_estimado_min" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="checkbox" id="editBairroAtivo" name="ativo" value="1" class="form-check-input">
                                <label for="editBairroAtivo" class="form-check-label small fw-semibold" id="editBairroAtivoLabel">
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

    {{-- Modal Único Reutilizável de Edição de Cupom --}}
    <div class="modal fade" id="modalEditarCupom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formEditarCupom" action="" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-ticket-perforated-fill text-primary me-1"></i>Alterar Cupom
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label for="editCupomCodigo" class="form-label small fw-semibold">Código do Cupom *</label>
                            <input type="text" id="editCupomCodigo" name="codigo" class="form-control text-uppercase font-monospace" maxlength="40" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="editCupomTipo" class="form-label small fw-semibold">Tipo de Desconto *</label>
                            <select id="editCupomTipo" name="tipo" class="form-select" required>
                                <option value="percentual">% Percentual</option>
                                <option value="fixo">R$ Valor Fixo</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="editCupomValor" class="form-label small fw-semibold" id="editCupomValorLabel">Valor (%) *</label>
                            <input type="number" step="0.01" min="0.01" max="100" id="editCupomValor" name="valor" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label for="editCupomMinimo" class="form-label small fw-semibold">Pedido Mínimo (R$)</label>
                            <input type="number" step="0.01" min="0" id="editCupomMinimo" name="pedido_minimo" class="form-control">
                        </div>
                        <div class="col-6">
                            <label for="editCupomUsoMaximo" class="form-label small fw-semibold">Limite de Usos</label>
                            <input type="number" min="1" id="editCupomUsoMaximo" name="uso_maximo" class="form-control" placeholder="Ilimitado">
                            <div class="form-text">Usos realizados: <strong id="editCupomUsosAtual">0</strong></div>
                        </div>
                        <div class="col-6">
                            <label for="editCupomValidoAte" class="form-label small fw-semibold">Válido até</label>
                            <input type="datetime-local" id="editCupomValidoAte" name="valido_ate" class="form-control">
                            <div class="form-text">Vazio = sem validade</div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="checkbox" id="editCupomAtivo" name="ativo" value="1" class="form-check-input">
                                <label for="editCupomAtivo" class="form-check-label small fw-semibold" id="editCupomAtivoLabel">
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

    {{-- Modal Único Reutilizável de Edição de Motoboy --}}
    <div class="modal fade" id="modalEditarMotoboy" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" id="formEditarMotoboy" action="" enctype="multipart/form-data" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-bicycle text-primary me-1"></i>Alterar Motoboy
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Foto do Motoboy (PNG, JPG ou WebP)</label>
                            <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                <div class="rounded-circle border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                                     style="width: 64px; height: 64px;">
                                    <img id="editMotoboyFotoPreview" src="" alt="Foto do motoboy" class="w-100 h-100 object-fit-cover d-none">
                                    <i id="editMotoboyFotoFallback" class="bi bi-bicycle fs-3 text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" id="editMotoboyFotoInput" name="foto_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    <div class="form-text mb-1">Otimizada automaticamente até 400×400 (máx. 3 MB).</div>
                                    <label id="editMotoboyRemoverFotoWrap" class="form-check form-check-inline mb-0 small text-danger d-none">
                                        <input type="checkbox" id="editMotoboyRemoverFoto" name="remover_foto" value="1" class="form-check-input">
                                        <span>Remover foto atual</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editMotoboyNome" class="form-label small fw-semibold">Nome *</label>
                            <input type="text" id="editMotoboyNome" name="nome" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editMotoboyTelefone" class="form-label small fw-semibold">WhatsApp / Telefone *</label>
                            <input type="text" id="editMotoboyTelefone" name="telefone" class="form-control" maxlength="30" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="editMotoboyDocumento" class="form-label small fw-semibold">Documento (CPF/CNH)</label>
                            <input type="text" id="editMotoboyDocumento" name="documento" class="form-control" maxlength="30">
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="editMotoboyVeiculoTipo" class="form-label small fw-semibold">Tipo de Veículo *</label>
                            <select id="editMotoboyVeiculoTipo" name="veiculo_tipo" class="form-select" required>
                                <option value="moto">Moto</option>
                                <option value="bicicleta">Bicicleta</option>
                                <option value="carro">Carro</option>
                                <option value="a_pe">A pé</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="editMotoboyVeiculoPlaca" class="form-label small fw-semibold">Placa</label>
                            <input type="text" id="editMotoboyVeiculoPlaca" name="veiculo_placa" class="form-control text-uppercase" maxlength="15" placeholder="ABC-1D23">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editMotoboyVeiculoModelo" class="form-label small fw-semibold">Modelo / Cor do Veículo</label>
                            <input type="text" id="editMotoboyVeiculoModelo" name="veiculo_modelo" class="form-control" maxlength="80" placeholder="Ex: Honda CG 160 Preta">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editMotoboyChavePix" class="form-label small fw-semibold">Chave Pix (para repasses)</label>
                            <input type="text" id="editMotoboyChavePix" name="chave_pix" class="form-control" maxlength="140">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="checkbox" id="editMotoboyAtivo" name="ativo" value="1" class="form-check-input">
                                <label for="editMotoboyAtivo" class="form-check-label small fw-semibold" id="editMotoboyAtivoLabel">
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

    {{-- Modal Único Reutilizável de Edição de Usuário --}}
    <div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" id="formEditarUsuario" action="" enctype="multipart/form-data" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-person-gear text-primary me-1"></i>Alterar Usuário
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Foto do Usuário (PNG, JPG ou WebP)</label>
                            <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                <div class="rounded-circle border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                                     style="width: 64px; height: 64px;">
                                    <img id="editUsuarioFotoPreview" src="" alt="Foto do usuário" class="w-100 h-100 object-fit-cover d-none">
                                    <i id="editUsuarioFotoFallback" class="bi bi-person-fill fs-3 text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" id="editUsuarioFotoInput" name="foto_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    <div class="form-text mb-1">Otimizada automaticamente até 400×400 (máx. 3 MB).</div>
                                    <label id="editUsuarioRemoverFotoWrap" class="form-check form-check-inline mb-0 small text-danger d-none">
                                        <input type="checkbox" id="editUsuarioRemoverFoto" name="remover_foto" value="1" class="form-check-input">
                                        <span>Remover foto atual</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editUsuarioNome" class="form-label small fw-semibold">Nome *</label>
                            <input type="text" id="editUsuarioNome" name="name" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="editUsuarioEmail" class="form-label small fw-semibold">E-mail *</label>
                            <input type="email" id="editUsuarioEmail" name="email" class="form-control" maxlength="160" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="editUsuarioTipo" class="form-label small fw-semibold">Perfil (Tipo) *</label>
                            <select id="editUsuarioTipo" name="use_tipo" class="form-select" required>
                                <option value="Administrador">Administrador</option>
                                <option value="Atendente">Atendente</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="editUsuarioStatus" class="form-label small fw-semibold">Status *</label>
                            <select id="editUsuarioStatus" name="use_status" class="form-select" required>
                                <option value="Ativo">Ativo</option>
                                <option value="Inativo">Inativo</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="editUsuarioSenha" class="form-label small fw-semibold">Nova Senha (opcional)</label>
                            <input type="password" id="editUsuarioSenha" name="password" class="form-control" minlength="6" maxlength="100" placeholder="Manter atual">
                        </div>
                        <div class="col-12" id="editUsuarioLojaWrap">
                            <label for="editUsuarioLoja" class="form-label small fw-semibold">Loja Vinculada (Atendente)</label>
                            <select id="editUsuarioLoja" name="use_loja_id" class="form-select">
                                @foreach ($lojas as $lOpt)
                                    <option value="{{ $lOpt->id }}">{{ $lOpt->col_nome_loja }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Este atendente verá apenas os pedidos e o cardápio desta loja.</div>
                        </div>
                        <div class="col-12 d-none" id="editUsuarioGlobalInfo">
                            <div class="alert alert-light border small mb-0 py-2">
                                <i class="bi bi-buildings text-primary me-1"></i>
                                Usuários do tipo <strong>Administrador</strong> gerenciam automaticamente <strong>todas as lojas cadastradas</strong>.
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
            // Preview da logo da loja
            const inputLogo = document.getElementById('inputLogoLoja');
            const previewLogo = document.getElementById('previewLogoLoja');
            inputLogo?.addEventListener('change', () => {
                const file = inputLogo.files && inputLogo.files[0];
                if (file && previewLogo) {
                    previewLogo.src = URL.createObjectURL(file);
                }
            });

            // Modal único reutilizável de alteração de bairro
            const formEditBairro = document.getElementById('formEditarBairro');
            const inpNome = document.getElementById('editBairroNome');
            const inpZona = document.getElementById('editBairroZona');
            const inpTaxa = document.getElementById('editBairroTaxa');
            const inpTempo = document.getElementById('editBairroTempo');
            const chkAtivo = document.getElementById('editBairroAtivo');
            const lblAtivo = document.getElementById('editBairroAtivoLabel');

            const atualizarLabelStatus = () => {
                if (lblAtivo && chkAtivo) {
                    lblAtivo.textContent = chkAtivo.checked ? 'Status: Ativo' : 'Status: Pausado';
                }
            };
            chkAtivo?.addEventListener('change', atualizarLabelStatus);

            document.querySelectorAll('.js-editar-bairro').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEditBairro) formEditBairro.action = btn.dataset.action || '';
                    if (inpNome) inpNome.value = btn.dataset.nome || '';
                    if (inpZona) inpZona.value = btn.dataset.zona || '';
                    if (inpTaxa) inpTaxa.value = btn.dataset.taxa || '0.00';
                    if (inpTempo) inpTempo.value = btn.dataset.tempo || '30';
                    if (chkAtivo) chkAtivo.checked = btn.dataset.ativo === '1';
                    atualizarLabelStatus();
                });
            });

            // Busca instantânea por Nome + Filtro por Zona (Bairros)
            const buscaBairro = document.getElementById('buscaBairro');
            const filtroZona = document.getElementById('filtroZonaBairro');
            const contadorBairros = document.getElementById('contadorBairros');
            const linhasBairros = Array.from(document.querySelectorAll('.js-bairro-row'));

            const filtrarBairros = () => {
                const termo = (buscaBairro?.value || '').trim().toLowerCase();
                const zona = (filtroZona?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasBairros.forEach((tr) => {
                    const nome = tr.dataset.nome || '';
                    const zonaRow = tr.dataset.zona || '';
                    const ok = (termo === '' || nome.includes(termo)) && (zona === '' || zonaRow === zona);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorBairros) {
                    contadorBairros.textContent = `${visiveis} bairro(s)`;
                }
            };

            buscaBairro?.addEventListener('input', filtrarBairros);
            filtroZona?.addEventListener('change', filtrarBairros);

            // Modal único reutilizável de alteração de cupom
            const formEditCupom = document.getElementById('formEditarCupom');
            const inpCupomCodigo = document.getElementById('editCupomCodigo');
            const selCupomTipo = document.getElementById('editCupomTipo');
            const inpCupomValor = document.getElementById('editCupomValor');
            const lblCupomValor = document.getElementById('editCupomValorLabel');
            const inpCupomMinimo = document.getElementById('editCupomMinimo');
            const inpCupomUsoMax = document.getElementById('editCupomUsoMaximo');
            const txtCupomUsosAtual = document.getElementById('editCupomUsosAtual');
            const inpCupomValidoAte = document.getElementById('editCupomValidoAte');
            const chkCupomAtivo = document.getElementById('editCupomAtivo');
            const lblCupomAtivo = document.getElementById('editCupomAtivoLabel');

            const atualizarTipoCupomUI = () => {
                if (!selCupomTipo || !inpCupomValor || !lblCupomValor) return;
                if (selCupomTipo.value === 'percentual') {
                    lblCupomValor.textContent = 'Valor (%) *';
                    inpCupomValor.setAttribute('max', '100');
                } else {
                    lblCupomValor.textContent = 'Valor (R$) *';
                    inpCupomValor.removeAttribute('max');
                }
            };

            const atualizarLabelStatusCupom = () => {
                if (lblCupomAtivo && chkCupomAtivo) {
                    lblCupomAtivo.textContent = chkCupomAtivo.checked ? 'Status: Ativo' : 'Status: Pausado';
                }
            };

            selCupomTipo?.addEventListener('change', atualizarTipoCupomUI);
            chkCupomAtivo?.addEventListener('change', atualizarLabelStatusCupom);

            document.querySelectorAll('.js-editar-cupom').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEditCupom) formEditCupom.action = btn.dataset.action || '';
                    if (inpCupomCodigo) inpCupomCodigo.value = btn.dataset.codigo || '';
                    if (selCupomTipo) selCupomTipo.value = btn.dataset.tipo || 'percentual';
                    if (inpCupomValor) inpCupomValor.value = btn.dataset.valor || '0.00';
                    if (inpCupomMinimo) inpCupomMinimo.value = btn.dataset.pedidoMinimo || '0.00';
                    if (inpCupomUsoMax) inpCupomUsoMax.value = btn.dataset.usoMaximo || '';
                    if (txtCupomUsosAtual) txtCupomUsosAtual.textContent = btn.dataset.usosAtual || '0';
                    if (inpCupomValidoAte) inpCupomValidoAte.value = btn.dataset.validoAte || '';
                    if (chkCupomAtivo) chkCupomAtivo.checked = btn.dataset.ativo === '1';
                    atualizarTipoCupomUI();
                    atualizarLabelStatusCupom();
                });
            });

            // Busca instantânea por Código + Filtro por Status (Cupons)
            const buscaCupom = document.getElementById('buscaCupom');
            const filtroStatusCupom = document.getElementById('filtroStatusCupom');
            const contadorCupons = document.getElementById('contadorCupons');
            const linhasCupons = Array.from(document.querySelectorAll('.js-cupom-row'));

            const filtrarCupons = () => {
                const termo = (buscaCupom?.value || '').trim().toLowerCase();
                const status = (filtroStatusCupom?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasCupons.forEach((tr) => {
                    const codigo = tr.dataset.codigo || '';
                    const statusRow = tr.dataset.status || '';
                    const ok = (termo === '' || codigo.includes(termo)) && (status === '' || statusRow === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorCupons) {
                    contadorCupons.textContent = `${visiveis} cupom(ns)`;
                }
            };

            buscaCupom?.addEventListener('input', filtrarCupons);
            filtroStatusCupom?.addEventListener('change', filtrarCupons);

            // Modal único reutilizável de alteração de motoboy
            const formEditMotoboy = document.getElementById('formEditarMotoboy');
            const inpMotNome = document.getElementById('editMotoboyNome');
            const inpMotTel = document.getElementById('editMotoboyTelefone');
            const inpMotDoc = document.getElementById('editMotoboyDocumento');
            const selMotTipo = document.getElementById('editMotoboyVeiculoTipo');
            const inpMotModelo = document.getElementById('editMotoboyVeiculoModelo');
            const inpMotPlaca = document.getElementById('editMotoboyVeiculoPlaca');
            const inpMotPix = document.getElementById('editMotoboyChavePix');
            const inpMotFoto = document.getElementById('editMotoboyFotoInput');
            const imgMotPreview = document.getElementById('editMotoboyFotoPreview');
            const icoMotFallback = document.getElementById('editMotoboyFotoFallback');
            const wrapMotRemoverFoto = document.getElementById('editMotoboyRemoverFotoWrap');
            const chkMotRemoverFoto = document.getElementById('editMotoboyRemoverFoto');
            const chkMotAtivo = document.getElementById('editMotoboyAtivo');
            const lblMotAtivo = document.getElementById('editMotoboyAtivoLabel');

            const atualizarPreviewMotoboy = (url) => {
                if (!imgMotPreview || !icoMotFallback) return;
                if (url) {
                    imgMotPreview.src = url;
                    imgMotPreview.classList.remove('d-none');
                    icoMotFallback.classList.add('d-none');
                } else {
                    imgMotPreview.src = '';
                    imgMotPreview.classList.add('d-none');
                    icoMotFallback.classList.remove('d-none');
                }
            };

            const atualizarLabelStatusMotoboy = () => {
                if (lblMotAtivo && chkMotAtivo) {
                    lblMotAtivo.textContent = chkMotAtivo.checked ? 'Status: Ativo' : 'Status: Pausado';
                }
            };

            chkMotAtivo?.addEventListener('change', atualizarLabelStatusMotoboy);
            inpMotFoto?.addEventListener('change', () => {
                const file = inpMotFoto.files && inpMotFoto.files[0];
                if (file) {
                    atualizarPreviewMotoboy(URL.createObjectURL(file));
                    if (chkMotRemoverFoto) chkMotRemoverFoto.checked = false;
                }
            });

            document.querySelectorAll('.js-editar-motoboy').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEditMotoboy) formEditMotoboy.action = btn.dataset.action || '';
                    if (inpMotNome) inpMotNome.value = btn.dataset.nome || '';
                    if (inpMotTel) inpMotTel.value = btn.dataset.telefone || '';
                    if (inpMotDoc) inpMotDoc.value = btn.dataset.documento || '';
                    if (selMotTipo) selMotTipo.value = btn.dataset.veiculoTipo || 'moto';
                    if (inpMotModelo) inpMotModelo.value = btn.dataset.veiculoModelo || '';
                    if (inpMotPlaca) inpMotPlaca.value = btn.dataset.veiculoPlaca || '';
                    if (inpMotPix) inpMotPix.value = btn.dataset.chavePix || '';
                    if (inpMotFoto) inpMotFoto.value = '';
                    if (chkMotRemoverFoto) chkMotRemoverFoto.checked = false;

                    const fotoAtual = btn.dataset.foto || '';
                    atualizarPreviewMotoboy(fotoAtual);
                    wrapMotRemoverFoto?.classList.toggle('d-none', !fotoAtual);

                    if (chkMotAtivo) chkMotAtivo.checked = btn.dataset.ativo === '1';
                    atualizarLabelStatusMotoboy();
                });
            });

            // Busca instantânea + Filtro por Status (Motoboys)
            const buscaMotoboy = document.getElementById('buscaMotoboy');
            const filtroStatusMotoboy = document.getElementById('filtroStatusMotoboy');
            const contadorMotoboys = document.getElementById('contadorMotoboys');
            const linhasMotoboys = Array.from(document.querySelectorAll('.js-motoboy-row'));

            const filtrarMotoboys = () => {
                const termo = (buscaMotoboy?.value || '').trim().toLowerCase();
                const status = (filtroStatusMotoboy?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasMotoboys.forEach((tr) => {
                    const busca = tr.dataset.busca || '';
                    const statusRow = tr.dataset.status || '';
                    const ok = (termo === '' || busca.includes(termo)) && (status === '' || statusRow === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorMotoboys) {
                    contadorMotoboys.textContent = `${visiveis} motoboy(s)`;
                }
            };

            buscaMotoboy?.addEventListener('input', filtrarMotoboys);
            filtroStatusMotoboy?.addEventListener('change', filtrarMotoboys);

            // Cadastro rápido: desabilita seletor de loja quando Perfil = Administrador
            const selNovoUserTipo = document.getElementById('novoUsuarioTipo');
            const selNovoUserLoja = document.getElementById('novoUsuarioLoja');
            const sincronizarNovoUserLoja = () => {
                if (!selNovoUserTipo || !selNovoUserLoja) return;
                const ehAdmin = selNovoUserTipo.value === 'Administrador';
                selNovoUserLoja.disabled = ehAdmin;
                selNovoUserLoja.title = ehAdmin ? 'Administrador acessa todas as lojas' : 'Loja vinculada ao Atendente';
            };
            selNovoUserTipo?.addEventListener('change', sincronizarNovoUserLoja);
            sincronizarNovoUserLoja();

            // Modal único reutilizável de alteração de usuário
            const formEditUsuario = document.getElementById('formEditarUsuario');
            const inpUserNome = document.getElementById('editUsuarioNome');
            const inpUserEmail = document.getElementById('editUsuarioEmail');
            const selUserTipo = document.getElementById('editUsuarioTipo');
            const selUserStatus = document.getElementById('editUsuarioStatus');
            const selUserLoja = document.getElementById('editUsuarioLoja');
            const wrapUserLoja = document.getElementById('editUsuarioLojaWrap');
            const infoUserGlobal = document.getElementById('editUsuarioGlobalInfo');
            const inpUserSenha = document.getElementById('editUsuarioSenha');
            const inpUserFoto = document.getElementById('editUsuarioFotoInput');
            const imgUserPreview = document.getElementById('editUsuarioFotoPreview');
            const icoUserFallback = document.getElementById('editUsuarioFotoFallback');
            const wrapUserRemoverFoto = document.getElementById('editUsuarioRemoverFotoWrap');
            const chkUserRemoverFoto = document.getElementById('editUsuarioRemoverFoto');

            const sincronizarEditUserLoja = () => {
                const ehAdmin = selUserTipo?.value === 'Administrador';
                wrapUserLoja?.classList.toggle('d-none', ehAdmin);
                infoUserGlobal?.classList.toggle('d-none', !ehAdmin);
            };
            selUserTipo?.addEventListener('change', sincronizarEditUserLoja);

            const atualizarPreviewUsuario = (url) => {
                if (!imgUserPreview || !icoUserFallback) return;
                if (url) {
                    imgUserPreview.src = url;
                    imgUserPreview.classList.remove('d-none');
                    icoUserFallback.classList.add('d-none');
                } else {
                    imgUserPreview.src = '';
                    imgUserPreview.classList.add('d-none');
                    icoUserFallback.classList.remove('d-none');
                }
            };

            inpUserFoto?.addEventListener('change', () => {
                const file = inpUserFoto.files && inpUserFoto.files[0];
                if (file) {
                    atualizarPreviewUsuario(URL.createObjectURL(file));
                    if (chkUserRemoverFoto) chkUserRemoverFoto.checked = false;
                }
            });

            document.querySelectorAll('.js-editar-usuario').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEditUsuario) formEditUsuario.action = btn.dataset.action || '';
                    if (inpUserNome) inpUserNome.value = btn.dataset.name || '';
                    if (inpUserEmail) inpUserEmail.value = btn.dataset.email || '';
                    if (selUserTipo) selUserTipo.value = btn.dataset.tipo || 'Atendente';
                    if (selUserStatus) selUserStatus.value = btn.dataset.status || 'Ativo';
                    if (selUserLoja && btn.dataset.lojaId) selUserLoja.value = btn.dataset.lojaId;
                    if (inpUserSenha) inpUserSenha.value = '';
                    if (inpUserFoto) inpUserFoto.value = '';
                    if (chkUserRemoverFoto) chkUserRemoverFoto.checked = false;
                    sincronizarEditUserLoja();

                    const fotoAtual = btn.dataset.foto || '';
                    atualizarPreviewUsuario(fotoAtual);
                    wrapUserRemoverFoto?.classList.toggle('d-none', !fotoAtual);
                });
            });

            // Busca instantânea + Filtros por Perfil e Status (Usuários)
            const buscaUsuario = document.getElementById('buscaUsuario');
            const filtroTipoUsuario = document.getElementById('filtroTipoUsuario');
            const filtroStatusUsuario = document.getElementById('filtroStatusUsuario');
            const contadorUsuarios = document.getElementById('contadorUsuarios');
            const linhasUsuarios = Array.from(document.querySelectorAll('.js-usuario-row'));

            const filtrarUsuarios = () => {
                const termo = (buscaUsuario?.value || '').trim().toLowerCase();
                const tipo = (filtroTipoUsuario?.value || '').trim().toLowerCase();
                const status = (filtroStatusUsuario?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhasUsuarios.forEach((tr) => {
                    const busca = tr.dataset.busca || '';
                    const tipoRow = tr.dataset.tipo || '';
                    const statusRow = tr.dataset.status || '';
                    const ok =
                        (termo === '' || busca.includes(termo)) &&
                        (tipo === '' || tipoRow === tipo) &&
                        (status === '' || statusRow === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contadorUsuarios) {
                    contadorUsuarios.textContent = `${visiveis} usuário(s)`;
                }
            };

            buscaUsuario?.addEventListener('input', filtrarUsuarios);
            filtroTipoUsuario?.addEventListener('change', filtrarUsuarios);
            filtroStatusUsuario?.addEventListener('change', filtrarUsuarios);
        });
    </script>
@endpush

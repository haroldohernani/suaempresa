@extends('layouts.admin')

@section('title', 'Painel KDS — Pedidos em Tempo Real')

@push('vite')
    @vite(['resources/ts/kds.ts'])
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0"><i class="bi bi-kanban-fill text-primary me-2"></i>Painel de Pedidos (KDS)</h1>
            <div class="small text-muted">
                Sincronização automática a cada 5s • Última atualização: <strong id="kdsLastSync">--:--:--</strong>
                • Cancelados hoje: <span id="count-cancelado" class="badge bg-danger-subtle text-danger">0</span>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if (auth()->user()?->podeAlterarStatusLoja())
                <button type="button" id="btnToggleLojaKds" class="btn btn-sm {{ $loja->col_aberta ? 'btn-success' : 'btn-danger' }} fw-semibold">
                    <i class="bi {{ $loja->col_aberta ? 'bi-shop' : 'bi-shop-window' }} me-1"></i>
                    {{ $loja->col_aberta ? 'Loja Aberta' : 'Loja Fechada' }}
                </button>
            @endif
            <button type="button" id="btnToggleSom" class="btn btn-sm btn-warning text-dark fw-semibold">
                <i class="bi bi-volume-up-fill me-1"></i>Som Ativo
            </button>
            <button type="button" id="btnKdsAtualizar" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-clockwise me-1"></i>Atualizar
            </button>
        </div>
    </div>

    <div id="kdsAudioUnlockBanner" class="alert alert-warning py-2 px-3 small d-flex align-items-center justify-content-between gap-2 shadow-sm d-none" role="status">
        <span>
            <i class="bi bi-volume-up-fill me-1"></i>
            <strong>Alerta sonoro ativado!</strong> Toque ou clique em qualquer lugar da tela para liberar o áudio do navegador.
        </span>
        <button type="button" id="btnLiberarAudioAgora" class="btn btn-sm btn-warning text-dark fw-semibold py-0">
            Liberar agora
        </button>
    </div>

    <div id="kdsNovoAlerta" class="alert alert-primary d-flex align-items-center gap-2 shadow-sm d-none" role="alert">
        <i class="bi bi-bell-fill fs-5"></i>
        <strong>Novo pedido recebido!</strong> Confira a coluna "Novos" abaixo.
    </div>

    <div id="kdsFeedbackAlerta" class="alert d-flex align-items-center gap-2 shadow-sm d-none py-2 px-3 small" role="status"></div>

    <div class="row g-3">
        {{-- Coluna 1: Novos --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="kds-column">
                <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                    <h2 class="h6 fw-bold mb-0 text-uppercase text-danger">
                        <i class="bi bi-bell-fill me-1"></i>Novos
                    </h2>
                    <span id="count-novo" class="badge bg-danger rounded-pill">0</span>
                </div>
                <div id="col-novo"></div>
            </div>
        </div>

        {{-- Coluna 2: Em Preparo --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="kds-column">
                <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                    <h2 class="h6 fw-bold mb-0 text-uppercase text-warning-emphasis">
                        <i class="bi bi-fire me-1"></i>Em Preparo
                    </h2>
                    <span id="count-preparo" class="badge bg-warning text-dark rounded-pill">0</span>
                </div>
                <div id="col-preparo"></div>
            </div>
        </div>

        {{-- Coluna 3: Saiu para Entrega / Pronto --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="kds-column">
                <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                    <h2 class="h6 fw-bold mb-0 text-uppercase text-primary">
                        <i class="bi bi-bicycle me-1"></i>Entrega / Retirada
                    </h2>
                    <span id="count-entrega" class="badge bg-primary rounded-pill">0</span>
                </div>
                <div id="col-entrega"></div>
            </div>
        </div>

        {{-- Coluna 4: Concluídos Hoje --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="kds-column">
                <div class="d-flex justify-content-between align-items-center mb-3 px-1">
                    <h2 class="h6 fw-bold mb-0 text-uppercase text-success">
                        <i class="bi bi-check-circle-fill me-1"></i>Concluídos Hoje
                    </h2>
                    <span id="count-concluido" class="badge bg-success rounded-pill">0</span>
                </div>
                <div id="col-concluido"></div>
            </div>
        </div>
    </div>

    {{-- Modal de Seleção Rápida de Motoboy ao Despachar Delivery --}}
    <div class="modal fade" id="modalDespacharMotoboy" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-bicycle text-primary me-1"></i>Despachar Entrega <span id="despacharPedidoCodigo" class="text-muted"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Selecione o motoboy responsável por esta entrega Delivery:
                    </p>
                    <div id="listaMotoboysDespacho" class="d-flex flex-column gap-2"></div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" id="btnDespacharSemMotoboy" class="btn btn-sm btn-outline-secondary">
                        Despachar sem motoboy
                    </button>
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $usaAsaasPix = strtolower((string) config('services.pix.driver', 'brcode')) === 'asaas';
        $asaasProducao = $usaAsaasPix && strtolower((string) config('services.asaas.env', 'sandbox')) === 'production';

        $kdsConfig = [
            'csrf_token' => csrf_token(),
            'poll_url' => route('admin.api.pedidos.poll', [], false),
            'status_url_template' => '/admin/api/pedidos/__ID__/status',
            'motoboy_url_template' => '/admin/api/pedidos/__ID__/motoboy',
            'simular_pix_url_template' => '/admin/api/pedidos/__ID__/simular-pix',
            'verificar_pix_url_template' => '/admin/api/pedidos/__ID__/verificar-pix',
            'usa_asaas_pix' => $usaAsaasPix,
            'exibir_simular_pix' => ! $asaasProducao,
            'toggle_loja_url' => route('admin.api.loja.toggle', [], false),
            'ultimo_id_inicial' => $ultimoId,
        ];
    @endphp
    <script>
        window.KDS_CONFIG = @json($kdsConfig);
    </script>
@endpush

@extends('layouts.loja')

@section('title', "Pedido #{$pedido->ped_codigo} — {$loja->col_nome_loja}")

@push('vite')
    @vite(['resources/ts/acompanhar.ts'])
@endpush

@section('content')
    <header class="store-hero py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <a href="{{ $loja->url_vitrine }}" class="text-white text-decoration-none fw-bold d-inline-flex align-items-center gap-2">
                    <i class="bi bi-arrow-left"></i>
                    @if ($loja->col_logo)
                        <img src="{{ $loja->col_logo }}" alt="{{ $loja->col_nome_loja }}" class="rounded bg-white" style="width: 30px; height: 30px; object-fit: contain; padding: 2px;">
                    @endif
                    <span>{{ $loja->col_nome_loja }}</span>
                </a>
            </div>
            <span class="badge bg-light text-dark fw-semibold">Pedido #{{ $pedido->ped_codigo }}</span>
        </div>
    </header>

    <main class="container py-4" style="max-width: 720px;">
        {{-- Card Principal de Status em Tempo Real --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <div class="small text-muted mb-1">Acompanhamento em tempo real</div>
                <h1 class="h4 fw-bold mb-2">Pedido #{{ $pedido->ped_codigo }}</h1>
                <div class="mb-3">
                    <span id="badgeStatusAtual" class="badge fs-6 px-3 py-2
                        {{ $pedido->ped_status === 'concluido' ? 'bg-success' : ($pedido->ped_status === 'cancelado' ? 'bg-danger' : ($pedido->ped_status === 'entrega' ? 'bg-primary' : ($pedido->ped_status === 'preparo' ? 'bg-warning text-dark' : 'bg-dark'))) }}">
                        {{ $pedido->status_label }}
                    </span>
                </div>

                @php
                    $etapas = ['novo', 'preparo', 'entrega', 'concluido'];
                    $idxAtual = array_search($pedido->ped_status, $etapas, true);
                @endphp

                <div id="alertaPedidoCancelado" class="alert alert-danger {{ $pedido->ped_status === 'cancelado' ? '' : 'd-none' }}">
                    <i class="bi bi-x-circle-fill me-1"></i>
                    <strong>Pedido Cancelado:</strong>
                    <span id="textoMotivoCancelamento">{{ $pedido->ped_motivo_cancelamento ?: 'Cancelado pelo estabelecimento.' }}</span>
                </div>

                <div id="trackingStepper" class="tracking-stepper my-4 {{ $pedido->ped_status === 'cancelado' ? 'd-none' : '' }}">
                    <div class="tracking-step {{ $idxAtual !== false && $idxAtual > 0 ? 'done' : ($idxAtual === 0 ? 'active' : '') }}" data-step="novo">
                        <div class="step-circle"><i class="bi bi-receipt"></i></div>
                        <div class="small fw-semibold">Recebido</div>
                    </div>
                    <div class="tracking-step {{ $idxAtual !== false && $idxAtual > 1 ? 'done' : ($idxAtual === 1 ? 'active' : '') }}" data-step="preparo">
                        <div class="step-circle"><i class="bi bi-fire"></i></div>
                        <div class="small fw-semibold">Em Preparo</div>
                    </div>
                    <div class="tracking-step {{ $idxAtual !== false && $idxAtual > 2 ? 'done' : ($idxAtual === 2 ? 'active' : '') }}" data-step="entrega">
                        <div class="step-circle"><i class="bi {{ $pedido->ped_tipo_entrega === 'retirada' ? 'bi-shop' : 'bi-bicycle' }}"></i></div>
                        <div class="small fw-semibold">{{ $pedido->ped_tipo_entrega === 'retirada' ? 'Pronto' : 'Saiu p/ Entrega' }}</div>
                    </div>
                    <div class="tracking-step {{ $idxAtual === 3 ? 'done' : '' }}" data-step="concluido">
                        <div class="step-circle"><i class="bi bi-check-lg"></i></div>
                        <div class="small fw-semibold">Concluído</div>
                    </div>
                </div>

                <div class="small text-muted">
                    <i class="bi bi-arrow-repeat me-1"></i>Esta página atualiza automaticamente a cada 5 segundos.
                </div>
            </div>
        </div>

        {{-- Card do Entregador (Delivery — Padrão iFood / Zé Delivery) --}}
        @if ($pedido->ped_tipo_entrega === 'delivery')
            @php
                $motoboyNome = $pedido->motoboy?->mot_nome ?? $pedido->ped_motoboy_nome_snapshot;
                $motoboyFoto = $pedido->motoboy?->mot_foto;
                $motoboyVeiculo = $pedido->motoboy?->veiculo_resumo;
            @endphp
            <div id="boxMotoboyEntrega" class="card border-0 shadow-sm mb-4 {{ $motoboyNome ? '' : 'd-none' }}">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                         style="width: 58px; height: 58px;">
                        <img id="motoboyFotoImg"
                             src="{{ $motoboyFoto ?: '' }}"
                             alt="{{ $motoboyNome ?: 'Entregador' }}"
                             class="w-100 h-100 object-fit-cover {{ $motoboyFoto ? '' : 'd-none' }}">
                        <i id="motoboyFotoFallback" class="bi bi-bicycle fs-3 text-primary {{ $motoboyFoto ? 'd-none' : '' }}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="small text-muted text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                            Entregador responsável
                        </div>
                        <div id="motoboyNomeTexto" class="fw-bold fs-6">{{ $motoboyNome }}</div>
                        <div id="motoboyVeiculoTexto" class="small text-muted {{ $motoboyVeiculo ? '' : 'd-none' }}">
                            {{ $motoboyVeiculo }}
                        </div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="bi bi-shield-check me-1"></i>Delivery
                    </span>
                </div>
            </div>
        @endif

        {{-- Bloco Pix BR Code Nativo + Simulador de Webhook --}}
        @if ($pedido->ped_forma_pagamento === 'pix')
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-qr-code-scan text-success me-2"></i>Pagamento via Pix</h2>
                        <span id="badgeStatusPagamento" class="badge {{ $pedido->ped_status_pagamento === 'pago' ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ $pedido->status_pagamento_label }}
                            @if ($pedido->ped_pago_em)
                                ({{ $pedido->ped_pago_em->format('H:i:s') }})
                            @endif
                        </span>
                    </div>

                    <div id="boxPixConfirmado" class="alert alert-success mb-0 {{ $pedido->ped_status_pagamento === 'pago' ? '' : 'd-none' }}">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <strong>Pagamento Pix confirmado automaticamente!</strong> Seu pedido já está liberado para preparo.
                    </div>

                    <div id="boxPixPendente" class="{{ $pedido->ped_status_pagamento === 'pago' || $pedido->ped_status === 'cancelado' ? 'd-none' : '' }}">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-5 text-center">
                                <div class="p-2 bg-white border rounded-3 d-inline-block">
                                    <canvas id="pixQrCanvas"></canvas>
                                </div>
                                <div class="small text-muted mt-1">Padrão EMV / BACEN (BR Code)</div>
                            </div>
                            <div class="col-12 col-md-7">
                                <p class="small text-muted mb-2">
                                    Escaneie o QR Code no aplicativo do seu banco ou copie o código <strong>Pix Copia e Cola</strong> abaixo:
                                </p>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="text" id="pixCopiaColaInput" class="form-control font-monospace" value="{{ $pedido->ped_pix_payload }}" readonly>
                                </div>
                                @php
                                    $asaasProducaoAtivo = config('services.pix.driver') === 'asaas'
                                        && config('services.asaas.env') === 'production';
                                @endphp
                                <div class="d-grid gap-2">
                                    <button type="button" id="btnCopiarPix" class="btn btn-primary fw-semibold">
                                        <i class="bi bi-clipboard-check me-1"></i>Copiar código Pix
                                    </button>
                                    @unless ($asaasProducaoAtivo)
                                        <button type="button" id="btnSimularWebhookPix" class="btn btn-outline-success btn-sm fw-semibold">
                                            <i class="bi bi-lightning-charge-fill me-1"></i>Simular Confirmação Pix (Webhook Demo)
                                        </button>
                                    @endunless
                                </div>
                                <div class="small text-muted mt-2">
                                    @if (config('services.pix.driver') === 'asaas')
                                        <strong>Pix Automático (Asaas)</strong> • Expira em {{ (int) round(((int) config('services.asaas.expiration_seconds', 1800)) / 60) }} min • Ref: <code>{{ $pedido->ped_codigo }}</code>
                                    @else
                                        <strong>TXID:</strong> <code>{{ $pedido->ped_pix_txid }}</code> • Chave: <code>{{ $loja->col_pix_chave }}</code>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Botão WhatsApp (Rota dinâmica sob demanda — sempre sincronizado com o banco) --}}
        <div class="d-grid gap-2 mb-4">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-lg fw-bold shadow-sm">
                <i class="bi bi-whatsapp me-2"></i>Enviar Resumo do Pedido no WhatsApp
            </a>
        </div>

        {{-- Resumo Detalhado do Pedido --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-list-check text-primary me-2"></i>Resumo do Pedido
            </div>
            <div class="card-body">
                @foreach ($pedido->itens as $item)
                    <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                        <div>
                            <div class="fw-semibold">{{ $item->pei_quantidade }}x {{ $item->pei_produto_nome }}</div>
                            @if ($item->pei_variacao_nome)
                                <div class="small text-muted">{{ $item->pei_variacao_nome }}</div>
                            @endif
                            @if ($item->pei_temperatura)
                                <span class="badge bg-info-subtle text-info-emphasis">{{ $item->pei_temperatura }}</span>
                            @endif
                            @if (! empty($item->pei_adicionais_json))
                                <div class="small text-success">+ {{ collect($item->pei_adicionais_json)->pluck('nome')->implode(', ') }}</div>
                            @endif
                            @if ($item->pei_observacao)
                                <div class="small text-muted fst-italic">Obs: {{ $item->pei_observacao }}</div>
                            @endif
                        </div>
                        <span class="fw-semibold">R$ {{ number_format((float) $item->pei_subtotal, 2, ',', '.') }}</span>
                    </div>
                @endforeach

                <div class="pt-3 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span>R$ {{ number_format((float) $pedido->ped_subtotal, 2, ',', '.') }}</span>
                    </div>
                    @if ((float) $pedido->ped_desconto > 0)
                        <div class="d-flex justify-content-between mb-1 text-success">
                            <span>Cupom ({{ $pedido->ped_cupom_codigo }})</span>
                            <span>- R$ {{ number_format((float) $pedido->ped_desconto, 2, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">{{ $pedido->ped_tipo_entrega === 'retirada' ? 'Retirada no Balcão' : 'Taxa de Entrega (' . $pedido->ped_bairro_nome_snapshot . ')' }}</span>
                        <span>R$ {{ number_format((float) $pedido->ped_taxa_entrega, 2, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2">
                        <span>Total</span>
                        <span class="text-primary">R$ {{ number_format((float) $pedido->ped_total, 2, ',', '.') }}</span>
                    </div>
                </div>

                <hr>
                <div class="row g-2 small">
                    <div class="col-12 col-sm-6">
                        <div class="text-muted">Cliente</div>
                        <div class="fw-semibold">{{ $pedido->ped_cliente_nome }} • {{ $pedido->ped_cliente_whatsapp }}</div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="text-muted">Pagamento</div>
                        <div class="fw-semibold">
                            {{ $pedido->forma_pagamento_label }}
                            @if ($pedido->ped_forma_pagamento === 'dinheiro' && $pedido->ped_troco_para)
                                (Troco p/ R$ {{ number_format((float) $pedido->ped_troco_para, 2, ',', '.') }})
                            @endif
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted">Endereço / Entrega</div>
                        <div class="fw-semibold">{{ $pedido->endereco_formatado }}</div>
                        @if ($pedido->ped_endereco_referencia)
                            <div class="text-muted">Ref: {{ $pedido->ped_endereco_referencia }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center">
            <a href="{{ $loja->url_vitrine }}" class="btn btn-outline-primary">
                <i class="bi bi-bag-plus me-1"></i>Fazer um novo pedido
            </a>
        </div>
    </main>
@endsection

@push('scripts')
    @php
        $acompanharConfig = [
            'token' => $pedido->ped_token_rastreio,
            'status_url' => route('api.pedidos.status', $pedido->ped_token_rastreio, false),
            'webhook_url' => route('api.webhooks.pix', [], false),
            'pix_payload' => $pedido->ped_pix_payload,
            'pix_txid' => $pedido->ped_pix_txid,
            'tipo_entrega' => $pedido->ped_tipo_entrega,
        ];
    @endphp
    <script>
        window.ACOMPANHAR_CONFIG = @json($acompanharConfig);
    </script>
@endpush

@extends('layouts.admin')

@section('title', 'Relatórios Financeiros')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i>Relatórios Financeiros</h1>
            <div class="small text-muted">Visão executiva de faturamento, ticket médio, meios de pagamento e itens campeões.</div>
        </div>

        <div class="btn-group btn-group-sm">
            <a href="{{ route('admin.relatorios.index', ['periodo' => 'hoje']) }}" class="btn {{ $periodo === 'hoje' ? 'btn-primary' : 'btn-outline-secondary' }}">Hoje</a>
            <a href="{{ route('admin.relatorios.index', ['periodo' => '7dias']) }}" class="btn {{ $periodo === '7dias' ? 'btn-primary' : 'btn-outline-secondary' }}">7 dias</a>
            <a href="{{ route('admin.relatorios.index', ['periodo' => '30dias']) }}" class="btn {{ $periodo === '30dias' ? 'btn-primary' : 'btn-outline-secondary' }}">30 dias</a>
            <a href="{{ route('admin.relatorios.index', ['periodo' => 'tudo']) }}" class="btn {{ $periodo === 'tudo' ? 'btn-primary' : 'btn-outline-secondary' }}">Tudo</a>
        </div>
    </div>

    {{-- 4 KPIs Principais --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Faturamento Válido</div>
                    <div class="fs-3 fw-bold text-success mt-1">R$ {{ number_format($faturamento, 2, ',', '.') }}</div>
                    <div class="small text-muted">Descontos aplicados: R$ {{ number_format($totalDescontos, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Pedidos Realizados</div>
                    <div class="fs-3 fw-bold text-primary mt-1">{{ $totalPedidos }}</div>
                    <div class="small text-muted">Excluindo pedidos cancelados</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Ticket Médio</div>
                    <div class="fs-3 fw-bold text-dark mt-1">R$ {{ number_format($ticketMedio, 2, ',', '.') }}</div>
                    <div class="small text-muted">Valor médio por pedido</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Cancelados</div>
                    <div class="fs-3 fw-bold text-danger mt-1">{{ $totalCancelados }}</div>
                    <div class="small text-muted">Estoque estornado automaticamente</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Top Produtos Mais Vendidos --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-trophy-fill text-warning me-2"></i>Produtos Mais Vendidos
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Produto</th>
                                <th class="text-center">Qtd. Vendida</th>
                                <th class="text-end">Receita</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($maisVendidos as $idx => $item)
                                <tr>
                                    <td class="fw-bold text-muted">{{ $idx + 1 }}º</td>
                                    <td class="fw-semibold">{{ $item->pei_produto_nome }}</td>
                                    <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $item->qtd_vendida }}</span></td>
                                    <td class="text-end fw-bold">R$ {{ number_format((float) $item->receita, 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Sem vendas registradas no período.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Pagamentos, Entregas e Estoque Baixo --}}
        <div class="col-12 col-lg-5 d-flex flex-column gap-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-wallet2 text-primary me-2"></i>Por Forma de Pagamento
                </div>
                <div class="card-body">
                    @php $labelsPag = \App\Models\Pedido::PAGAMENTO_LABELS; @endphp
                    @forelse ($porPagamento as $row)
                        @php $pct = $faturamento > 0 ? round(((float) $row->total / $faturamento) * 100) : 0; @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $labelsPag[$row->ped_forma_pagamento] ?? $row->ped_forma_pagamento }} ({{ $row->qtd }})</span>
                                <span class="fw-bold">R$ {{ number_format((float) $row->total, 2, ',', '.') }} ({{ $pct }}%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">Sem dados no período.</div>
                    @endforelse

                    <hr>
                    <div class="small fw-bold mb-2">Delivery vs. Retirada</div>
                    <div class="d-flex gap-3 small">
                        @foreach ($porTipoEntrega as $t)
                            <div class="bg-light rounded p-2 flex-fill border">
                                <div class="text-muted">{{ $t->ped_tipo_entrega === 'retirada' ? 'Retirada' : 'Delivery' }}</div>
                                <div class="fw-bold">{{ $t->qtd }} pedido(s) • R$ {{ number_format((float) $t->total, 2, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Alerta de Estoque Baixo (&le; 12 un.)
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush small">
                        @forelse ($estoqueBaixo as $prod)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $prod->pro_nome }}</span>
                                <span class="badge {{ $prod->pro_est_quantidade === 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                    {{ $prod->pro_est_quantidade }} un.
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted text-center py-3">Todos os itens controlados estão com estoque saudável!</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Produto;
use App\Services\LojaContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RelatorioController extends Controller
{
    public function __construct(
        private readonly LojaContext $lojaContext
    ) {}

    public function index(Request $request): View
    {
        $loja = $this->lojaContext->adminLoja();
        $periodo = $request->input('periodo', 'hoje');

        $inicio = match ($periodo) {
            '7dias' => now()->subDays(6)->startOfDay(),
            '30dias' => now()->subDays(29)->startOfDay(),
            'tudo' => null,
            default => now()->startOfDay(),
        };

        $queryBase = Pedido::where('ped_loja_id', $loja->id);
        if ($inicio) {
            $queryBase->where('created_at', '>=', $inicio);
        }

        $pedidosValidos = (clone $queryBase)->where('ped_status', '!=', Pedido::STATUS_CANCELADO);
        $faturamento = (float) (clone $pedidosValidos)->sum('ped_total');
        $totalPedidos = (int) (clone $pedidosValidos)->count();
        $ticketMedio = $totalPedidos > 0 ? round($faturamento / $totalPedidos, 2) : 0.0;
        $totalCancelados = (int) (clone $queryBase)->where('ped_status', Pedido::STATUS_CANCELADO)->count();
        $totalDescontos = (float) (clone $pedidosValidos)->sum('ped_desconto');

        $porPagamento = (clone $pedidosValidos)
            ->select('ped_forma_pagamento', DB::raw('COUNT(*) as qtd'), DB::raw('SUM(ped_total) as total'))
            ->groupBy('ped_forma_pagamento')
            ->get();

        $porTipoEntrega = (clone $pedidosValidos)
            ->select('ped_tipo_entrega', DB::raw('COUNT(*) as qtd'), DB::raw('SUM(ped_total) as total'))
            ->groupBy('ped_tipo_entrega')
            ->get();

        $maisVendidos = PedidoItem::query()
            ->join('pedidos', 'pedidos.id', '=', 'pedido_itens.pei_pedido_id')
            ->where('pedidos.ped_loja_id', $loja->id)
            ->where('pedidos.ped_status', '!=', Pedido::STATUS_CANCELADO)
            ->when($inicio, fn ($q) => $q->where('pedidos.created_at', '>=', $inicio))
            ->select(
                'pedido_itens.pei_produto_nome',
                DB::raw('SUM(pedido_itens.pei_quantidade) as qtd_vendida'),
                DB::raw('SUM(pedido_itens.pei_subtotal) as receita')
            )
            ->groupBy('pedido_itens.pei_produto_nome')
            ->orderByDesc('qtd_vendida')
            ->limit(10)
            ->get();

        $estoqueBaixo = Produto::where('pro_loja_id', $loja->id)
            ->where('pro_controlar_estoque', true)
            ->where('pro_est_quantidade', '<=', 12)
            ->orderBy('pro_est_quantidade')
            ->get();

        return view('admin.relatorios', compact(
            'loja',
            'periodo',
            'faturamento',
            'totalPedidos',
            'ticketMedio',
            'totalCancelados',
            'totalDescontos',
            'porPagamento',
            'porTipoEntrega',
            'maisVendidos',
            'estoqueBaixo'
        ));
    }
}

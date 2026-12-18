<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Motoboy;
use App\Models\Pedido;
use App\Services\AsaasPixService;
use App\Services\LojaContext;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KdsController extends Controller
{
    public function __construct(
        private readonly LojaContext $lojaContext
    ) {}

    public function index(): View
    {
        $loja = $this->lojaContext->adminLoja();

        $pedidos = Pedido::with(['itens', 'bairro', 'motoboy'])
            ->where('ped_loja_id', $loja->id)
            ->where(function ($q) {
                $q->whereIn('ped_status', [Pedido::STATUS_NOVO, Pedido::STATUS_PREPARO, Pedido::STATUS_ENTREGA])
                    ->orWhere(function ($q2) {
                        $q2->whereIn('ped_status', [Pedido::STATUS_CONCLUIDO, Pedido::STATUS_CANCELADO])
                            ->whereDate('created_at', today());
                    });
            })
            ->orderByDesc('created_at')
            ->get();

        $ultimoId = $pedidos->max('id') ?? 0;

        return view('admin.kds', compact('loja', 'pedidos', 'ultimoId'));
    }

    public function poll(Request $request): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();

        $pedidos = Pedido::with(['itens', 'bairro', 'motoboy'])
            ->where('ped_loja_id', $loja->id)
            ->where(function ($q) {
                $q->whereIn('ped_status', [Pedido::STATUS_NOVO, Pedido::STATUS_PREPARO, Pedido::STATUS_ENTREGA])
                    ->orWhere(function ($q2) {
                        $q2->whereIn('ped_status', [Pedido::STATUS_CONCLUIDO, Pedido::STATUS_CANCELADO])
                            ->whereDate('created_at', today());
                    });
            })
            ->orderByDesc('created_at')
            ->get();

        $motoboysAtivos = Motoboy::where('mot_loja_id', $loja->id)
            ->ativos()
            ->orderBy('mot_nome')
            ->get()
            ->map(fn (Motoboy $m) => [
                'id' => $m->id,
                'nome' => $m->mot_nome,
                'telefone' => $m->mot_telefone,
                'foto' => $m->mot_foto,
                'veiculo_tipo' => $m->mot_veiculo_tipo,
                'veiculo_modelo' => $m->mot_veiculo_modelo,
                'veiculo_placa' => $m->mot_veiculo_placa,
                'veiculo_resumo' => $m->veiculo_resumo,
            ])
            ->values();

        $serializados = $pedidos->map(function (Pedido $p) {
            return [
                'id' => $p->id,
                'codigo' => $p->ped_codigo,
                'token_rastreio' => $p->ped_token_rastreio,
                'cliente_nome' => $p->ped_cliente_nome,
                'cliente_whatsapp' => $p->ped_cliente_whatsapp,
                'tipo_entrega' => $p->ped_tipo_entrega,
                'motoboy_id' => $p->ped_motoboy_id,
                'motoboy_nome_snapshot' => $p->ped_motoboy_nome_snapshot,
                'motoboy' => $p->motoboy ? [
                    'id' => $p->motoboy->id,
                    'nome' => $p->motoboy->mot_nome,
                    'telefone' => $p->motoboy->mot_telefone,
                    'foto' => $p->motoboy->mot_foto,
                    'veiculo_resumo' => $p->motoboy->veiculo_resumo,
                    'veiculo_placa' => $p->motoboy->mot_veiculo_placa,
                ] : null,
                'endereco_formatado' => $p->endereco_formatado,
                'endereco_referencia' => $p->ped_endereco_referencia,
                'forma_pagamento' => $p->ped_forma_pagamento,
                'forma_pagamento_label' => $p->forma_pagamento_label,
                'troco_para' => $p->ped_troco_para ? (float) $p->ped_troco_para : null,
                'status_pagamento' => $p->ped_status_pagamento,
                'status_pagamento_label' => $p->status_pagamento_label,
                'status' => $p->ped_status,
                'status_label' => $p->status_label,
                'subtotal' => (float) $p->ped_subtotal,
                'desconto' => (float) $p->ped_desconto,
                'cupom_codigo' => $p->ped_cupom_codigo,
                'taxa_entrega' => (float) $p->ped_taxa_entrega,
                'total' => (float) $p->ped_total,
                'pix_txid' => $p->ped_pix_txid,
                'observacao' => $p->ped_observacao,
                'confirmou_maioridade' => $p->ped_confirmou_maioridade,
                'motivo_cancelamento' => $p->ped_motivo_cancelamento,
                'criado_ha' => $p->created_at?->diffForHumans(),
                'horario' => $p->created_at?->format('H:i'),
                'imprimir_url' => route('admin.pedidos.imprimir', $p),
                'rastrear_url' => route('pedido.acompanhar', $p->ped_token_rastreio),
                'whatsapp_url' => route('pedido.whatsapp', $p->ped_token_rastreio),
                'itens' => $p->itens->map(fn ($i) => [
                    'quantidade' => $i->pei_quantidade,
                    'produto_nome' => $i->pei_produto_nome,
                    'variacao_nome' => $i->pei_variacao_nome,
                    'temperatura' => $i->pei_temperatura,
                    'adicionais' => $i->pei_adicionais_json ?? [],
                    'observacao' => $i->pei_observacao,
                    'subtotal' => (float) $i->pei_subtotal,
                ])->values(),
            ];
        })->values();

        return response()->json([
            'loja_id' => $loja->id,
            'loja_aberta' => $loja->col_aberta,
            'novos_ids' => $pedidos->where('ped_status', Pedido::STATUS_NOVO)->pluck('id')->values(),
            'ultimo_id' => $pedidos->max('id') ?? 0,
            'motoboys_ativos' => $motoboysAtivos,
            'pedidos' => $serializados,
            'contadores' => [
                'novo' => $pedidos->where('ped_status', Pedido::STATUS_NOVO)->count(),
                'preparo' => $pedidos->where('ped_status', Pedido::STATUS_PREPARO)->count(),
                'entrega' => $pedidos->where('ped_status', Pedido::STATUS_ENTREGA)->count(),
                'concluido' => $pedidos->where('ped_status', Pedido::STATUS_CONCLUIDO)->count(),
                'cancelado' => $pedidos->where('ped_status', Pedido::STATUS_CANCELADO)->count(),
            ],
        ]);
    }

    public function atualizarStatus(Request $request, Pedido $pedido, OrderService $orderService): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $pedido->ped_loja_id === (int) $loja->id, 404);

        $dados = $request->validate([
            'status' => ['required', 'in:novo,preparo,entrega,concluido,cancelado'],
            'motivo_cancelamento' => ['nullable', 'string', 'max:255'],
            'motoboy_id' => ['nullable', 'integer', 'exists:motoboys,id'],
        ]);

        $atualizado = $orderService->atualizarStatus(
            $pedido,
            $dados['status'],
            $dados['motivo_cancelamento'] ?? null,
            isset($dados['motoboy_id']) ? (int) $dados['motoboy_id'] : null
        );

        return response()->json([
            'ok' => true,
            'pedido_id' => $atualizado->id,
            'status' => $atualizado->ped_status,
            'status_label' => $atualizado->status_label,
            'status_pagamento' => $atualizado->ped_status_pagamento,
            'motoboy_id' => $atualizado->ped_motoboy_id,
            'motoboy_nome' => $atualizado->ped_motoboy_nome_snapshot,
        ]);
    }

    public function atribuirMotoboy(Request $request, Pedido $pedido, OrderService $orderService): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $pedido->ped_loja_id === (int) $loja->id, 404);

        $dados = $request->validate([
            'motoboy_id' => ['nullable', 'integer', 'exists:motoboys,id'],
        ]);

        $motoboyId = isset($dados['motoboy_id']) && $dados['motoboy_id'] !== ''
            ? (int) $dados['motoboy_id']
            : null;

        $atualizado = $orderService->atribuirMotoboy($pedido, $motoboyId);

        return response()->json([
            'ok' => true,
            'pedido_id' => $atualizado->id,
            'motoboy_id' => $atualizado->ped_motoboy_id,
            'motoboy_nome' => $atualizado->ped_motoboy_nome_snapshot,
        ]);
    }

    public function simularPix(Pedido $pedido, OrderService $orderService): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $pedido->ped_loja_id === (int) $loja->id, 404);

        if (! $pedido->ped_pix_txid) {
            return response()->json(['ok' => false, 'mensagem' => 'Pedido não possui cobrança Pix.'], 422);
        }

        $atualizado = $orderService->confirmarPagamentoPixPorTxid($pedido->ped_pix_txid);

        return response()->json([
            'ok' => true,
            'mensagem' => "Pix confirmado via webhook para #{$atualizado->ped_codigo}.",
            'status_pagamento' => $atualizado->ped_status_pagamento,
        ]);
    }

    public function verificarPix(Pedido $pedido, AsaasPixService $asaas, OrderService $orderService): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $pedido->ped_loja_id === (int) $loja->id, 404);

        if ($pedido->ped_forma_pagamento !== 'pix') {
            return response()->json(['ok' => false, 'pago' => false, 'mensagem' => 'Este pedido não é via Pix.'], 422);
        }

        if ($pedido->ped_status === Pedido::STATUS_CANCELADO) {
            return response()->json(['ok' => false, 'pago' => false, 'mensagem' => 'Este pedido está cancelado.'], 422);
        }

        if ($pedido->ped_status_pagamento === 'pago') {
            return response()->json([
                'ok' => true,
                'pago' => true,
                'status_pagamento' => 'pago',
                'mensagem' => "O pedido #{$pedido->ped_codigo} já está confirmado como Pago.",
            ]);
        }

        if (! $asaas->estaAtivo()) {
            return response()->json([
                'ok' => false,
                'pago' => false,
                'mensagem' => 'A consulta automática está disponível apenas quando PIX_DRIVER=asaas estiver ativo.',
            ], 422);
        }

        $resultado = $asaas->consultarPagamentoRecebido($pedido);

        if (! $resultado['ok']) {
            return response()->json([
                'ok' => false,
                'pago' => false,
                'status_pagamento' => $pedido->ped_status_pagamento,
                'mensagem' => $resultado['mensagem'],
            ], 502);
        }

        if ($resultado['pago']) {
            $atualizado = $orderService->confirmarPagamentoPixPorReferencia(
                $resultado['pix_qr_code_id'] ?: $pedido->ped_pix_txid,
                $pedido->ped_codigo
            );

            return response()->json([
                'ok' => true,
                'pago' => true,
                'status_pagamento' => $atualizado?->ped_status_pagamento ?? 'pago',
                'mensagem' => $resultado['mensagem'],
            ]);
        }

        return response()->json([
            'ok' => true,
            'pago' => false,
            'status_pagamento' => $pedido->ped_status_pagamento,
            'mensagem' => $resultado['mensagem'],
        ]);
    }

    public function imprimirComanda(Pedido $pedido): View
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $pedido->ped_loja_id === (int) $loja->id, 404);

        $pedido->load(['itens', 'bairro', 'motoboy']);

        return view('admin.comanda', compact('loja', 'pedido'));
    }
}

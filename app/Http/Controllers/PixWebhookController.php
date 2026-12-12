<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PixWebhookController extends Controller
{
    public function receber(
        Request $request,
        OrderService $orderService,
        PaymentGatewayInterface $gateway
    ): JsonResponse {
        if (! $gateway->validarWebhook($request->header('X-Webhook-Secret'))) {
            return response()->json(['ok' => false, 'mensagem' => 'Assinatura de webhook inválida.'], 401);
        }

        $dados = $request->validate([
            'txid' => ['required', 'string', 'max:60'],
        ]);

        $pedido = $orderService->confirmarPagamentoPixPorTxid($dados['txid']);

        return response()->json([
            'ok' => true,
            'mensagem' => "Pagamento Pix confirmado para o pedido {$pedido->ped_codigo}.",
            'pedido' => [
                'codigo' => $pedido->ped_codigo,
                'status' => $pedido->ped_status,
                'status_pagamento' => $pedido->ped_status_pagamento,
                'pago_em' => $pedido->ped_pago_em?->toIso8601String(),
            ],
        ]);
    }
}

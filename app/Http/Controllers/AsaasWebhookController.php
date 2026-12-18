<?php

namespace App\Http\Controllers;

use App\Services\AsaasPixService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AsaasWebhookController extends Controller
{
    public function receber(
        Request $request,
        AsaasPixService $asaas,
        OrderService $orderService
    ): JsonResponse {
        $token = $request->header('asaas-access-token');

        if (! $asaas->validarWebhook($token)) {
            Log::warning('AsaasWebhook: token inválido ou ausente.', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'ok' => false,
                'mensagem' => 'Token de webhook Asaas inválido.',
            ], 401);
        }

        $evento = strtoupper(trim((string) $request->input('event', '')));
        $payment = $request->input('payment', []);

        // Apenas confirma pagamento nos eventos oficiais de recebimento
        if (! in_array($evento, ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'], true)) {
            return response()->json([
                'ok' => true,
                'ignorado' => true,
                'evento' => $evento,
            ]);
        }

        $pixQrCodeId = is_array($payment) ? ($payment['pixQrCodeId'] ?? $payment['id'] ?? null) : null;
        $externalRef = is_array($payment) ? ($payment['externalReference'] ?? null) : null;

        $pedido = $orderService->confirmarPagamentoPixPorReferencia(
            is_string($pixQrCodeId) ? $pixQrCodeId : null,
            is_string($externalRef) ? $externalRef : null
        );

        if (! $pedido) {
            Log::info('AsaasWebhook: pagamento recebido sem pedido correspondente na loja (ignorado).', [
                'evento' => $evento,
                'pixQrCodeId' => $pixQrCodeId,
                'externalReference' => $externalRef,
            ]);

            return response()->json([
                'ok' => true,
                'ignorado' => true,
                'motivo' => 'pedido_nao_encontrado',
            ]);
        }

        Log::info('AsaasWebhook: pagamento Pix confirmado automaticamente.', [
            'evento' => $evento,
            'pedido_codigo' => $pedido->ped_codigo,
            'txid' => $pedido->ped_pix_txid,
        ]);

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

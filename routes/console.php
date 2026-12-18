<?php

use App\Models\Pedido;
use App\Services\AsaasPixService;
use App\Services\OrderService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('whatsapp:check-connection', function (WhatsAppService $whatsapp) {
    if (! $whatsapp->isEnabled()) {
        $this->line('Integração WhatsApp desabilitada (WHATSAPP_ENABLED=false).');

        return;
    }

    $instance = $whatsapp->getInstance();
    $cacheKey = "whatsapp_last_known_state:{$instance}";
    $ultimoEstado = Cache::get($cacheKey);
    $conectado = $whatsapp->isConnected(forceRefresh: true);

    if ($ultimoEstado === true && ! $conectado) {
        $whatsapp->notificarAlerta(
            'WhatsApp Desconectado!',
            "A instância '{$instance}' mudou de conectada para desconectada. Verifique se houve queda de protocolo da Meta ou necessidade de novo QR Code.",
            ['previous_state' => true, 'current_state' => false]
        );
        $this->error("ALERTA: Instância '{$instance}' desconectada!");
    } elseif ($ultimoEstado === false && $conectado) {
        $whatsapp->notificarAlerta(
            'WhatsApp Reconectado',
            "A instância '{$instance}' voltou a ficar online e os envios da fila serão retomados.",
            ['previous_state' => false, 'current_state' => true]
        );
        $this->info("Instância '{$instance}' reconectada.");
    } else {
        $this->line("Instância '{$instance}': " . ($conectado ? 'CONECTADA' : 'DESCONECTADA'));
    }

    Cache::forever($cacheKey, $conectado);
})->purpose('Verifica a saúde da instância WhatsApp (Evolution API v2) e dispara alertas de queda/reconexão');

Schedule::command('whatsapp:check-connection')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Artisan::command('pix:reconciliar-asaas {--horas=2 : Janela em horas para buscar pedidos Pix pendentes}', function (
    AsaasPixService $asaas,
    OrderService $orderService
) {
    if (! $asaas->estaAtivo()) {
        $this->line('Reconciliação Asaas ignorada (PIX_DRIVER não está configurado como asaas ou ASAAS_API_KEY vazia).');

        return;
    }

    $horas = max(1, min(72, (int) $this->option('horas')));

    $pendentes = Pedido::query()
        ->where('ped_forma_pagamento', 'pix')
        ->where('ped_status_pagamento', 'pendente')
        ->where('ped_status', '!=', Pedido::STATUS_CANCELADO)
        ->whereNotNull('ped_pix_txid')
        ->where('created_at', '>=', now()->subHours($horas))
        ->orderBy('id')
        ->limit(30)
        ->get();

    if ($pendentes->isEmpty()) {
        $this->line('Nenhum pedido Pix pendente para reconciliar.');

        return;
    }

    $confirmados = 0;

    foreach ($pendentes as $pedido) {
        $resultado = $asaas->consultarPagamentoRecebido($pedido);

        if ($resultado['ok'] && $resultado['pago']) {
            $atualizado = $orderService->confirmarPagamentoPixPorReferencia(
                $resultado['pix_qr_code_id'] ?: $pedido->ped_pix_txid,
                $pedido->ped_codigo
            );

            if ($atualizado && $atualizado->ped_status_pagamento === 'pago') {
                $confirmados++;
                Log::info('pix:reconciliar-asaas: pagamento confirmado via reconciliação automática.', [
                    'pedido' => $atualizado->ped_codigo,
                    'payment_id' => $resultado['payment_id'],
                    'status_asaas' => $resultado['status'],
                ]);
                $this->info("Confirmado: #{$atualizado->ped_codigo} (Asaas {$resultado['payment_id']})");
            }
        }
    }

    $this->line("Reconciliação concluída: {$pendentes->count()} verificado(s), {$confirmados} confirmado(s).");
})->purpose('Reconcilia pedidos Pix pendentes consultando a API oficial do Asaas (rede de segurança para webhooks)');

Schedule::command('pix:reconciliar-asaas')
    ->everyMinute()
    ->withoutOverlapping();

<?php

use App\Services\WhatsAppService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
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

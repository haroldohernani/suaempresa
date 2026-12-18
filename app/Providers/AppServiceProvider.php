<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Jobs\NotificarStatusPedidoWhatsAppJob;
use App\Models\ConfiguracaoLoja;
use App\Models\Pedido;
use App\Observers\PedidoObserver;
use App\Services\AsaasPixService;
use App\Services\LojaContext;
use App\Services\PixBrCodeService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            return config('services.pix.driver', 'brcode') === 'asaas'
                ? $app->make(AsaasPixService::class)
                : $app->make(PixBrCodeService::class);
        });
        $this->app->singleton(LojaContext::class);
    }

    public function boot(): void
    {
        Pedido::observe(PedidoObserver::class);

        // Rate Limiting da fila WhatsApp: 1 envio a cada 2 segundos por instância (compatível com CACHE_STORE=database)
        RateLimiter::for('whatsapp', function (object $job) {
            $chaveInstancia = $job instanceof NotificarStatusPedidoWhatsAppJob
                ? $job->resolveInstance()
                : (string) config('services.whatsapp.instance', 'pedidos_dev');

            return Limit::perSecond(1, 2)->by("whatsapp:{$chaveInstancia}");
        });

        View::composer('layouts.admin', function ($view) {
            if (! Auth::check()) {
                return;
            }

            $user = Auth::user();
            $lojaContext = app(LojaContext::class);
            $lojaAtivaAdmin = $lojaContext->adminLoja($user);
            $lojasAdmin = $user && $user->isAdministrador()
                ? ConfiguracaoLoja::orderByDesc('col_padrao')->orderBy('col_nome_loja')->get()
                : collect([$lojaAtivaAdmin]);

            $view->with('lojaAtivaAdmin', $lojaAtivaAdmin);
            $view->with('lojasAdmin', $lojasAdmin);
        });
    }
}

<?php

use App\Http\Controllers\AsaasWebhookController;
use App\Http\Controllers\LojaController;
use App\Http\Controllers\PixWebhookController;
use Illuminate\Support\Facades\Route;

// ==========================================
// APIs Públicas Stateless (Guest Checkout & Webhooks Pix)
// ==========================================
Route::post('/cupons/validar', [LojaController::class, 'validarCupom'])
    ->middleware('throttle:30,1')
    ->name('api.cupons.validar');

Route::post('/pedidos', [LojaController::class, 'criarPedido'])
    ->middleware('throttle:15,1')
    ->name('api.pedidos.criar');

Route::get('/pedidos/{token}/status', [LojaController::class, 'statusPedido'])
    ->middleware('throttle:60,1')
    ->name('api.pedidos.status');

Route::post('/webhooks/pix', [PixWebhookController::class, 'receber'])
    ->middleware('throttle:60,1')
    ->name('api.webhooks.pix');

Route::post('/webhooks/asaas', [AsaasWebhookController::class, 'receber'])
    ->middleware('throttle:60,1')
    ->name('api.webhooks.asaas');

<?php

use App\Http\Controllers\Admin\KdsController;
use App\Http\Controllers\Admin\LojaGestaoController;
use App\Http\Controllers\Admin\OperacaoController;
use App\Http\Controllers\Admin\ProdutoController;
use App\Http\Controllers\Admin\RelatorioController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\LojaController;
use Illuminate\Support\Facades\Route;

// ==========================================
// 1. Loja Pública (Guest Checkout Mobile-First — Multi-Loja)
// ==========================================
Route::get('/', [LojaController::class, 'index'])->name('loja.index');
Route::get('/loja/{slug}', [LojaController::class, 'exibirPorSlug'])->name('loja.slug');
Route::get('/pedido/{token}', [LojaController::class, 'acompanharPedido'])->name('pedido.acompanhar');
Route::get('/pedido/{token}/whatsapp', [LojaController::class, 'redirecionarWhatsApp'])->name('pedido.whatsapp');

// Renovação transparente de CSRF para telas autenticadas/web de longa duração
Route::get('/csrf-token', fn () => response()->json(['csrf_token' => csrf_token()]))
    ->name('csrf.token');

// ==========================================
// 2. Autenticação do Painel Admin (Breeze)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ==========================================
// 3. Painel Administrativo / KDS / Gestão
// ==========================================
Route::middleware(['auth', 'active.user'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.kds'));

    // KDS - Gestor de Pedidos em Tempo Real (Administrador e Atendente)
    Route::get('/kds', [KdsController::class, 'index'])->name('kds');
    Route::get('/api/pedidos/poll', [KdsController::class, 'poll'])->name('api.pedidos.poll');
    Route::patch('/api/pedidos/{pedido}/status', [KdsController::class, 'atualizarStatus'])->name('api.pedidos.status');
    Route::patch('/api/pedidos/{pedido}/motoboy', [KdsController::class, 'atribuirMotoboy'])->name('api.pedidos.motoboy');
    Route::post('/api/pedidos/{pedido}/simular-pix', [KdsController::class, 'simularPix'])->name('api.pedidos.simular_pix');
    Route::post('/api/pedidos/{pedido}/verificar-pix', [KdsController::class, 'verificarPix'])->name('api.pedidos.verificar_pix');
    Route::get('/pedidos/{pedido}/imprimir', [KdsController::class, 'imprimirComanda'])->name('pedidos.imprimir');
    // Permissão controlada em User::podeAlterarStatusLoja() (hoje Administrador e Atendente)
    Route::post('/api/loja/toggle-aberta', [OperacaoController::class, 'toggleAberta'])->name('api.loja.toggle');

    // Cardápio, Categorias e Estoque (Administrador e Atendente)
    Route::get('/cardapio', [ProdutoController::class, 'index'])->name('cardapio.index');
    Route::post('/cardapio/produtos', [ProdutoController::class, 'store'])->name('cardapio.produtos.store');
    Route::put('/cardapio/produtos/{produto}', [ProdutoController::class, 'update'])->name('cardapio.produtos.update');
    Route::delete('/cardapio/produtos/{produto}', [ProdutoController::class, 'destroy'])->name('cardapio.produtos.destroy');
    Route::patch('/api/produtos/{produto}/toggle', [ProdutoController::class, 'toggleAtivo'])->name('api.produtos.toggle');
    Route::patch('/api/produtos/{produto}/toggle-adicionais', [ProdutoController::class, 'toggleAdicionais'])->name('api.produtos.toggle_adicionais');
    Route::patch('/api/produtos/{produto}/toggle-upsell', [ProdutoController::class, 'toggleUpsell'])->name('api.produtos.toggle_upsell');
    Route::patch('/api/variacoes/{variacao}/toggle', [ProdutoController::class, 'toggleVariacaoIndividual'])->name('api.variacoes.toggle');
    Route::patch('/api/adicionais/{adicional}/toggle', [ProdutoController::class, 'toggleAdicionalIndividual'])->name('api.adicionais.toggle');
    Route::patch('/api/produtos/{produto}/estoque', [ProdutoController::class, 'ajustarEstoque'])->name('api.produtos.estoque');
    Route::post('/cardapio/categorias', [ProdutoController::class, 'storeCategoria'])->name('cardapio.categorias.store');
    Route::put('/cardapio/categorias/{categoria}', [ProdutoController::class, 'updateCategoria'])->name('cardapio.categorias.update');
    Route::patch('/cardapio/categorias/{categoria}/toggle', [ProdutoController::class, 'toggleCategoria'])->name('cardapio.categorias.toggle');

    // Módulos Exclusivos do Administrador (Lojas, Operação, Bairros, Cupons, Motoboys, Usuários e Relatórios)
    Route::middleware('admin.only')->group(function () {
        // Gestão Multi-Loja
        Route::get('/lojas', [LojaGestaoController::class, 'index'])->name('lojas.index');
        Route::post('/lojas', [LojaGestaoController::class, 'store'])->name('lojas.store');
        Route::put('/lojas/{loja}', [LojaGestaoController::class, 'update'])->name('lojas.update');
        Route::patch('/lojas/{loja}/toggle', [LojaGestaoController::class, 'toggle'])->name('lojas.toggle');
        Route::post('/lojas/selecionar', [LojaGestaoController::class, 'selecionar'])->name('lojas.selecionar');

        Route::get('/operacao', [OperacaoController::class, 'index'])->name('operacao.index');
        Route::put('/operacao/loja', [OperacaoController::class, 'atualizarLoja'])->name('operacao.loja.update');
        Route::post('/operacao/bairros', [OperacaoController::class, 'storeBairro'])->name('operacao.bairros.store');
        Route::put('/operacao/bairros/{bairro}', [OperacaoController::class, 'updateBairro'])->name('operacao.bairros.update');
        Route::patch('/operacao/bairros/{bairro}/toggle', [OperacaoController::class, 'toggleBairro'])->name('operacao.bairros.toggle');
        Route::delete('/operacao/bairros/{bairro}', [OperacaoController::class, 'destroyBairro'])->name('operacao.bairros.destroy');
        Route::post('/operacao/cupons', [OperacaoController::class, 'storeCupom'])->name('operacao.cupons.store');
        Route::put('/operacao/cupons/{cupom}', [OperacaoController::class, 'updateCupom'])->name('operacao.cupons.update');
        Route::patch('/operacao/cupons/{cupom}/toggle', [OperacaoController::class, 'toggleCupom'])->name('operacao.cupons.toggle');
        Route::delete('/operacao/cupons/{cupom}', [OperacaoController::class, 'destroyCupom'])->name('operacao.cupons.destroy');
        Route::post('/operacao/motoboys', [OperacaoController::class, 'storeMotoboy'])->name('operacao.motoboys.store');
        Route::put('/operacao/motoboys/{motoboy}', [OperacaoController::class, 'updateMotoboy'])->name('operacao.motoboys.update');
        Route::patch('/operacao/motoboys/{motoboy}/toggle', [OperacaoController::class, 'toggleMotoboy'])->name('operacao.motoboys.toggle');
        Route::post('/operacao/usuarios', [OperacaoController::class, 'storeUsuario'])->name('operacao.usuarios.store');
        Route::put('/operacao/usuarios/{usuario}', [OperacaoController::class, 'updateUsuario'])->name('operacao.usuarios.update');
        Route::patch('/operacao/usuarios/{usuario}/toggle', [OperacaoController::class, 'toggleUsuario'])->name('operacao.usuarios.toggle');

        // Relatórios Financeiros
        Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
    });
});

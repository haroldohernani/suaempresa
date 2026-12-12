<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#d9480f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="{{ ($loja->col_logo ?? null) ?: '/icons/icon.svg' }}">
    <title>@yield('title', ($loja->col_nome_loja ?? 'Pedidos Online') . ' — Pedidos Online')</title>
    @vite(['resources/scss/app.scss', 'resources/ts/app.ts'])
    @stack('vite')
</head>
<body>
    @yield('content')

    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
        <div id="lojaToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fw-semibold" id="lojaToastBody">Item adicionado!</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>

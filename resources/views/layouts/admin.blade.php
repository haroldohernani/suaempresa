<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ ($loja->col_logo ?? null) ?: '/icons/icon.svg' }}">
    <title>@yield('title', 'Painel Administrativo') — {{ $loja->col_nome_loja ?? 'Pedidos Online' }}</title>
    @vite(['resources/scss/app.scss', 'resources/ts/app.ts'])
    @stack('vite')
</head>
<body class="admin-body">
    @php
        $lojaNav = $lojaAtivaAdmin ?? $loja ?? null;
        $usuarioLogado = auth()->user();
        $ehAdmin = $usuarioLogado?->isAdministrador() ?? false;
    @endphp
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('admin.kds') }}">
                @if (! empty($lojaNav?->col_logo))
                    <img src="{{ $lojaNav->col_logo }}" alt="{{ $lojaNav->col_nome_loja }}" class="rounded bg-white" style="width: 30px; height: 30px; object-fit: contain; padding: 2px;">
                @else
                    <i class="bi bi-bag-check-fill text-primary"></i>
                @endif
                <span>{{ $lojaNav->col_nome_loja ?? 'Painel Delivery' }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="adminNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.kds') ? 'active fw-semibold text-white' : '' }}" href="{{ route('admin.kds') }}">
                            <i class="bi bi-kanban me-1"></i>KDS Pedidos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.cardapio.*') ? 'active fw-semibold text-white' : '' }}" href="{{ route('admin.cardapio.index') }}">
                            <i class="bi bi-box-seam me-1"></i>Cardápio &amp; Estoque
                        </a>
                    </li>
                    @if ($ehAdmin)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.operacao.*') ? 'active fw-semibold text-white' : '' }}" href="{{ route('admin.operacao.index') }}">
                                <i class="bi bi-sliders me-1"></i>Operação, Bairros &amp; Cupons
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.relatorios.*') ? 'active fw-semibold text-white' : '' }}" href="{{ route('admin.relatorios.index') }}">
                                <i class="bi bi-bar-chart-line me-1"></i>Relatórios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.lojas.*') ? 'active fw-semibold text-white' : '' }}" href="{{ route('admin.lojas.index') }}">
                                <i class="bi bi-buildings me-1"></i>Lojas
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($ehAdmin && isset($lojasAdmin) && $lojasAdmin->count() > 0)
                        <form method="POST" action="{{ route('admin.lojas.selecionar') }}" class="d-flex align-items-center">
                            @csrf
                            <input type="hidden" name="destino" value="back">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-secondary text-white border-secondary" title="Loja ativa em gerenciamento">
                                    <i class="bi bi-shop"></i>
                                </span>
                                <select name="loja_id" class="form-select form-select-sm bg-dark text-white border-secondary" style="max-width: 190px;" onchange="this.form.submit()" aria-label="Alternar loja ativa">
                                    @foreach ($lojasAdmin as $lOpt)
                                        <option value="{{ $lOpt->id }}" {{ $lojaNav && $lojaNav->id === $lOpt->id ? 'selected' : '' }}>
                                            {{ $lOpt->col_nome_loja }}{{ $lOpt->col_ativa ? '' : ' (Pausada)' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>
                    @endif
                    @if ($usuarioLogado)
                        <div class="d-none d-xl-flex align-items-center gap-2 px-2 py-1 rounded bg-secondary bg-opacity-25 text-white small">
                            @if ($usuarioLogado->use_foto)
                                <img src="{{ $usuarioLogado->use_foto }}" alt="{{ $usuarioLogado->name }}" class="rounded-circle object-fit-cover border border-light" style="width: 26px; height: 26px;">
                            @else
                                <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 0.72rem;">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                            @endif
                            <div class="lh-sm">
                                <div class="fw-semibold" style="font-size: 0.78rem;">{{ $usuarioLogado->name }}</div>
                                <div class="text-white-50" style="font-size: 0.68rem;">{{ $usuarioLogado->use_tipo }}</div>
                            </div>
                        </div>
                    @endif
                    <a href="{{ $lojaNav?->url_vitrine ?? route('loja.index') }}" target="_blank" class="btn btn-sm btn-outline-light">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Ver Loja
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-box-arrow-right me-1"></i>Sair
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-3 px-lg-4 py-4">
        @if (session('sucesso'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('sucesso') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('erro'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-shield-exclamation me-2"></i>{{ session('erro') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <strong>Verifique os campos:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>

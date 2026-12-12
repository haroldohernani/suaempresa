@extends('layouts.loja')

@section('title', 'Login Administrativo — ' . $loja->col_nome_loja)

@section('content')
    <div class="min-vh-100 d-flex align-items-center justify-content-center py-5 px-3">
        <div class="card border-0 shadow-lg" style="max-width: 420px; width: 100%;">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    @if ($loja->col_logo)
                        <div class="mb-2">
                            <img src="{{ $loja->col_logo }}" alt="{{ $loja->col_nome_loja }}" style="max-height: 76px; max-width: 180px; object-fit: contain;">
                        </div>
                    @else
                        <div class="display-6 text-primary mb-2"><i class="bi bi-shield-lock-fill"></i></div>
                    @endif
                    <h1 class="h4 fw-bold mb-1">Painel Administrativo</h1>
                    <p class="small text-muted mb-0">{{ $loja->col_nome_loja }}</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">E-mail</label>
                        <input type="email" name="email" id="email" class="form-control"
                               value="{{ old('email', app()->isLocal() ? 'admin@emporioexpress.com.br' : '') }}"
                               autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Senha</label>
                        <input type="password" name="password" id="password" class="form-control"
                               value="{{ app()->isLocal() ? 'admin123' : '' }}"
                               autocomplete="current-password" required>
                    </div>
                    <div class="form-check mb-4">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input" checked>
                        <label for="remember" class="form-check-label small">Manter conectado</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Entrar no Painel KDS
                    </button>
                </form>

                <!-- <div class="alert alert-light border small mt-4 mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-info-circle text-primary me-1"></i>Acesso Demonstração:</div>
                    <div>E-mail: <code>admin@emporioexpress.com.br</code></div>
                    <div>Senha: <code>admin123</code></div>
                </div> -->

                <div class="text-center">
                    <a href="{{ route('loja.index') }}" class="small text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i>Voltar para o cardápio público
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

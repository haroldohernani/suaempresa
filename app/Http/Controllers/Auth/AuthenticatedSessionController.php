<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracaoLoja;
use App\Services\LojaContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        $loja = ConfiguracaoLoja::principal();

        return view('auth.login', compact('loja'));
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciais = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe o e-mail de acesso.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe sua senha.',
        ]);

        if (! Auth::attempt($credenciais, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'E-mail ou senha inválidos.'])
                ->onlyInput('email');
        }

        $usuario = $request->user();
        if ($usuario && ! $usuario->isAtivo()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Este usuário está inativo. Contate o administrador.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Inicializa o contexto de loja da sessão (Atendente -> loja vinculada; Admin -> loja principal)
        $lojaContext = app(LojaContext::class);
        $lojaContext->selecionarLojaAdmin($lojaContext->adminLoja($usuario));

        return redirect()->intended(route('admin.kds'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('loja.index');
    }
}

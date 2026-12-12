<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdministrador()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'mensagem' => 'Acesso restrito a usuários Administradores.',
                ], 403);
            }

            return redirect()->route('admin.kds')
                ->with('erro', 'Acesso restrito: este módulo é exclusivo para usuários Administradores.');
        }

        return $next($request);
    }
}

<?php

namespace App\Services;

use App\Models\ConfiguracaoLoja;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Resolve e mantém o contexto da loja ativa tanto no Painel Administrativo quanto na Vitrine Pública.
 * - Administrador (use_loja_id = null): pode alternar livremente entre todas as lojas via sessão.
 * - Atendente (use_loja_id = ID): fica estritamente travado na sua loja vinculada.
 */
class LojaContext
{
    public const SESSION_KEY = 'admin_loja_id';

    public function adminLoja(?User $user = null): ConfiguracaoLoja
    {
        $user = $user ?? Auth::user();

        if ($user instanceof User && ! $user->isAdministrador()) {
            if ($user->use_loja_id) {
                $lojaVinculada = ConfiguracaoLoja::find($user->use_loja_id);
                if ($lojaVinculada) {
                    return $lojaVinculada;
                }
            }

            return ConfiguracaoLoja::principal();
        }

        if (app()->bound('session') && session()->has(self::SESSION_KEY)) {
            $lojaId = (int) session(self::SESSION_KEY);
            if ($lojaId > 0) {
                $loja = ConfiguracaoLoja::find($lojaId);
                if ($loja) {
                    return $loja;
                }
            }
        }

        $principal = ConfiguracaoLoja::principal();
        if (app()->bound('session')) {
            session([self::SESSION_KEY => $principal->id]);
        }

        return $principal;
    }

    public function selecionarLojaAdmin(ConfiguracaoLoja $loja): void
    {
        if (app()->bound('session')) {
            session([self::SESSION_KEY => $loja->id]);
        }
    }

    public function resolverVitrine(?string $slug = null): ConfiguracaoLoja
    {
        if ($slug !== null && trim($slug) !== '') {
            return ConfiguracaoLoja::where('col_slug', trim($slug))
                ->where('col_ativa', true)
                ->firstOrFail();
        }

        return ConfiguracaoLoja::principal();
    }

    public function resolverParaApi(?int $lojaId = null, ?string $lojaSlug = null): ConfiguracaoLoja
    {
        if ($lojaId !== null && $lojaId > 0) {
            return ConfiguracaoLoja::whereKey($lojaId)
                ->where('col_ativa', true)
                ->firstOrFail();
        }

        if ($lojaSlug !== null && trim($lojaSlug) !== '') {
            return $this->resolverVitrine($lojaSlug);
        }

        return ConfiguracaoLoja::principal();
    }
}

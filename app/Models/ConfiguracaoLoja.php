<?php

namespace App\Models;

use App\Services\LojaContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ConfiguracaoLoja extends Model
{
    protected $table = 'configuracoes_loja';

    protected $fillable = [
        'col_nome_loja',
        'col_slug',
        'col_logo',
        'col_subtitulo',
        'col_telefone_whatsapp',
        'col_endereco_loja',
        'col_horario_funcionamento',
        'col_aberta',
        'col_ativa',
        'col_padrao',
        'col_tempo_preparo_min',
        'col_tempo_preparo_max',
        'col_pedido_minimo',
        'col_exibir_pedido_minimo',
        'col_pix_chave',
        'col_pix_titular',
        'col_pix_cidade',
        'col_aceita_retirada',
        'col_exibir_upsell',
        'col_cor_primaria',
    ];

    protected $casts = [
        'col_aberta' => 'boolean',
        'col_ativa' => 'boolean',
        'col_padrao' => 'boolean',
        'col_aceita_retirada' => 'boolean',
        'col_exibir_upsell' => 'boolean',
        'col_exibir_pedido_minimo' => 'boolean',
        'col_pedido_minimo' => 'decimal:2',
        'col_tempo_preparo_min' => 'integer',
        'col_tempo_preparo_max' => 'integer',
    ];

    /**
     * @param  Builder<ConfiguracaoLoja>  $query
     * @return Builder<ConfiguracaoLoja>
     */
    public function scopeAtivas(Builder $query): Builder
    {
        return $query->where('col_ativa', true);
    }

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'cat_loja_id');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class, 'pro_loja_id');
    }

    public function bairros(): HasMany
    {
        return $this->hasMany(Bairro::class, 'bai_loja_id');
    }

    public function cupons(): HasMany
    {
        return $this->hasMany(Cupom::class, 'cup_loja_id');
    }

    public function motoboys(): HasMany
    {
        return $this->hasMany(Motoboy::class, 'mot_loja_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'ped_loja_id');
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'use_loja_id');
    }

    public function pedidoMinimoEfetivo(): float
    {
        if (! $this->col_exibir_pedido_minimo) {
            return 0.0;
        }

        return max(0.0, (float) $this->col_pedido_minimo);
    }

    public function getUrlVitrineAttribute(): string
    {
        if ($this->col_padrao || empty($this->col_slug)) {
            return route('loja.index');
        }

        return route('loja.slug', $this->col_slug);
    }

    public static function gerarSlugUnico(string $nome, ?int $ignorarId = null): string
    {
        $base = Str::slug($nome) ?: 'loja';
        $slug = $base;
        $contador = 2;

        while (
            static::where('col_slug', $slug)
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists()
        ) {
            $slug = "{$base}-{$contador}";
            $contador++;
        }

        return $slug;
    }

    public static function principal(): self
    {
        $loja = static::where('col_ativa', true)
            ->orderByDesc('col_padrao')
            ->orderBy('id')
            ->first()
            ?? static::orderByDesc('col_padrao')->orderBy('id')->first();

        if ($loja) {
            return $loja;
        }

        return static::create([
            'col_nome_loja' => 'Empório & Adega Express',
            'col_slug' => 'emporio-adega-express',
            'col_subtitulo' => 'Bebidas Geladas, Lanches Artesanais & Conveniência',
            'col_telefone_whatsapp' => '559281614980',
            'col_endereco_loja' => 'Av. Brasil, 1250 - Centro',
            'col_horario_funcionamento' => 'Todos os dias • 11:00 às 23:30',
            'col_aberta' => true,
            'col_ativa' => true,
            'col_padrao' => true,
            'col_tempo_preparo_min' => 25,
            'col_tempo_preparo_max' => 45,
            'col_pedido_minimo' => 20.00,
            'col_exibir_pedido_minimo' => true,
            'col_pix_chave' => 'pix@emporioexpress.com.br',
            'col_pix_titular' => 'EMPORIO EXPRESS LTDA',
            'col_pix_cidade' => 'SAO PAULO',
            'col_aceita_retirada' => true,
            'col_exibir_upsell' => true,
            'col_cor_primaria' => '#d9480f',
        ]);
    }

    /**
     * Compatibilidade retroativa: no painel administrativo retorna a loja ativa do contexto;
     * fora do painel retorna a loja principal.
     */
    public static function atual(): self
    {
        if (Auth::check()) {
            return app(LojaContext::class)->adminLoja(Auth::user());
        }

        return static::principal();
    }
}

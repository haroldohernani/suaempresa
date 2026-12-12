<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'pro_loja_id',
        'pro_categoria_id',
        'pro_nome',
        'pro_slug',
        'pro_descricao',
        'pro_preco',
        'pro_imagem_url',
        'pro_ativo',
        'pro_destaque_upsell',
        'pro_controlar_estoque',
        'pro_est_quantidade',
        'pro_exige_maioridade',
        'pro_permite_temperatura',
        'pro_permite_adicionais',
        'pro_ordem',
    ];

    protected $casts = [
        'pro_preco' => 'decimal:2',
        'pro_ativo' => 'boolean',
        'pro_destaque_upsell' => 'boolean',
        'pro_controlar_estoque' => 'boolean',
        'pro_est_quantidade' => 'integer',
        'pro_exige_maioridade' => 'boolean',
        'pro_permite_temperatura' => 'boolean',
        'pro_permite_adicionais' => 'boolean',
        'pro_ordem' => 'integer',
    ];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'pro_loja_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'pro_categoria_id');
    }

    public function variacoes(): HasMany
    {
        return $this->hasMany(ProdutoVariacao::class, 'prv_produto_id')
            ->orderBy('prv_ordem')
            ->orderBy('prv_preco');
    }

    public function adicionais(): HasMany
    {
        return $this->hasMany(ProdutoAdicional::class, 'pra_produto_id')
            ->orderBy('pra_nome');
    }

    public function upsells(): HasMany
    {
        return $this->hasMany(ProdutoUpsell::class, 'pru_produto_id')
            ->orderBy('pru_ordem')
            ->orderBy('id');
    }

    public function getDisponivelAttribute(): bool
    {
        if (! $this->pro_ativo) {
            return false;
        }

        if ($this->pro_controlar_estoque && $this->pro_est_quantidade <= 0) {
            return false;
        }

        return true;
    }

    public function getMenorPrecoAttribute(): float
    {
        if ($this->relationLoaded('variacoes') && $this->variacoes->where('prv_ativo', true)->isNotEmpty()) {
            return (float) $this->variacoes->where('prv_ativo', true)->min('prv_preco');
        }

        return (float) $this->pro_preco;
    }
}

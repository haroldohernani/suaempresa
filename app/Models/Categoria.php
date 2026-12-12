<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = [
        'cat_loja_id',
        'cat_nome',
        'cat_slug',
        'cat_icone',
        'cat_ordem',
        'cat_ativa',
    ];

    protected $casts = [
        'cat_ativa' => 'boolean',
        'cat_ordem' => 'integer',
    ];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'cat_loja_id');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class, 'pro_categoria_id')
            ->orderBy('pro_ordem')
            ->orderBy('pro_nome');
    }
}

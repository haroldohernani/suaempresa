<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdutoVariacao extends Model
{
    protected $table = 'produto_variacoes';

    protected $fillable = [
        'prv_produto_id',
        'prv_nome',
        'prv_preco',
        'prv_fator_estoque',
        'prv_ativo',
        'prv_ordem',
    ];

    protected $casts = [
        'prv_preco' => 'decimal:2',
        'prv_fator_estoque' => 'integer',
        'prv_ativo' => 'boolean',
        'prv_ordem' => 'integer',
    ];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'prv_produto_id');
    }
}

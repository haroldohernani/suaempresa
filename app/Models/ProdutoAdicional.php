<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdutoAdicional extends Model
{
    protected $table = 'produto_adicionais';

    protected $fillable = [
        'pra_produto_id',
        'pra_nome',
        'pra_preco',
        'pra_ativo',
    ];

    protected $casts = [
        'pra_preco' => 'decimal:2',
        'pra_ativo' => 'boolean',
    ];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'pra_produto_id');
    }
}

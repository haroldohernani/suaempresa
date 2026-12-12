<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdutoUpsell extends Model
{
    protected $table = 'produto_upsells';

    protected $fillable = [
        'pru_produto_id',
        'pru_sugestao_produto_id',
        'pru_ordem',
        'pru_ativo',
    ];

    protected $casts = [
        'pru_ordem' => 'integer',
        'pru_ativo' => 'boolean',
    ];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'pru_produto_id');
    }

    public function sugestao(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'pru_sugestao_produto_id');
    }
}

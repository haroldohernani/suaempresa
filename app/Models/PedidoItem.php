<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    protected $table = 'pedido_itens';

    protected $fillable = [
        'pei_pedido_id',
        'pei_produto_id',
        'pei_variacao_id',
        'pei_produto_nome',
        'pei_variacao_nome',
        'pei_temperatura',
        'pei_adicionais_json',
        'pei_fator_estoque',
        'pei_quantidade',
        'pei_preco_unitario',
        'pei_subtotal',
        'pei_observacao',
    ];

    protected $casts = [
        'pei_adicionais_json' => 'array',
        'pei_fator_estoque' => 'integer',
        'pei_quantidade' => 'integer',
        'pei_preco_unitario' => 'decimal:2',
        'pei_subtotal' => 'decimal:2',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pei_pedido_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'pei_produto_id');
    }

    public function variacao(): BelongsTo
    {
        return $this->belongsTo(ProdutoVariacao::class, 'pei_variacao_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bairro extends Model
{
    protected $table = 'bairros';

    protected $fillable = [
        'bai_loja_id',
        'bai_nome',
        'bai_taxa_entrega',
        'bai_tempo_estimado_min',
        'bai_ativo',
        'bai_zona',
        'bai_area',
        'bai_populacao',
        'bai_densidade',
        'bai_domicilios',
    ];

    protected $casts = [
        'bai_taxa_entrega' => 'decimal:2',
        'bai_tempo_estimado_min' => 'integer',
        'bai_ativo' => 'boolean',
        'bai_area' => 'decimal:2',
        'bai_populacao' => 'integer',
        'bai_densidade' => 'decimal:2',
        'bai_domicilios' => 'integer',
    ];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'bai_loja_id');
    }
}

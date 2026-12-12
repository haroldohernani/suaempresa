<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motoboy extends Model
{
    protected $table = 'motoboys';

    public const VEICULO_LABELS = [
        'moto' => 'Moto',
        'bicicleta' => 'Bicicleta',
        'carro' => 'Carro',
        'a_pe' => 'A pé',
    ];

    protected $fillable = [
        'mot_loja_id',
        'mot_nome',
        'mot_telefone',
        'mot_documento',
        'mot_veiculo_tipo',
        'mot_veiculo_modelo',
        'mot_veiculo_placa',
        'mot_foto',
        'mot_chave_pix',
        'mot_ativo',
    ];

    protected $casts = [
        'mot_ativo' => 'boolean',
    ];

    /**
     * @param  Builder<Motoboy>  $query
     * @return Builder<Motoboy>
     */
    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('mot_ativo', true);
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'mot_loja_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'ped_motoboy_id');
    }

    public function getVeiculoTipoLabelAttribute(): string
    {
        return self::VEICULO_LABELS[$this->mot_veiculo_tipo] ?? ucfirst((string) $this->mot_veiculo_tipo);
    }

    public function getVeiculoResumoAttribute(): string
    {
        $partes = array_filter([
            $this->mot_veiculo_modelo ?: $this->veiculo_tipo_label,
            $this->mot_veiculo_placa ? strtoupper($this->mot_veiculo_placa) : null,
        ]);

        return implode(' • ', $partes);
    }
}

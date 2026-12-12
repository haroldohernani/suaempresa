<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cupom extends Model
{
    protected $table = 'cupons';

    /**
     * Scope de cupons realmente utilizáveis: ativos, dentro da validade e com usos disponíveis.
     *
     * @param  Builder<Cupom>  $query
     * @return Builder<Cupom>
     */
    public function scopeDisponiveis(Builder $query): Builder
    {
        return $query
            ->where('cup_ativo', true)
            ->where(function (Builder $q) {
                $q->whereNull('cup_valido_ate')->orWhere('cup_valido_ate', '>', now());
            })
            ->where(function (Builder $q) {
                $q->whereNull('cup_uso_maximo')
                    ->orWhereColumn('cup_usos_atual', '<', 'cup_uso_maximo');
            });
    }

    protected $fillable = [
        'cup_loja_id',
        'cup_codigo',
        'cup_tipo',
        'cup_valor',
        'cup_pedido_minimo',
        'cup_uso_maximo',
        'cup_usos_atual',
        'cup_valido_ate',
        'cup_ativo',
    ];

    protected $casts = [
        'cup_valor' => 'decimal:2',
        'cup_pedido_minimo' => 'decimal:2',
        'cup_uso_maximo' => 'integer',
        'cup_usos_atual' => 'integer',
        'cup_valido_ate' => 'datetime',
        'cup_ativo' => 'boolean',
    ];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'cup_loja_id');
    }

    public function validarParaSubtotal(float $subtotal): ?string
    {
        if (! $this->cup_ativo) {
            return 'Este cupom está inativo.';
        }

        if ($this->cup_valido_ate && now()->greaterThan($this->cup_valido_ate)) {
            return 'Este cupom já expirou.';
        }

        if ($this->cup_uso_maximo !== null && $this->cup_usos_atual >= $this->cup_uso_maximo) {
            return 'Este cupom atingiu o limite de usos.';
        }

        if ($subtotal < (float) $this->cup_pedido_minimo) {
            $min = number_format((float) $this->cup_pedido_minimo, 2, ',', '.');
            return "Cupom válido apenas para pedidos a partir de R$ {$min}.";
        }

        return null;
    }

    public function calcularDesconto(float $subtotal): float
    {
        if ($this->cup_tipo === 'percentual') {
            $desconto = round($subtotal * ((float) $this->cup_valor / 100), 2);
        } else {
            $desconto = (float) $this->cup_valor;
        }

        return min($desconto, $subtotal);
    }
}

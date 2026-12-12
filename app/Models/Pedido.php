<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    public const STATUS_NOVO = 'novo';
    public const STATUS_PREPARO = 'preparo';
    public const STATUS_ENTREGA = 'entrega';
    public const STATUS_CONCLUIDO = 'concluido';
    public const STATUS_CANCELADO = 'cancelado';

    public const STATUS_LABELS = [
        self::STATUS_NOVO => 'Recebido',
        self::STATUS_PREPARO => 'Em Preparo',
        self::STATUS_ENTREGA => 'Saiu para Entrega',
        self::STATUS_CONCLUIDO => 'Concluído',
        self::STATUS_CANCELADO => 'Cancelado',
    ];

    public const PAGAMENTO_LABELS = [
        'pix' => 'Pix',
        'dinheiro' => 'Dinheiro na Entrega',
        'cartao_entrega' => 'Cartão na Entrega (Maquininha)',
    ];

    public const STATUS_PAGAMENTO_LABELS = [
        'pendente' => 'Aguardando Pix',
        'pago' => 'Pago',
        'na_entrega' => 'Pagar na Entrega',
        'estornado' => 'Estornado / Cancelado',
    ];

    protected $fillable = [
        'ped_loja_id',
        'ped_codigo',
        'ped_token_rastreio',
        'ped_cliente_nome',
        'ped_cliente_whatsapp',
        'ped_tipo_entrega',
        'ped_bairro_id',
        'ped_bairro_nome_snapshot',
        'ped_motoboy_id',
        'ped_motoboy_nome_snapshot',
        'ped_endereco_rua',
        'ped_endereco_numero',
        'ped_endereco_complemento',
        'ped_endereco_referencia',
        'ped_forma_pagamento',
        'ped_troco_para',
        'ped_status_pagamento',
        'ped_status',
        'ped_cupom_id',
        'ped_cupom_codigo',
        'ped_subtotal',
        'ped_desconto',
        'ped_taxa_entrega',
        'ped_total',
        'ped_pix_payload',
        'ped_pix_txid',
        'ped_pago_em',
        'ped_observacao',
        'ped_confirmou_maioridade',
        'ped_estoque_baixado',
        'ped_motivo_cancelamento',
    ];

    protected $casts = [
        'ped_troco_para' => 'decimal:2',
        'ped_subtotal' => 'decimal:2',
        'ped_desconto' => 'decimal:2',
        'ped_taxa_entrega' => 'decimal:2',
        'ped_total' => 'decimal:2',
        'ped_pago_em' => 'datetime',
        'ped_confirmou_maioridade' => 'boolean',
        'ped_estoque_baixado' => 'boolean',
    ];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoLoja::class, 'ped_loja_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'pei_pedido_id');
    }

    public function bairro(): BelongsTo
    {
        return $this->belongsTo(Bairro::class, 'ped_bairro_id');
    }

    public function motoboy(): BelongsTo
    {
        return $this->belongsTo(Motoboy::class, 'ped_motoboy_id');
    }

    public function cupom(): BelongsTo
    {
        return $this->belongsTo(Cupom::class, 'ped_cupom_id');
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->ped_status === self::STATUS_ENTREGA && $this->ped_tipo_entrega === 'retirada') {
            return 'Pronto para Retirada';
        }

        return self::STATUS_LABELS[$this->ped_status] ?? $this->ped_status;
    }

    public function getFormaPagamentoLabelAttribute(): string
    {
        return self::PAGAMENTO_LABELS[$this->ped_forma_pagamento] ?? $this->ped_forma_pagamento;
    }

    public function getStatusPagamentoLabelAttribute(): string
    {
        return self::STATUS_PAGAMENTO_LABELS[$this->ped_status_pagamento] ?? $this->ped_status_pagamento;
    }

    public function getEnderecoFormatadoAttribute(): string
    {
        if ($this->ped_tipo_entrega === 'retirada') {
            return 'Retirada no Balcão';
        }

        $partes = array_filter([
            trim(($this->ped_endereco_rua ?? '') . ', ' . ($this->ped_endereco_numero ?? ''), ', '),
            $this->ped_endereco_complemento,
            $this->ped_bairro_nome_snapshot,
        ]);

        return implode(' - ', $partes);
    }

    /**
     * Formata os itens do pedido em linhas padronizadas para mensagens WhatsApp
     * (compartilhado entre o botão manual e o disparo automático via Evolution API).
     *
     * @return array<int, string>
     */
    public function formatarLinhasItensWhatsApp(): array
    {
        $linhas = [];

        foreach ($this->itens as $item) {
            $desc = "{$item->pei_quantidade}x {$item->pei_produto_nome}";
            if ($item->pei_variacao_nome) {
                $desc .= " ({$item->pei_variacao_nome})";
            }
            if ($item->pei_temperatura) {
                $desc .= " [{$item->pei_temperatura}]";
            }
            $valor = number_format((float) $item->pei_subtotal, 2, ',', '.');
            $linhas[] = "• {$desc} — R$ {$valor}";

            if (! empty($item->pei_adicionais_json)) {
                $nomesAdicionais = collect($item->pei_adicionais_json)->pluck('nome')->implode(', ');
                $linhas[] = "   + Adicionais: {$nomesAdicionais}";
            }
            if ($item->pei_observacao) {
                $linhas[] = "   Obs: {$item->pei_observacao}";
            }
        }

        return $linhas;
    }

    public function gerarLinkWhatsApp(ConfiguracaoLoja $loja): string
    {
        $telefone = preg_replace('/\D+/', '', $loja->col_telefone_whatsapp) ?? '';
        if (strlen($telefone) === 10 || strlen($telefone) === 11) {
            $telefone = '55' . $telefone;
        }
        $linhas = array_merge(
            [
                "Olá, *{$loja->col_nome_loja}*! Acabei de fazer o pedido *#{$this->ped_codigo}*:",
                '',
            ],
            $this->formatarLinhasItensWhatsApp()
        );

        $linhas[] = '';
        $linhas[] = 'Subtotal: R$ ' . number_format((float) $this->ped_subtotal, 2, ',', '.');
        if ((float) $this->ped_desconto > 0) {
            $linhas[] = "Desconto ({$this->ped_cupom_codigo}): -R$ " . number_format((float) $this->ped_desconto, 2, ',', '.');
        }
        $linhas[] = $this->ped_tipo_entrega === 'retirada'
            ? 'Entrega: Retirada no Balcão (R$ 0,00)'
            : 'Entrega (' . $this->ped_bairro_nome_snapshot . '): R$ ' . number_format((float) $this->ped_taxa_entrega, 2, ',', '.');
        $linhas[] = '*Total: R$ ' . number_format((float) $this->ped_total, 2, ',', '.') . '*';
        $statusPagTexto = $this->ped_status_pagamento === 'pago' && $this->ped_pago_em
            ? 'Pago às ' . $this->ped_pago_em->format('H:i')
            : $this->status_pagamento_label;

        $linhas[] = '';
        $linhas[] = "Pagamento: {$this->forma_pagamento_label} ({$statusPagTexto})";

        if ($this->ped_forma_pagamento === 'dinheiro' && $this->ped_troco_para) {
            $troco = (float) $this->ped_troco_para - (float) $this->ped_total;
            $linhas[] = 'Troco para: R$ ' . number_format((float) $this->ped_troco_para, 2, ',', '.')
                . ' (levar R$ ' . number_format(max(0, $troco), 2, ',', '.') . ')';
        }

        $linhas[] = "Cliente: {$this->ped_cliente_nome}";
        $linhas[] = "Endereço: {$this->endereco_formatado}";

        if ($this->ped_endereco_referencia) {
            $linhas[] = "Referência: {$this->ped_endereco_referencia}";
        }
        if ($this->ped_observacao) {
            $linhas[] = "Observação: {$this->ped_observacao}";
        }

        $linhas[] = '';
        $linhas[] = 'Acompanhar pedido: ' . route('pedido.acompanhar', $this->ped_token_rastreio);

        return "https://wa.me/{$telefone}?text=" . rawurlencode(implode("\n", $linhas));
    }
}

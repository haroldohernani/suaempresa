<?php

namespace App\Observers;

use App\Jobs\NotificarStatusPedidoWhatsAppJob;
use App\Models\Pedido;

class PedidoObserver
{
    public function created(Pedido $pedido): void
    {
        if (! config('services.whatsapp.enabled', false)) {
            return;
        }

        NotificarStatusPedidoWhatsAppJob::dispatch(
            $pedido,
            NotificarStatusPedidoWhatsAppJob::EVENTO_NOVO
        )->afterCommit();
    }

    public function updated(Pedido $pedido): void
    {
        if (! config('services.whatsapp.enabled', false)) {
            return;
        }

        $mudouStatus = $pedido->wasChanged('ped_status');
        $mudouPagamentoParaPago = $pedido->wasChanged('ped_status_pagamento')
            && $pedido->ped_status_pagamento === 'pago';

        if ($mudouStatus && in_array($pedido->ped_status, [
            Pedido::STATUS_PREPARO,
            Pedido::STATUS_ENTREGA,
            Pedido::STATUS_CONCLUIDO,
            Pedido::STATUS_CANCELADO,
        ], true)) {
            NotificarStatusPedidoWhatsAppJob::dispatch(
                $pedido,
                $pedido->ped_status
            )->afterCommit();
        }

        // Evita disparo duplicado quando pedido "na_entrega" é concluído e marcado como pago no mesmo save
        $pagoSimultaneoComConclusao = $mudouStatus && $pedido->ped_status === Pedido::STATUS_CONCLUIDO;

        if ($mudouPagamentoParaPago && ! $pagoSimultaneoComConclusao) {
            NotificarStatusPedidoWhatsAppJob::dispatch(
                $pedido,
                NotificarStatusPedidoWhatsAppJob::EVENTO_PAGAMENTO_APROVADO
            )->afterCommit();
        }
    }
}

<?php

namespace App\Contracts;

use App\Models\ConfiguracaoLoja;
use App\Models\Pedido;

interface PaymentGatewayInterface
{
    /**
     * Gera a cobrança Pix (payload BR Code EMV + txid).
     *
     * @return array{payload: string, txid: string}
     */
    public function gerarCobrancaPix(Pedido $pedido, ConfiguracaoLoja $loja): array;

    /**
     * Valida a assinatura/segredo do webhook recebido.
     */
    public function validarWebhook(?string $secretHeader): bool;
}

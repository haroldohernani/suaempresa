<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\ConfiguracaoLoja;
use App\Models\Pedido;
use Illuminate\Support\Str;

/**
 * Gerador nativo de Pix BR Code (padrão EMV® QRCPS-MPM / BACEN) com CRC16-CCITT.
 * Pronto para substituição transparente por Mercado Pago ou Asaas via PaymentGatewayInterface.
 */
class PixBrCodeService implements PaymentGatewayInterface
{
    public function gerarCobrancaPix(Pedido $pedido, ConfiguracaoLoja $loja): array
    {
        $txid = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $pedido->ped_codigo) ?: Str::random(12));
        $txid = substr($txid, 0, 25);

        $chave = trim($loja->col_pix_chave);
        $titular = $this->sanitizarTexto($loja->col_pix_titular, 25, 'EMPORIO EXPRESS');
        $cidade = $this->sanitizarTexto($loja->col_pix_cidade, 15, 'SAO PAULO');
        $valor = number_format((float) $pedido->ped_total, 2, '.', '');

        $merchantAccount = $this->campo('00', 'br.gov.bcb.pix')
            . $this->campo('01', $chave)
            . $this->campo('02', $this->sanitizarTexto("Pedido {$pedido->ped_codigo}", 40, 'Pedido'));

        $additionalData = $this->campo('05', $txid);

        $payloadSemCrc = ''
            . $this->campo('00', '01')              // Payload Format Indicator
            . $this->campo('01', '12')              // Point of Initiation Method (12 = dinâmico/único)
            . $this->campo('26', $merchantAccount)  // Merchant Account Information (Pix)
            . $this->campo('52', '0000')            // Merchant Category Code
            . $this->campo('53', '986')             // Transaction Currency (BRL = 986)
            . $this->campo('54', $valor)            // Transaction Amount
            . $this->campo('58', 'BR')              // Country Code
            . $this->campo('59', $titular)          // Merchant Name
            . $this->campo('60', $cidade)           // Merchant City
            . $this->campo('62', $additionalData)   // Additional Data Field Template
            . '6304';                               // CRC16 ID + length

        $crc = $this->calcularCrc16($payloadSemCrc);

        return [
            'payload' => $payloadSemCrc . $crc,
            'txid' => $txid,
        ];
    }

    public function validarWebhook(?string $secretHeader): bool
    {
        $configured = config('services.pix_webhook.secret');

        if (empty($configured)) {
            return true;
        }

        return hash_equals((string) $configured, (string) $secretHeader);
    }

    private function campo(string $id, string $valor): string
    {
        $tamanho = str_pad((string) strlen($valor), 2, '0', STR_PAD_LEFT);

        return $id . $tamanho . $valor;
    }

    private function sanitizarTexto(string $texto, int $limite, string $fallback): string
    {
        $ascii = Str::ascii($texto);
        $limpo = strtoupper(trim(preg_replace('/[^A-Za-z0-9 ]+/', '', $ascii) ?? ''));
        $limpo = preg_replace('/\s+/', ' ', $limpo) ?? '';

        if ($limpo === '') {
            $limpo = $fallback;
        }

        return substr($limpo, 0, $limite);
    }

    private function calcularCrc16(string $payload): string
    {
        $polinomio = 0x1021;
        $resultado = 0xFFFF;

        $len = strlen($payload);
        for ($offset = 0; $offset < $len; $offset++) {
            $resultado ^= (ord($payload[$offset]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($resultado & 0x8000) !== 0) {
                    $resultado = (($resultado << 1) ^ $polinomio) & 0xFFFF;
                } else {
                    $resultado = ($resultado << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($resultado), 4, '0', STR_PAD_LEFT));
    }
}

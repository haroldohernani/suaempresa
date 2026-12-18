<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\ConfiguracaoLoja;
use App\Models\Pedido;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Integração oficial Pix via Asaas API v3 — Modo 1 (QR Code Pix Estático com valor fixo e uso único).
 * - Não exige CPF no checkout (mantém o Guest Checkout rápido de Delivery).
 * - Usa exclusivamente o cliente HTTP nativo do Laravel (sem pacotes Composer).
 * - Conciliação automática via Webhook oficial (/api/webhooks/asaas) com header `asaas-access-token`.
 */
class AsaasPixService implements PaymentGatewayInterface
{
    public function gerarCobrancaPix(Pedido $pedido, ConfiguracaoLoja $loja): array
    {
        $apiKey = trim((string) config('services.asaas.api_key', ''));
        $addressKey = trim((string) (config('services.asaas.pix_address_key') ?: $loja->col_pix_chave));

        if ($apiKey === '' || $addressKey === '') {
            Log::error('AsaasPixService: credenciais ausentes (ASAAS_API_KEY ou ASAAS_PIX_ADDRESS_KEY).');

            throw ValidationException::withMessages([
                'pagamento' => 'O pagamento via Pix está temporariamente indisponível. Verifique as credenciais do Asaas.',
            ]);
        }

        $descricao = Str::limit(
            trim(Str::ascii("Pedido {$pedido->ped_codigo} {$loja->col_nome_loja}")),
            37,
            ''
        );
        $expiracaoSegundos = max(300, (int) config('services.asaas.expiration_seconds', 1800));

        $body = [
            'addressKey' => $addressKey,
            'description' => $descricao,
            'value' => round((float) $pedido->ped_total, 2),
            'format' => 'ALL',
            'expirationSeconds' => $expiracaoSegundos,
            'allowsMultiplePayments' => false,
            'externalReference' => $pedido->ped_codigo,
        ];

        try {
            $response = $this->client($apiKey)->post('/pix/qrCodes/static', $body);
        } catch (Throwable $e) {
            Log::error('AsaasPixService: erro de rede ao gerar QR Code Pix.', [
                'pedido' => $pedido->ped_codigo,
                'erro' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'pagamento' => 'Não foi possível comunicar com o servidor Pix no momento. Tente novamente em instantes.',
            ]);
        }

        if (! $response->successful()) {
            Log::error('AsaasPixService: Asaas recusou a geração do QR Code Pix.', [
                'pedido' => $pedido->ped_codigo,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw ValidationException::withMessages([
                'pagamento' => 'Não foi possível gerar o QR Code Pix agora. Tente novamente ou escolha outra forma de pagamento.',
            ]);
        }

        $data = $response->json();
        $payload = trim((string) ($data['payload'] ?? ''));
        $txid = trim((string) ($data['id'] ?? ''));

        if ($payload === '' || $txid === '') {
            Log::error('AsaasPixService: resposta do Asaas sem payload ou id.', [
                'pedido' => $pedido->ped_codigo,
                'data' => $data,
            ]);

            throw ValidationException::withMessages([
                'pagamento' => 'Resposta inválida ao gerar o QR Code Pix. Tente novamente.',
            ]);
        }

        Log::info('AsaasPixService: QR Code Pix gerado com sucesso.', [
            'pedido' => $pedido->ped_codigo,
            'txid' => $txid,
            'env' => config('services.asaas.env', 'sandbox'),
        ]);

        return [
            'payload' => $payload,
            'txid' => substr($txid, 0, 60),
        ];
    }

    public function validarWebhook(?string $secretHeader): bool
    {
        $configured = trim((string) config('services.asaas.webhook_token', ''));

        if ($configured === '') {
            // Em produção exige token configurado; em local/testes só valida se preenchido
            return ! app()->isProduction();
        }

        return hash_equals($configured, (string) $secretHeader);
    }

    public function baseUrl(): string
    {
        $custom = trim((string) config('services.asaas.base_url', ''));
        if ($custom !== '') {
            return rtrim($custom, '/');
        }

        $env = strtolower((string) config('services.asaas.env', 'sandbox'));

        return $env === 'production'
            ? 'https://api.asaas.com/v3'
            : 'https://api-sandbox.asaas.com/v3';
    }

    private function client(string $apiKey): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->timeout((int) config('services.asaas.timeout', 15))
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'access_token' => $apiKey,
                'User-Agent' => (string) config('app.name', 'PedidosOnline'),
            ]);
    }
}

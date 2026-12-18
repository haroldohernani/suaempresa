<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Cliente HTTP nativo para Evolution API v2 (motor Baileys).
 * - Autenticação exclusivamente via header `apikey` (sem pacotes Composer adicionais).
 * - Suporte a múltiplas instâncias/lojas via `forInstance()`.
 * - Circuit Breaker (cache de 30s) para estado de conexão.
 * - Resolução e cache de 30 dias para número/JID brasileiro confirmado na Meta (problema do 9º dígito).
 */
class WhatsAppService
{
    private const CONNECTION_CACHE_TTL_SECONDS = 30;
    private const JID_CACHE_TTL_DAYS = 30;

    private string $baseUrl;
    private string $apiKey;
    private string $instance;
    private int $timeout;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $instance = null,
        ?int $timeout = null
    ) {
        $rawUrl = trim((string) ($baseUrl ?? config('services.whatsapp.url', 'http://127.0.0.1:8080')));
        $this->baseUrl = $this->higienizarBaseUrl($rawUrl);
        $this->apiKey = trim((string) ($apiKey ?? config('services.whatsapp.key', '')));
        $this->instance = trim((string) ($instance ?? config('services.whatsapp.instance', 'pedidos_dev')));
        $this->timeout = (int) ($timeout ?? config('services.whatsapp.timeout', 10));
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.whatsapp.enabled', false)
            && $this->urlValida($this->baseUrl)
            && $this->apiKey !== ''
            && $this->instance !== '';
    }

    public function getInstance(): string
    {
        return $this->instance;
    }

    /**
     * Retorna uma nova instância do serviço apontando para outra instância da Evolution API
     * (preparado para múltiplas lojas/números).
     */
    public function forInstance(string $instance): self
    {
        $clone = clone $this;
        $clone->instance = trim($instance) !== '' ? trim($instance) : $this->instance;

        return $clone;
    }

    /**
     * Verifica se a instância está conectada (`state === 'open'`) com Circuit Breaker de 30 segundos.
     */
    public function isConnected(bool $forceRefresh = false): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $cacheKey = $this->connectionCacheKey();

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return (bool) Cache::remember(
            $cacheKey,
            now()->addSeconds(self::CONNECTION_CACHE_TTL_SECONDS),
            function (): bool {
                try {
                    $response = $this->client()->get("/instance/connectionState/{$this->instance}");

                    if (! $response->successful()) {
                        Log::warning('WhatsAppService: falha ao consultar connectionState.', [
                            'instance' => $this->instance,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);

                        return false;
                    }

                    $data = $response->json();
                    $state = strtolower((string) ($data['instance']['state'] ?? $data['state'] ?? ''));

                    return $state === 'open';
                } catch (Throwable $e) {
                    Log::warning('WhatsAppService: erro de rede ao consultar connectionState.', [
                        'instance' => $this->instance,
                        'base_url' => $this->baseUrl,
                        'erro' => $e->getMessage(),
                    ]);

                    return false;
                }
            }
        );
    }

    public function invalidateConnectionCache(): void
    {
        Cache::forget($this->connectionCacheKey());
    }

    /**
     * Higieniza telefone brasileiro para formato numérico com DDI 55 (ex.: 5592981614980).
     */
    public function normalizeBrazilianPhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = ltrim($digits, '0');

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            $digits = '55' . $digits;
        }

        if (strlen($digits) < 12 || strlen($digits) > 13) {
            return null;
        }

        return $digits;
    }

    /**
     * Consulta a Evolution API (`POST /chat/whatsappNumbers/{instance}`) para resolver o número exato
     * registrado na Meta (lidando com o 9º dígito brasileiro) e armazena em cache por 30 dias
     * SOMENTE quando confirmado (`exists === true`). Retorna apenas dígitos limpos (ex.: `559281614980`).
     */
    public function resolveBrazilianJid(string $phone): ?string
    {
        $normalizado = $this->normalizeBrazilianPhone($phone);
        if (! $normalizado) {
            return null;
        }

        $cacheKey = "whatsapp:jid:{$this->instance}:{$normalizado}";
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $this->extrairNumeroLimpo($cached);
        }

        $candidatos = $this->gerarVariantesNonoDigito($normalizado);

        try {
            $response = $this->client()->post("/chat/whatsappNumbers/{$this->instance}", [
                'numbers' => $candidatos,
            ]);

            if (! $response->successful()) {
                if ($response->serverError()) {
                    $this->invalidateConnectionCache();
                }

                Log::warning('WhatsAppService: erro ao resolver número brasileiro.', [
                    'instance' => $this->instance,
                    'status' => $response->status(),
                    'phone' => $normalizado,
                ]);

                return null;
            }

            $registros = $response->json();
            if (is_array($registros)) {
                foreach ($registros as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $existe = (bool) ($item['exists'] ?? false);
                    $jid = (string) ($item['jid'] ?? '');
                    if ($existe && $jid !== '') {
                        $numeroConfirmado = $this->extrairNumeroLimpo($jid);
                        if ($numeroConfirmado !== '') {
                            Cache::put($cacheKey, $numeroConfirmado, now()->addDays(self::JID_CACHE_TTL_DAYS));

                            return $numeroConfirmado;
                        }
                    }
                }
            }

            return null;
        } catch (Throwable $e) {
            $this->invalidateConnectionCache();

            Log::warning('WhatsAppService: exceção ao resolver número brasileiro.', [
                'instance' => $this->instance,
                'phone' => $normalizado,
                'erro' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Envia mensagem de texto via `POST /message/sendText/{instance}` utilizando header `apikey`.
     * Em caso de falha de conexão, invalida imediatamente o cache de `isConnected()`.
     */
    public function sendText(string $phone, string $message): bool
    {
        if (! $this->isEnabled()) {
            Log::info('WhatsAppService: envio ignorado (WHATSAPP_ENABLED=false ou configuração incompleta).');

            return false;
        }

        $destino = $this->resolveBrazilianJid($phone) ?? $this->fallbackNumeroBrasileiro($phone);
        if (! $destino) {
            Log::warning('WhatsAppService: telefone inválido para envio.', [
                'instance' => $this->instance,
                'phone' => $phone,
            ]);

            return false;
        }

        try {
            $response = $this->client()->post("/message/sendText/{$this->instance}", [
                'number' => $destino,
                'text' => $message,
            ]);

            if ($response->successful()) {
                Log::info('WhatsAppService: mensagem enviada com sucesso.', [
                    'instance' => $this->instance,
                    'destino' => $destino,
                    'original' => $phone,
                ]);

                return true;
            }

            $this->invalidateConnectionCache();

            Log::error('WhatsAppService: falha ao enviar mensagem de texto.', [
                'instance' => $this->instance,
                'destino' => $destino,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Throwable $e) {
            $this->invalidateConnectionCache();

            Log::error('WhatsAppService: erro de conexão ao enviar mensagem de texto.', [
                'instance' => $this->instance,
                'destino' => $destino,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Dispara alerta administrativo (Webhook Discord/Telegram/n8n e/ou E-mail) em caso de queda ou reconexão.
     */
    public function notificarAlerta(string $titulo, string $mensagem, array $contexto = []): void
    {
        Log::warning("WhatsApp Alerta: {$titulo} — {$mensagem}", array_merge([
            'instance' => $this->instance,
        ], $contexto));

        $webhookUrl = (string) config('services.whatsapp.alert_webhook_url', '');
        if ($webhookUrl !== '') {
            try {
                Http::timeout(5)->post($webhookUrl, [
                    'content' => "**{$titulo}**\n{$mensagem}",
                    'text' => "{$titulo}\n{$mensagem}",
                    'instance' => $this->instance,
                    'context' => $contexto,
                ]);
            } catch (Throwable $e) {
                Log::error('WhatsAppService: falha ao enviar alerta para webhook.', [
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        $alertEmail = (string) config('services.whatsapp.alert_email', '');
        if ($alertEmail !== '') {
            try {
                Mail::raw("{$titulo}\n\n{$mensagem}\n\nInstância: {$this->instance}", function ($mail) use ($alertEmail, $titulo) {
                    $mail->to($alertEmail)->subject("[WhatsApp] {$titulo}");
                });
            } catch (Throwable $e) {
                Log::error('WhatsAppService: falha ao enviar alerta por e-mail.', [
                    'erro' => $e->getMessage(),
                ]);
            }
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'apikey' => $this->apiKey,
            ]);
    }

    private function connectionCacheKey(): string
    {
        return "whatsapp:conn:{$this->instance}";
    }

    private function higienizarBaseUrl(string $rawUrl): string
    {
        // Proteção defensiva caso uma URL seja colada em formato Markdown: [http://...](http://...)
        if (preg_match('/^\[[^\]]+\]\((https?:\/\/[^\s)]+)\)$/i', $rawUrl, $matches)) {
            $rawUrl = $matches[1];
        }

        return rtrim($rawUrl, '/');
    }

    /**
     * Valida URLs HTTP/HTTPS aceitando hostnames internos Docker com underscore (ex.: http://evolution_api:8080),
     * já que `FILTER_VALIDATE_URL` do PHP rejeita underscore no host.
     */
    private function urlValida(string $url): bool
    {
        return $url !== '' && preg_match('/^https?:\/\/[a-z0-9._-]+(:\d+)?(\/.*)?$/i', $url) === 1;
    }

    private function extrairNumeroLimpo(string $jidOuNumero): string
    {
        $semDominio = preg_replace('/@.*$/', '', $jidOuNumero) ?? $jidOuNumero;

        return preg_replace('/\D+/', '', $semDominio) ?? '';
    }

    private function fallbackNumeroBrasileiro(string $phone): ?string
    {
        $normalizado = $this->normalizeBrazilianPhone($phone);
        if (! $normalizado) {
            return null;
        }

        $variantes = $this->gerarVariantesNonoDigito($normalizado);

        return end($variantes) ?: $normalizado;
    }

    /**
     * Gera o número informado + variante com/sem 9º dígito para DDDs brasileiros (55 + DD + 8/9 dígitos).
     *
     * @return array<int, string>
     */
    private function gerarVariantesNonoDigito(string $normalizado): array
    {
        $variantes = [$normalizado];

        if (str_starts_with($normalizado, '55')) {
            $ddd = substr($normalizado, 2, 2);
            $local = substr($normalizado, 4);

            if (strlen($local) === 9 && str_starts_with($local, '9')) {
                $variantes[] = '55' . $ddd . substr($local, 1);
            } elseif (strlen($local) === 8) {
                $variantes[] = '55' . $ddd . '9' . $local;
            }
        }

        return array_values(array_unique($variantes));
    }
}

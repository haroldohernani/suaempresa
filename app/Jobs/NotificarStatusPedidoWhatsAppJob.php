<?php

namespace App\Jobs;

use App\Models\Pedido;
use App\Services\WhatsAppService;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NotificarStatusPedidoWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const EVENTO_NOVO = 'novo';
    public const EVENTO_PIX_COPIA_COLA = 'pix_copia_cola';
    public const EVENTO_PREPARO = 'preparo';
    public const EVENTO_ENTREGA = 'entrega';
    public const EVENTO_CONCLUIDO = 'concluido';
    public const EVENTO_CANCELADO = 'cancelado';
    public const EVENTO_PAGAMENTO_APROVADO = 'pagamento_aprovado';

    /**
     * Até 24 tentativas (~2 horas com release de 5 min em caso de desconexão da instância).
     */
    public int $tries = 24;

    public int $maxExceptions = 5;

    public int $timeout = 30;

    public function __construct(
        public Pedido $pedido,
        public string $evento,
        public ?string $instance = null
    ) {
        $this->onQueue('whatsapp');
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(2);
    }

    public function resolveInstance(): string
    {
        return $this->instance ?: (string) config('services.whatsapp.instance', 'pedidos_dev');
    }

    /**
     * Rate Limiting por instância (1 envio a cada 2 segundos) para evitar banimento em horários de pico.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            new RateLimited('whatsapp'),
        ];
    }

    public function handle(WhatsAppService $whatsapp): void
    {
        $client = $whatsapp->forInstance($this->resolveInstance());

        if (! $client->isEnabled()) {
            return;
        }

        $pedido = $this->pedido->fresh(['loja', 'motoboy', 'bairro', 'itens']) ?? $this->pedido;
        $telefone = trim((string) $pedido->ped_cliente_whatsapp);
        if ($telefone === '') {
            return;
        }

        // Não envia código Pix Copia e Cola se o pedido já foi pago, cancelado ou não tem payload
        if (
            $this->evento === self::EVENTO_PIX_COPIA_COLA
            && (
                $pedido->ped_forma_pagamento !== 'pix'
                || $pedido->ped_status_pagamento !== 'pendente'
                || $pedido->ped_status === Pedido::STATUS_CANCELADO
                || empty($pedido->ped_pix_payload)
            )
        ) {
            return;
        }

        // Contingência: se a instância WhatsApp estiver offline (ex.: queda de protocolo Meta)
        if (! $client->isConnected()) {
            if ($this->attempts() === 1) {
                $client->notificarAlerta(
                    'Instância WhatsApp desconectada durante envio de pedido',
                    "Pedido #{$pedido->ped_codigo} ({$this->evento}) retido na fila por 5 minutos aguardando reconexão.",
                    [
                        'pedido_id' => $pedido->id,
                        'pedido_codigo' => $pedido->ped_codigo,
                        'evento' => $this->evento,
                    ]
                );
            }

            $this->release(300);

            return;
        }

        // Proteção contra duplicidade acidental dentro de 45s para o mesmo pedido/evento
        $dedupKey = "whatsapp:sent:{$pedido->id}:{$this->evento}";
        if (! Cache::add($dedupKey, true, now()->addSeconds(45))) {
            Log::info('WhatsAppJob: notificação duplicada ignorada.', [
                'pedido_id' => $pedido->id,
                'evento' => $this->evento,
            ]);

            return;
        }

        $mensagem = $this->formatarMensagem($pedido);
        if ($mensagem === null || trim($mensagem) === '') {
            return;
        }

        $enviado = $client->sendText($telefone, $mensagem);

        if (! $enviado) {
            // Libera chave de deduplicação para permitir nova tentativa após 5 minutos
            Cache::forget($dedupKey);
            $this->release(300);

            return;
        }

        // Após enviar o resumo completo do novo pedido, dispara uma 2ª mensagem isolada
        // apenas com o código Pix Copia e Cola (facilitando copiar com 1 toque no celular).
        if (
            $this->evento === self::EVENTO_NOVO
            && $pedido->ped_forma_pagamento === 'pix'
            && $pedido->ped_status_pagamento === 'pendente'
            && ! empty($pedido->ped_pix_payload)
        ) {
            self::dispatch($pedido, self::EVENTO_PIX_COPIA_COLA, $this->instance)
                ->delay(now()->addSeconds(3));
        }
    }

    public function formatarMensagem(Pedido $pedido): ?string
    {
        $nomeLoja = $pedido->loja?->col_nome_loja ?? config('app.name', 'Pedidos Online');
        $nomeCliente = trim((string) $pedido->ped_cliente_nome) ?: 'Cliente';
        $codigo = $pedido->ped_codigo;
        $total = 'R$ ' . number_format((float) $pedido->ped_total, 2, ',', '.');
        $linkRastreio = route('pedido.acompanhar', $pedido->ped_token_rastreio);

        return match ($this->evento) {
            self::EVENTO_NOVO => $this->formatarMensagemNovoPedido($pedido, $nomeLoja, $nomeCliente, $codigo, $total, $linkRastreio),

            self::EVENTO_PIX_COPIA_COLA => ! empty($pedido->ped_pix_payload)
                ? trim((string) $pedido->ped_pix_payload)
                : null,

            self::EVENTO_PAGAMENTO_APROVADO => implode("\n", [
                "✅ *Pagamento confirmado!*",
                "Olá, *{$nomeCliente}*! O pagamento Pix do seu pedido *#{$codigo}* ({$total}) foi confirmado com sucesso.",
                '',
                "Acompanhe o andamento: {$linkRastreio}",
            ]),

            self::EVENTO_PREPARO => implode("\n", [
                "🔥 *Pedido em preparo!*",
                "Olá, *{$nomeCliente}*! Seu pedido *#{$codigo}* já está sendo preparado pela equipe da *{$nomeLoja}*.",
                '',
                "Acompanhe ao vivo: {$linkRastreio}",
            ]),

            self::EVENTO_ENTREGA => $pedido->ped_tipo_entrega === 'retirada'
                ? implode("\n", [
                    "🏪 *Seu pedido está pronto para retirada!*",
                    "Olá, *{$nomeCliente}*! O pedido *#{$codigo}* já pode ser retirado no balcão da *{$nomeLoja}*.",
                    '',
                    "Detalhes do pedido: {$linkRastreio}",
                ])
                : implode("\n", array_filter([
                    "🛵 *Seu pedido saiu para entrega!*",
                    "Olá, *{$nomeCliente}*! O pedido *#{$codigo}* está a caminho do seu endereço.",
                    ($motoboyNome = $pedido->motoboy?->mot_nome ?? $pedido->ped_motoboy_nome_snapshot)
                        ? "Entregador: *{$motoboyNome}*" . ($pedido->motoboy?->mot_veiculo_placa ? ' (' . strtoupper($pedido->motoboy->mot_veiculo_placa) . ')' : '')
                        : null,
                    '',
                    "Acompanhe aqui: {$linkRastreio}",
                ])),

            self::EVENTO_CONCLUIDO => implode("\n", [
                "🎉 *Pedido concluído!*",
                "Obrigado pela preferência, *{$nomeCliente}*! Esperamos que aproveite seu pedido *#{$codigo}* da *{$nomeLoja}*.",
                '',
                "Resumo: {$linkRastreio}",
            ]),

            self::EVENTO_CANCELADO => implode("\n", array_filter([
                "❌ *Pedido cancelado*",
                "Olá, *{$nomeCliente}*. Infelizmente o pedido *#{$codigo}* foi cancelado pela *{$nomeLoja}*.",
                $pedido->ped_motivo_cancelamento
                    ? "Motivo: {$pedido->ped_motivo_cancelamento}"
                    : null,
                '',
                "Mais informações: {$linkRastreio}",
            ])),

            default => null,
        };
    }

    private function formatarMensagemNovoPedido(
        Pedido $pedido,
        string $nomeLoja,
        string $nomeCliente,
        string $codigo,
        string $total,
        string $linkRastreio
    ): string {
        $linhas = [
            "Olá, *{$nomeCliente}*! 👋",
            "Recebemos seu pedido *#{$codigo}* na *{$nomeLoja}*.",
        ];

        $linhasItens = $pedido->formatarLinhasItensWhatsApp();
        if (! empty($linhasItens)) {
            $linhas[] = '';
            $linhas[] = '🧾 *Itens do pedido:*';
            foreach ($linhasItens as $linhaItem) {
                $linhas[] = $linhaItem;
            }
        }

        $linhas[] = '';
        $linhas[] = 'Subtotal: R$ ' . number_format((float) $pedido->ped_subtotal, 2, ',', '.');

        if ((float) $pedido->ped_desconto > 0) {
            $labelCupom = $pedido->ped_cupom_codigo ? " ({$pedido->ped_cupom_codigo})" : '';
            $linhas[] = "Desconto{$labelCupom}: -R$ " . number_format((float) $pedido->ped_desconto, 2, ',', '.');
        }

        if ($pedido->ped_tipo_entrega === 'retirada') {
            $linhas[] = 'Entrega: Retirada no Balcão (Grátis)';
        } else {
            $bairroLabel = $pedido->ped_bairro_nome_snapshot ? " ({$pedido->ped_bairro_nome_snapshot})" : '';
            $linhas[] = "Entrega{$bairroLabel}: R$ " . number_format((float) $pedido->ped_taxa_entrega, 2, ',', '.');
        }

        $linhas[] = "*Total: {$total}*";
        $linhas[] = '';

        $linhas[] = "💳 Pagamento: {$pedido->forma_pagamento_label} ({$pedido->status_pagamento_label})";

        if ($pedido->ped_forma_pagamento === 'dinheiro' && $pedido->ped_troco_para) {
            $troco = max(0, (float) $pedido->ped_troco_para - (float) $pedido->ped_total);
            $linhas[] = '💵 Troco para: R$ ' . number_format((float) $pedido->ped_troco_para, 2, ',', '.')
                . ' (levar R$ ' . number_format($troco, 2, ',', '.') . ')';
        }

        $linhas[] = "📍 Entrega: {$pedido->endereco_formatado}";

        if ($pedido->ped_endereco_referencia) {
            $linhas[] = "📌 Referência: {$pedido->ped_endereco_referencia}";
        }

        if ($pedido->ped_observacao) {
            $linhas[] = "📝 Observação: {$pedido->ped_observacao}";
        }

        $previsao = $this->formatarPrevisaoTempo($pedido);
        if ($previsao !== null) {
            $linhas[] = "⏱️ Previsão: {$previsao}";
        }

        if (
            $pedido->ped_forma_pagamento === 'pix'
            && $pedido->ped_status_pagamento === 'pendente'
            && ! empty($pedido->ped_pix_payload)
        ) {
            $linhas[] = '';
            $linhas[] = '👇 *Na próxima mensagem enviamos o código Pix Copia e Cola* (basta copiar e colar no app do seu banco).';
        }

        $linhas[] = '';
        $linhas[] = "Acompanhe em tempo real: {$linkRastreio}";

        return implode("\n", $linhas);
    }

    private function formatarPrevisaoTempo(Pedido $pedido): ?string
    {
        if ($pedido->ped_tipo_entrega === 'delivery' && $pedido->bairro?->bai_tempo_estimado_min) {
            return "aprox. {$pedido->bairro->bai_tempo_estimado_min} min";
        }

        $min = $pedido->loja?->col_tempo_preparo_min;
        $max = $pedido->loja?->col_tempo_preparo_max;

        if ($min && $max) {
            return $min === $max ? "{$min} min" : "{$min} a {$max} min";
        }

        return null;
    }
}

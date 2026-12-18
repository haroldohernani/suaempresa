<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Bairro;
use App\Models\ConfiguracaoLoja;
use App\Models\Cupom;
use App\Models\Motoboy;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Produto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly PaymentGatewayInterface $paymentGateway
    ) {}

    /**
     * Cria um novo pedido com recálculo 100% no servidor, trava de estoque (lockForUpdate),
     * isolamento rigoroso por loja e geração nativa do Pix BR Code quando selecionado.
     *
     * @param  array<string, mixed>  $dados
     */
    public function criarPedido(array $dados, ?ConfiguracaoLoja $loja = null): Pedido
    {
        return DB::transaction(function () use ($dados, $loja): Pedido {
            $loja = $loja ?? app(LojaContext::class)->resolverParaApi(
                ! empty($dados['loja_id']) ? (int) $dados['loja_id'] : null,
                isset($dados['loja_slug']) ? (string) $dados['loja_slug'] : null
            );

            if (! $loja->col_ativa || ! $loja->col_aberta) {
                throw ValidationException::withMessages([
                    'loja' => 'A loja está fechada no momento e não está aceitando novos pedidos.',
                ]);
            }

            $itensInput = $dados['itens'] ?? [];
            if (empty($itensInput)) {
                throw ValidationException::withMessages([
                    'itens' => 'Seu carrinho está vazio.',
                ]);
            }

            // Carrega e bloqueia os produtos envolvidos (somente da loja selecionada)
            $produtoIds = collect($itensInput)->pluck('produto_id')->unique()->sort()->values()->all();
            $produtos = Produto::with(['variacoes', 'adicionais'])
                ->where('pro_loja_id', $loja->id)
                ->whereIn('id', $produtoIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $itensResolvidos = [];
            $consumoEstoquePorProduto = [];
            $subtotal = 0.0;
            $possuiItemMaioridade = false;

            foreach ($itensInput as $idx => $itemIn) {
                $produto = $produtos->get($itemIn['produto_id']);
                $quantidade = (int) ($itemIn['quantidade'] ?? 0);

                if (! $produto || ! $produto->pro_ativo) {
                    throw ValidationException::withMessages([
                        "itens.{$idx}" => 'Um dos produtos do carrinho não está mais disponível.',
                    ]);
                }

                if ($quantidade < 1 || $quantidade > 99) {
                    throw ValidationException::withMessages([
                        "itens.{$idx}" => "Quantidade inválida para {$produto->pro_nome}.",
                    ]);
                }

                if ($produto->pro_exige_maioridade) {
                    $possuiItemMaioridade = true;
                }

                // Resolve variação/pack (se houver)
                $variacao = null;
                $precoBase = (float) $produto->pro_preco;
                $fatorEstoque = 1;
                $variacoesAtivas = $produto->variacoes->where('prv_ativo', true);

                if (! empty($itemIn['variacao_id'])) {
                    $variacao = $variacoesAtivas->firstWhere('id', (int) $itemIn['variacao_id']);
                    if (! $variacao) {
                        throw ValidationException::withMessages([
                            "itens.{$idx}" => "A opção selecionada para {$produto->pro_nome} não está disponível.",
                        ]);
                    }
                    $precoBase = (float) $variacao->prv_preco;
                    $fatorEstoque = max(1, (int) $variacao->prv_fator_estoque);
                } elseif ($variacoesAtivas->isNotEmpty()) {
                    $variacao = $variacoesAtivas->first();
                    $precoBase = (float) $variacao->prv_preco;
                    $fatorEstoque = max(1, (int) $variacao->prv_fator_estoque);
                }

                // Resolve temperatura (bebidas)
                $temperatura = null;
                if ($produto->pro_permite_temperatura) {
                    $tempInformada = $itemIn['temperatura'] ?? 'Gelada';
                    $temperatura = in_array($tempInformada, ['Gelada', 'Temperatura Ambiente'], true)
                        ? $tempInformada
                        : 'Gelada';
                }

                // Resolve adicionais pagos (lanches/porções)
                $adicionaisSnapshot = [];
                $somaAdicionais = 0.0;
                $adicionaisIds = collect($itemIn['adicionais_ids'] ?? [])->map(fn ($id) => (int) $id)->unique();
                if ($produto->pro_permite_adicionais && $adicionaisIds->isNotEmpty()) {
                    $adicionaisAtivos = $produto->adicionais->where('pra_ativo', true)->keyBy('id');
                    foreach ($adicionaisIds as $addId) {
                        if ($adicionaisAtivos->has($addId)) {
                            $add = $adicionaisAtivos->get($addId);
                            $adicionaisSnapshot[] = [
                                'id' => $add->id,
                                'nome' => $add->pra_nome,
                                'preco' => (float) $add->pra_preco,
                            ];
                            $somaAdicionais += (float) $add->pra_preco;
                        }
                    }
                }

                // Acumula demanda de estoque em unidades base
                if ($produto->pro_controlar_estoque) {
                    $unidadesNecessarias = $quantidade * $fatorEstoque;
                    $consumoEstoquePorProduto[$produto->id] = ($consumoEstoquePorProduto[$produto->id] ?? 0) + $unidadesNecessarias;
                }

                $precoUnitario = round($precoBase + $somaAdicionais, 2);
                $subtotalItem = round($precoUnitario * $quantidade, 2);
                $subtotal = round($subtotal + $subtotalItem, 2);

                $itensResolvidos[] = [
                    'pei_produto_id' => $produto->id,
                    'pei_variacao_id' => $variacao?->id,
                    'pei_produto_nome' => $produto->pro_nome,
                    'pei_variacao_nome' => $variacao?->prv_nome,
                    'pei_temperatura' => $temperatura,
                    'pei_adicionais_json' => ! empty($adicionaisSnapshot) ? $adicionaisSnapshot : null,
                    'pei_fator_estoque' => $fatorEstoque,
                    'pei_quantidade' => $quantidade,
                    'pei_preco_unitario' => $precoUnitario,
                    'pei_subtotal' => $subtotalItem,
                    'pei_observacao' => ! empty($itemIn['observacao']) ? Str::limit(trim((string) $itemIn['observacao']), 255, '') : null,
                ];
            }

            // Valida trava de maioridade (+18)
            if ($possuiItemMaioridade && empty($dados['confirmou_maioridade'])) {
                throw ValidationException::withMessages([
                    'confirmou_maioridade' => 'Seu pedido contém bebidas alcoólicas. É obrigatório confirmar que você possui 18 anos ou mais.',
                ]);
            }

            // Valida disponibilidade rígida de estoque (somando unidades avulsas + fardos do mesmo produto)
            foreach ($consumoEstoquePorProduto as $prodId => $qtdNecessaria) {
                $produto = $produtos->get($prodId);
                if ($produto->pro_est_quantidade < $qtdNecessaria) {
                    $disp = max(0, $produto->pro_est_quantidade);
                    throw ValidationException::withMessages([
                        'estoque' => "Estoque insuficiente para {$produto->pro_nome}. Disponível: {$disp} unidade(s).",
                    ]);
                }
            }

            // Valida pedido mínimo (somente quando habilitado e > 0)
            $pedidoMinimoEfetivo = $loja->pedidoMinimoEfetivo();
            if ($pedidoMinimoEfetivo > 0 && $subtotal < $pedidoMinimoEfetivo) {
                $min = number_format($pedidoMinimoEfetivo, 2, ',', '.');
                throw ValidationException::withMessages([
                    'subtotal' => "O pedido mínimo é de R$ {$min}.",
                ]);
            }

            // Entrega vs. Retirada no balcão
            $tipoEntrega = $dados['tipo_entrega'] ?? 'delivery';
            $bairro = null;
            $taxaEntrega = 0.0;

            if ($tipoEntrega === 'retirada') {
                if (! $loja->col_aceita_retirada) {
                    throw ValidationException::withMessages([
                        'tipo_entrega' => 'Retirada no balcão não está habilitada no momento.',
                    ]);
                }
            } else {
                $bairro = Bairro::where('id', $dados['bairro_id'] ?? null)
                    ->where('bai_loja_id', $loja->id)
                    ->where('bai_ativo', true)
                    ->first();
                if (! $bairro) {
                    throw ValidationException::withMessages([
                        'bairro_id' => 'Selecione um bairro atendido válido para entrega.',
                    ]);
                }
                $taxaEntrega = (float) $bairro->bai_taxa_entrega;
            }

            // Valida e aplica cupom (somente da loja selecionada)
            $cupom = null;
            $desconto = 0.0;
            if (! empty($dados['cupom_codigo'])) {
                $codigoCupom = strtoupper(trim((string) $dados['cupom_codigo']));
                $cupom = Cupom::where('cup_loja_id', $loja->id)
                    ->where('cup_codigo', $codigoCupom)
                    ->lockForUpdate()
                    ->first();
                if (! $cupom) {
                    throw ValidationException::withMessages([
                        'cupom_codigo' => 'Cupom não encontrado.',
                    ]);
                }
                if ($erroCupom = $cupom->validarParaSubtotal($subtotal)) {
                    throw ValidationException::withMessages([
                        'cupom_codigo' => $erroCupom,
                    ]);
                }
                $desconto = $cupom->calcularDesconto($subtotal);
            }

            $total = round(max(0, $subtotal - $desconto) + $taxaEntrega, 2);

            // Valida troco para pagamento em dinheiro
            $formaPagamento = $dados['forma_pagamento'];
            $trocoPara = null;
            if ($formaPagamento === 'dinheiro') {
                if (! isset($dados['troco_para']) || $dados['troco_para'] === '' || $dados['troco_para'] === null) {
                    throw ValidationException::withMessages([
                        'troco_para' => 'Informe o valor para troco (ou o valor exato do pedido).',
                    ]);
                }
                $trocoPara = round((float) $dados['troco_para'], 2);
                if ($trocoPara < $total) {
                    $totalFmt = number_format($total, 2, ',', '.');
                    throw ValidationException::withMessages([
                        'troco_para' => "O valor para troco deve ser maior ou igual ao total do pedido (R$ {$totalFmt}).",
                    ]);
                }
            }

            // Efetua baixa automática de estoque
            foreach ($consumoEstoquePorProduto as $prodId => $qtdNecessaria) {
                $produto = $produtos->get($prodId);
                $produto->pro_est_quantidade -= $qtdNecessaria;
                $produto->save();
            }

            if ($cupom) {
                $cupom->increment('cup_usos_atual');
            }

            $codigoPedido = $this->gerarCodigoPedido();

            $pedido = Pedido::create([
                'ped_loja_id' => $loja->id,
                'ped_codigo' => $codigoPedido,
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => trim((string) $dados['cliente_nome']),
                'ped_cliente_whatsapp' => trim((string) $dados['cliente_whatsapp']),
                'ped_tipo_entrega' => $tipoEntrega,
                'ped_bairro_id' => $bairro?->id,
                'ped_bairro_nome_snapshot' => $bairro?->bai_nome,
                'ped_endereco_rua' => $tipoEntrega === 'delivery' ? trim((string) ($dados['endereco_rua'] ?? '')) : null,
                'ped_endereco_numero' => $tipoEntrega === 'delivery' ? trim((string) ($dados['endereco_numero'] ?? '')) : null,
                'ped_endereco_complemento' => $tipoEntrega === 'delivery' ? ($dados['endereco_complemento'] ?? null) : null,
                'ped_endereco_referencia' => $tipoEntrega === 'delivery' ? ($dados['endereco_referencia'] ?? null) : null,
                'ped_forma_pagamento' => $formaPagamento,
                'ped_troco_para' => $trocoPara,
                'ped_status_pagamento' => $formaPagamento === 'pix' ? 'pendente' : 'na_entrega',
                'ped_status' => Pedido::STATUS_NOVO,
                'ped_cupom_id' => $cupom?->id,
                'ped_cupom_codigo' => $cupom?->cup_codigo,
                'ped_subtotal' => $subtotal,
                'ped_desconto' => $desconto,
                'ped_taxa_entrega' => $taxaEntrega,
                'ped_total' => $total,
                'ped_observacao' => ! empty($dados['observacao']) ? trim((string) $dados['observacao']) : null,
                'ped_confirmou_maioridade' => $possuiItemMaioridade || ! empty($dados['confirmou_maioridade']),
                'ped_estoque_baixado' => ! empty($consumoEstoquePorProduto),
            ]);

            foreach ($itensResolvidos as $itemData) {
                PedidoItem::create(array_merge($itemData, ['pei_pedido_id' => $pedido->id]));
            }

            if ($formaPagamento === 'pix') {
                $cobranca = $this->paymentGateway->gerarCobrancaPix($pedido, $loja);
                $pedido->update([
                    'ped_pix_payload' => $cobranca['payload'],
                    'ped_pix_txid' => $cobranca['txid'],
                ]);
            }

            return $pedido->load('itens', 'bairro');
        });
    }

    /**
     * Atualiza o status do pedido no KDS, vinculando motoboy (quando informado em Delivery)
     * e estornando estoque automaticamente em caso de cancelamento.
     */
    public function atualizarStatus(
        Pedido $pedido,
        string $novoStatus,
        ?string $motivoCancelamento = null,
        ?int $motoboyId = null
    ): Pedido {
        return DB::transaction(function () use ($pedido, $novoStatus, $motivoCancelamento, $motoboyId): Pedido {
            $pedido = Pedido::with('itens')->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($motoboyId !== null) {
                $this->aplicarMotoboyInterno($pedido, $motoboyId);
            }

            if ($novoStatus === Pedido::STATUS_CANCELADO && $pedido->ped_status !== Pedido::STATUS_CANCELADO) {
                $this->estornarEstoqueInterno($pedido);
                $pedido->ped_motivo_cancelamento = $motivoCancelamento ?: 'Cancelado pelo estabelecimento';
                if ($pedido->ped_status_pagamento === 'pago' || $pedido->ped_status_pagamento === 'pendente') {
                    $pedido->ped_status_pagamento = 'estornado';
                }
            }

            if ($novoStatus === Pedido::STATUS_CONCLUIDO && $pedido->ped_status_pagamento === 'na_entrega') {
                $pedido->ped_status_pagamento = 'pago';
                $pedido->ped_pago_em = $pedido->ped_pago_em ?? now();
            }

            $pedido->ped_status = $novoStatus;
            $pedido->save();

            return $pedido->fresh(['itens', 'bairro', 'motoboy']);
        });
    }

    /**
     * Vincula ou desvincula um motoboy em um pedido do tipo Delivery.
     */
    public function atribuirMotoboy(Pedido $pedido, ?int $motoboyId): Pedido
    {
        return DB::transaction(function () use ($pedido, $motoboyId): Pedido {
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            $this->aplicarMotoboyInterno($pedido, $motoboyId);
            $pedido->save();

            return $pedido->fresh(['itens', 'bairro', 'motoboy']);
        });
    }

    private function aplicarMotoboyInterno(Pedido $pedido, ?int $motoboyId): void
    {
        if ($pedido->ped_tipo_entrega !== 'delivery') {
            throw ValidationException::withMessages([
                'motoboy_id' => 'Só é possível vincular um motoboy a pedidos do tipo Delivery.',
            ]);
        }

        if ($motoboyId === null) {
            $pedido->ped_motoboy_id = null;
            $pedido->ped_motoboy_nome_snapshot = null;
            return;
        }

        $motoboy = Motoboy::whereKey($motoboyId)
            ->where('mot_loja_id', $pedido->ped_loja_id)
            ->where('mot_ativo', true)
            ->first();
        if (! $motoboy) {
            throw ValidationException::withMessages([
                'motoboy_id' => 'O motoboy selecionado não está ativo ou não foi encontrado.',
            ]);
        }

        $pedido->ped_motoboy_id = $motoboy->id;
        $pedido->ped_motoboy_nome_snapshot = $motoboy->mot_nome;
    }

    /**
     * Processa confirmação de pagamento Pix via Webhook (real ou simulador da apresentação).
     */
    public function confirmarPagamentoPixPorTxid(string $txid): Pedido
    {
        return DB::transaction(function () use ($txid): Pedido {
            $pedido = Pedido::where('ped_pix_txid', $txid)->lockForUpdate()->firstOrFail();

            if ($pedido->ped_status === Pedido::STATUS_CANCELADO) {
                throw ValidationException::withMessages([
                    'txid' => 'Este pedido está cancelado e não pode receber confirmação Pix.',
                ]);
            }

            if ($pedido->ped_status_pagamento !== 'pago') {
                $pedido->ped_status_pagamento = 'pago';
                $pedido->ped_pago_em = now();
                $pedido->save();
            }

            return $pedido->fresh(['itens', 'bairro']);
        });
    }

    /**
     * Concilia pagamento Pix recebido de gateway externo (ex.: Asaas Webhook) por `ped_pix_txid` ou `ped_codigo`.
     * Retorna `null` de forma segura caso o pagamento não pertença a nenhum pedido ativo.
     */
    public function confirmarPagamentoPixPorReferencia(?string $txid, ?string $codigoPedido): ?Pedido
    {
        $txid = $txid !== null ? trim($txid) : '';
        $codigoPedido = $codigoPedido !== null ? trim($codigoPedido) : '';

        if ($txid === '' && $codigoPedido === '') {
            return null;
        }

        return DB::transaction(function () use ($txid, $codigoPedido): ?Pedido {
            $pedido = null;

            if ($txid !== '') {
                $pedido = Pedido::where('ped_pix_txid', $txid)->lockForUpdate()->first();
            }

            if (! $pedido && $codigoPedido !== '') {
                $pedido = Pedido::where('ped_codigo', $codigoPedido)->lockForUpdate()->first();
            }

            if (! $pedido || $pedido->ped_status === Pedido::STATUS_CANCELADO) {
                return null;
            }

            if ($pedido->ped_status_pagamento !== 'pago') {
                $pedido->ped_status_pagamento = 'pago';
                $pedido->ped_pago_em = now();
                $pedido->save();
            }

            return $pedido->fresh(['itens', 'bairro']);
        });
    }

    private function estornarEstoqueInterno(Pedido $pedido): void
    {
        if (! $pedido->ped_estoque_baixado) {
            return;
        }

        $produtoIds = $pedido->itens->pluck('pei_produto_id')->filter()->unique()->sort()->values()->all();
        if (empty($produtoIds)) {
            $pedido->ped_estoque_baixado = false;
            return;
        }

        $produtos = Produto::whereIn('id', $produtoIds)->lockForUpdate()->get()->keyBy('id');

        foreach ($pedido->itens as $item) {
            if (! $item->pei_produto_id || ! $produtos->has($item->pei_produto_id)) {
                continue;
            }
            $produto = $produtos->get($item->pei_produto_id);
            if ($produto->pro_controlar_estoque) {
                $unidadesEstorno = $item->pei_quantidade * max(1, (int) $item->pei_fator_estoque);
                $produto->pro_est_quantidade += $unidadesEstorno;
                $produto->save();
            }
        }

        $pedido->ped_estoque_baixado = false;
    }

    private function gerarCodigoPedido(): string
    {
        do {
            $codigo = 'PED-' . strtoupper(Str::random(5));
        } while (Pedido::where('ped_codigo', $codigo)->exists());

        return $codigo;
    }
}

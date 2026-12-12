<?php

namespace App\Http\Controllers;

use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\ConfiguracaoLoja;
use App\Models\Cupom;
use App\Models\Pedido;
use App\Models\Produto;
use App\Services\LojaContext;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LojaController extends Controller
{
    public function __construct(
        private readonly LojaContext $lojaContext
    ) {}

    public function index(): View
    {
        $loja = $this->lojaContext->resolverVitrine();

        return $this->renderizarVitrine($loja);
    }

    public function exibirPorSlug(string $slug): View
    {
        $loja = $this->lojaContext->resolverVitrine($slug);

        return $this->renderizarVitrine($loja);
    }

    private function renderizarVitrine(ConfiguracaoLoja $loja): View
    {
        $categorias = Categoria::where('cat_loja_id', $loja->id)
            ->where('cat_ativa', true)
            ->orderBy('cat_ordem')
            ->orderBy('cat_nome')
            ->with([
                'produtos' => function ($query) use ($loja) {
                    $query->where('pro_loja_id', $loja->id)
                        ->where('pro_ativo', true)
                        ->orderBy('pro_ordem')
                        ->orderBy('pro_nome')
                        ->with([
                            'variacoes' => fn ($q) => $q->where('prv_ativo', true)->orderBy('prv_ordem')->orderBy('prv_preco'),
                            'adicionais' => fn ($q) => $q->where('pra_ativo', true)->orderBy('pra_nome'),
                            'upsells' => fn ($q) => $q->where('pru_ativo', true)->orderBy('pru_ordem'),
                        ]);
                },
            ])
            ->get();

        $produtosUpsell = Produto::where('pro_loja_id', $loja->id)
            ->where('pro_ativo', true)
            ->where('pro_destaque_upsell', true)
            ->where(function ($q) {
                $q->where('pro_controlar_estoque', false)
                    ->orWhere('pro_est_quantidade', '>', 0);
            })
            ->with([
                'variacoes' => fn ($q) => $q->where('prv_ativo', true)->orderBy('prv_ordem')->orderBy('prv_preco'),
                'adicionais' => fn ($q) => $q->where('pra_ativo', true)->orderBy('pra_nome'),
            ])
            ->orderBy('pro_ordem')
            ->limit(6)
            ->get();

        $bairros = Bairro::where('bai_loja_id', $loja->id)
            ->where('bai_ativo', true)
            ->orderBy('bai_nome')
            ->get();

        $catalogoJson = $categorias->flatMap->produtos->map(function (Produto $p) {
            return [
                'id' => $p->id,
                'categoria_id' => $p->pro_categoria_id,
                'nome' => $p->pro_nome,
                'descricao' => $p->pro_descricao,
                'preco' => (float) $p->pro_preco,
                'imagem_url' => $p->pro_imagem_url,
                'controlar_estoque' => $p->pro_controlar_estoque,
                'est_quantidade' => $p->pro_est_quantidade,
                'disponivel' => $p->disponivel,
                'exige_maioridade' => $p->pro_exige_maioridade,
                'permite_temperatura' => $p->pro_permite_temperatura,
                'permite_adicionais' => $p->pro_permite_adicionais,
                'destaque_upsell' => $p->pro_destaque_upsell,
                'upsell_ids' => $p->upsells->pluck('pru_sugestao_produto_id')->map(fn ($id) => (int) $id)->values(),
                'variacoes' => $p->variacoes->map(fn ($v) => [
                    'id' => $v->id,
                    'nome' => $v->prv_nome,
                    'preco' => (float) $v->prv_preco,
                    'fator_estoque' => $v->prv_fator_estoque,
                ])->values(),
                'adicionais' => $p->adicionais->map(fn ($a) => [
                    'id' => $a->id,
                    'nome' => $a->pra_nome,
                    'preco' => (float) $a->pra_preco,
                ])->values(),
            ];
        })->values();

        $cuponsAtivosDemo = Cupom::where('cup_loja_id', $loja->id)
            ->disponiveis()
            ->orderBy('cup_pedido_minimo')
            ->limit(3)
            ->get(['cup_codigo', 'cup_tipo', 'cup_valor', 'cup_pedido_minimo']);

        return view('loja.index', compact(
            'loja',
            'categorias',
            'produtosUpsell',
            'bairros',
            'catalogoJson',
            'cuponsAtivosDemo'
        ));
    }

    public function validarCupom(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'loja_id' => ['nullable', 'integer', 'exists:configuracoes_loja,id'],
            'loja_slug' => ['nullable', 'string', 'max:100'],
            'codigo' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $loja = $this->lojaContext->resolverParaApi(
            ! empty($dados['loja_id']) ? (int) $dados['loja_id'] : null,
            $dados['loja_slug'] ?? null
        );

        $codigo = strtoupper(trim($dados['codigo']));
        $subtotal = (float) $dados['subtotal'];

        $cupom = Cupom::where('cup_loja_id', $loja->id)
            ->where('cup_codigo', $codigo)
            ->first();

        if (! $cupom) {
            return response()->json([
                'valido' => false,
                'mensagem' => 'Cupom não encontrado.',
            ], 422);
        }

        if ($erro = $cupom->validarParaSubtotal($subtotal)) {
            return response()->json([
                'valido' => false,
                'mensagem' => $erro,
            ], 422);
        }

        $desconto = $cupom->calcularDesconto($subtotal);

        return response()->json([
            'valido' => true,
            'codigo' => $cupom->cup_codigo,
            'tipo' => $cupom->cup_tipo,
            'valor' => (float) $cupom->cup_valor,
            'desconto' => $desconto,
            'mensagem' => 'Cupom aplicado com sucesso!',
        ]);
    }

    public function criarPedido(Request $request, OrderService $orderService): JsonResponse
    {
        $dados = $request->validate([
            'loja_id' => ['nullable', 'integer', 'exists:configuracoes_loja,id'],
            'loja_slug' => ['nullable', 'string', 'max:100'],
            'cliente_nome' => ['required', 'string', 'min:2', 'max:120'],
            'cliente_whatsapp' => ['required', 'string', 'min:8', 'max:30'],
            'tipo_entrega' => ['required', 'in:delivery,retirada'],
            'bairro_id' => ['nullable', 'required_if:tipo_entrega,delivery', 'integer', 'exists:bairros,id'],
            'endereco_rua' => ['nullable', 'required_if:tipo_entrega,delivery', 'string', 'max:160'],
            'endereco_numero' => ['nullable', 'required_if:tipo_entrega,delivery', 'string', 'max:30'],
            'endereco_complemento' => ['nullable', 'string', 'max:120'],
            'endereco_referencia' => ['nullable', 'string', 'max:160'],
            'forma_pagamento' => ['required', 'in:pix,dinheiro,cartao_entrega'],
            'troco_para' => ['nullable', 'numeric', 'min:0'],
            'cupom_codigo' => ['nullable', 'string', 'max:40'],
            'observacao' => ['nullable', 'string', 'max:500'],
            'confirmou_maioridade' => ['nullable', 'boolean'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer', 'exists:produtos,id'],
            'itens.*.variacao_id' => ['nullable', 'integer'],
            'itens.*.temperatura' => ['nullable', 'string', 'max:40'],
            'itens.*.adicionais_ids' => ['nullable', 'array'],
            'itens.*.adicionais_ids.*' => ['integer'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1', 'max:99'],
            'itens.*.observacao' => ['nullable', 'string', 'max:255'],
        ], [
            'cliente_nome.required' => 'Informe seu nome.',
            'cliente_whatsapp.required' => 'Informe seu WhatsApp para contato.',
            'bairro_id.required_if' => 'Selecione o bairro para entrega.',
            'endereco_rua.required_if' => 'Informe o nome da rua/avenida.',
            'endereco_numero.required_if' => 'Informe o número do endereço.',
            'itens.required' => 'Adicione pelo menos um item ao carrinho.',
        ]);

        $pedido = $orderService->criarPedido($dados);

        return response()->json([
            'ok' => true,
            'codigo' => $pedido->ped_codigo,
            'token_rastreio' => $pedido->ped_token_rastreio,
            'redirect_url' => route('pedido.acompanhar', $pedido->ped_token_rastreio),
        ], 201);
    }

    public function acompanharPedido(string $token): View
    {
        $pedido = Pedido::with(['loja', 'itens', 'bairro', 'motoboy'])
            ->where('ped_token_rastreio', $token)
            ->firstOrFail();

        $loja = $pedido->loja ?? ConfiguracaoLoja::principal();
        $whatsappUrl = route('pedido.whatsapp', $pedido->ped_token_rastreio);

        return view('loja.acompanhar', compact('loja', 'pedido', 'whatsappUrl'));
    }

    public function redirecionarWhatsApp(string $token): RedirectResponse
    {
        $pedido = Pedido::with(['loja', 'itens', 'bairro'])
            ->where('ped_token_rastreio', $token)
            ->firstOrFail();

        $loja = $pedido->loja ?? ConfiguracaoLoja::principal();

        return redirect()->away($pedido->gerarLinkWhatsApp($loja));
    }

    public function statusPedido(string $token): JsonResponse
    {
        $pedido = Pedido::with('motoboy')
            ->where('ped_token_rastreio', $token)
            ->firstOrFail();

        $motoboyPublico = null;
        if ($pedido->ped_tipo_entrega === 'delivery' && ($pedido->motoboy || $pedido->ped_motoboy_nome_snapshot)) {
            $motoboyPublico = [
                'nome' => $pedido->motoboy?->mot_nome ?? $pedido->ped_motoboy_nome_snapshot,
                'foto' => $pedido->motoboy?->mot_foto,
                'veiculo_resumo' => $pedido->motoboy?->veiculo_resumo,
                'placa' => $pedido->motoboy?->mot_veiculo_placa,
            ];
        }

        return response()->json([
            'codigo' => $pedido->ped_codigo,
            'status' => $pedido->ped_status,
            'status_label' => $pedido->status_label,
            'status_pagamento' => $pedido->ped_status_pagamento,
            'status_pagamento_label' => $pedido->status_pagamento_label,
            'pago_em' => $pedido->ped_pago_em?->format('H:i:s'),
            'motivo_cancelamento' => $pedido->ped_motivo_cancelamento,
            'motoboy' => $motoboyPublico,
            'updated_at' => $pedido->updated_at?->toIso8601String(),
        ]);
    }
}

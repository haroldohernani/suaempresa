<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\ConfiguracaoLoja;
use App\Models\PedidoItem;
use App\Models\Produto;
use App\Models\ProdutoAdicional;
use App\Models\ProdutoUpsell;
use App\Models\ProdutoVariacao;
use App\Services\LojaContext;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdutoController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
        private readonly LojaContext $lojaContext
    ) {}

    public function index(Request $request): View
    {
        $loja = $this->lojaContext->adminLoja();
        $categorias = Categoria::where('cat_loja_id', $loja->id)
            ->withCount('produtos')
            ->orderBy('cat_ordem')
            ->orderBy('cat_nome')
            ->get();
        $produtos = Produto::where('pro_loja_id', $loja->id)
            ->with(['categoria', 'variacoes', 'adicionais', 'upsells'])
            ->orderBy('pro_categoria_id')
            ->orderBy('pro_ordem')
            ->orderBy('pro_nome')
            ->get();

        $imagensDisponiveis = [
            '/images/produtos/heineken.svg' => 'Cerveja Long Neck',
            '/images/produtos/brahma.svg' => 'Cerveja Lata',
            '/images/produtos/gin.svg' => 'Combo Destilado',
            '/images/produtos/smash.svg' => 'Burger Artesanal',
            '/images/produtos/picanha.svg' => 'X-Picanha',
            '/images/produtos/frango.svg' => 'Crispy Chicken',
            '/images/produtos/batata.svg' => 'Batata Frita',
            '/images/produtos/cebola.svg' => 'Anéis de Cebola',
            '/images/produtos/coca.svg' => 'Refrigerante Cola',
            '/images/produtos/guarana.svg' => 'Refrigerante Guaraná',
            '/images/produtos/agua.svg' => 'Água Mineral',
            '/images/produtos/gelo.svg' => 'Gelo / Conveniência',
        ];

        $iconesCategorias = [
            'bi-cup-straw' => 'Bebidas / Copo',
            'bi-fire' => 'Lanches / Chapa',
            'bi-basket' => 'Porções / Petiscos',
            'bi-snow' => 'Gelados / Gelo',
            'bi-droplet-half' => 'Água / Sucos',
            'bi-cup-hot' => 'Cafés / Quentes',
            'bi-egg-fried' => 'Refeições / Pratos',
            'bi-cake2' => 'Doces / Sobremesas',
            'bi-star-fill' => 'Combos / Destaques',
            'bi-bag-heart' => 'Conveniência / Empório',
            'bi-box-seam' => 'Packs / Fardos',
            'bi-tag' => 'Geral / Etiqueta',
        ];

        $abaAtiva = $request->query('aba') === 'categorias' ? 'categorias' : 'produtos';

        return view('admin.cardapio', compact(
            'loja',
            'categorias',
            'produtos',
            'imagensDisponiveis',
            'iconesCategorias',
            'abaAtiva'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        $dados = $this->validarProduto($request, $loja);
        $dados['pro_loja_id'] = $loja->id;
        $dados['pro_slug'] = $this->gerarSlugUnico($dados['pro_nome'], $loja->id);
        $dados['pro_imagem_url'] = $this->processarImagem($request, $dados['pro_imagem_url'] ?: '/images/produtos/smash.svg');

        $produto = Produto::create($dados);
        $this->sincronizarVariacoesEAdicionais($produto, $request, $loja);

        return redirect()->route('admin.cardapio.index')
            ->with('sucesso', "Produto \"{$produto->pro_nome}\" cadastrado com sucesso!");
    }

    public function update(Request $request, Produto $produto): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $dados = $this->validarProduto($request, $loja);
        $imagemAnterior = $produto->pro_imagem_url;
        $fallback = $dados['pro_imagem_url'] ?: $imagemAnterior;
        $dados['pro_imagem_url'] = $this->processarImagem($request, $fallback, $imagemAnterior);

        if (! $request->hasFile('imagem_upload')) {
            $this->imageService->excluirArquivoAnteriorAoTrocar($imagemAnterior, $dados['pro_imagem_url']);
        }

        $produto->update($dados);
        $this->sincronizarVariacoesEAdicionais($produto, $request, $loja);

        return redirect()->route('admin.cardapio.index')
            ->with('sucesso', "Produto \"{$produto->pro_nome}\" atualizado com sucesso!");
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $nome = $produto->pro_nome;
        $this->imageService->removerSeEnviada($produto->pro_imagem_url);
        $produto->delete();

        return redirect()->route('admin.cardapio.index')
            ->with('sucesso', "Produto \"{$nome}\" removido.");
    }

    public function toggleAtivo(Produto $produto): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $produto->pro_ativo = ! $produto->pro_ativo;
        $produto->save();

        return response()->json([
            'ok' => true,
            'ativo' => $produto->pro_ativo,
        ]);
    }

    public function toggleAdicionais(Produto $produto): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $produto->pro_permite_adicionais = ! $produto->pro_permite_adicionais;
        $produto->save();

        return response()->json([
            'ok' => true,
            'permite_adicionais' => $produto->pro_permite_adicionais,
            'total_adicionais' => $produto->adicionais()->count(),
            'adicionais_ativos' => $produto->adicionais()->where('pra_ativo', true)->count(),
        ]);
    }

    public function toggleUpsell(Produto $produto): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $produto->pro_destaque_upsell = ! $produto->pro_destaque_upsell;
        $produto->save();

        return response()->json([
            'ok' => true,
            'destaque_upsell' => $produto->pro_destaque_upsell,
        ]);
    }

    public function toggleVariacaoIndividual(ProdutoVariacao $variacao): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $variacao->produto?->pro_loja_id === (int) $loja->id, 404);

        $variacao->prv_ativo = ! $variacao->prv_ativo;
        $variacao->save();

        return response()->json([
            'ok' => true,
            'ativo' => $variacao->prv_ativo,
        ]);
    }

    public function toggleAdicionalIndividual(ProdutoAdicional $adicional): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $adicional->produto?->pro_loja_id === (int) $loja->id, 404);

        $adicional->pra_ativo = ! $adicional->pra_ativo;
        $adicional->save();

        return response()->json([
            'ok' => true,
            'ativo' => $adicional->pra_ativo,
        ]);
    }

    public function ajustarEstoque(Request $request, Produto $produto): JsonResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $produto->pro_loja_id === (int) $loja->id, 404);

        $dados = $request->validate([
            'delta' => ['nullable', 'integer', 'min:-1000', 'max:1000'],
            'quantidade' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        if (array_key_exists('quantidade', $dados) && $dados['quantidade'] !== null) {
            $produto->pro_est_quantidade = (int) $dados['quantidade'];
        } else {
            $produto->pro_est_quantidade = max(0, $produto->pro_est_quantidade + (int) ($dados['delta'] ?? 0));
        }

        $produto->save();

        return response()->json([
            'ok' => true,
            'est_quantidade' => $produto->pro_est_quantidade,
        ]);
    }

    public function storeCategoria(Request $request): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();

        $request->merge([
            'nome' => trim((string) $request->input('nome', '')),
        ]);

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categorias', 'cat_nome')->where('cat_loja_id', $loja->id),
            ],
            'icone' => ['nullable', 'string', 'max:60'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'nome.unique' => 'Já existe uma categoria cadastrada com este nome nesta loja.',
        ]);

        $proximaOrdem = ((int) Categoria::where('cat_loja_id', $loja->id)->max('cat_ordem')) + 1;

        Categoria::create([
            'cat_loja_id' => $loja->id,
            'cat_nome' => $dados['nome'],
            'cat_slug' => $this->gerarSlugCategoriaUnico($dados['nome'], $loja->id),
            'cat_icone' => ! empty($dados['icone']) ? trim($dados['icone']) : 'bi-tag',
            'cat_ordem' => isset($dados['ordem']) && $dados['ordem'] !== '' ? (int) $dados['ordem'] : $proximaOrdem,
            'cat_ativa' => true,
        ]);

        return redirect()->route('admin.cardapio.index', ['aba' => 'categorias'])
            ->with('sucesso', "Categoria \"{$dados['nome']}\" criada com sucesso!");
    }

    public function updateCategoria(Request $request, Categoria $categoria): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $categoria->cat_loja_id === (int) $loja->id, 404);

        $request->merge([
            'nome' => trim((string) $request->input('nome', '')),
        ]);

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categorias', 'cat_nome')
                    ->where('cat_loja_id', $loja->id)
                    ->ignore($categoria->id),
            ],
            'icone' => ['nullable', 'string', 'max:60'],
            'ordem' => ['required', 'integer', 'min:0', 'max:999'],
        ], [
            'nome.unique' => 'Já existe outra categoria cadastrada com este nome nesta loja.',
        ]);

        $categoria->update([
            'cat_nome' => $dados['nome'],
            'cat_icone' => ! empty($dados['icone']) ? trim($dados['icone']) : 'bi-tag',
            'cat_ordem' => (int) $dados['ordem'],
            'cat_ativa' => $request->boolean('ativo'),
        ]);

        return redirect()->route('admin.cardapio.index', ['aba' => 'categorias'])
            ->with('sucesso', "Categoria \"{$categoria->cat_nome}\" atualizada com sucesso!");
    }

    public function toggleCategoria(Categoria $categoria): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $categoria->cat_loja_id === (int) $loja->id, 404);

        $categoria->cat_ativa = ! $categoria->cat_ativa;
        $categoria->save();

        $statusLabel = $categoria->cat_ativa ? 'Ativo' : 'Pausado';

        return redirect()->route('admin.cardapio.index', ['aba' => 'categorias'])
            ->with('sucesso', "Categoria \"{$categoria->cat_nome}\" alterada para {$statusLabel}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validarProduto(Request $request, ConfiguracaoLoja $loja): array
    {
        $dados = $request->validate([
            'categoria_id' => [
                'required',
                Rule::exists('categorias', 'id')->where('cat_loja_id', $loja->id),
            ],
            'nome' => ['required', 'string', 'max:140'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'preco' => ['required', 'numeric', 'min:0'],
            'imagem_url' => ['nullable', 'string', 'max:255'],
            'imagem_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'est_quantidade' => ['nullable', 'integer', 'min:0'],
            'ordem' => ['nullable', 'integer', 'min:0'],
        ], [
            'imagem_upload.mimes' => 'A imagem do produto deve ser JPG, JPEG, PNG ou WebP.',
            'imagem_upload.max' => 'A imagem do produto deve ter no máximo 5 MB.',
            'imagem_upload.uploaded' => 'Falha ao enviar a imagem. Tente uma foto menor (até 5 MB).',
        ]);

        return [
            'pro_categoria_id' => (int) $dados['categoria_id'],
            'pro_nome' => $dados['nome'],
            'pro_descricao' => $dados['descricao'] ?? null,
            'pro_preco' => (float) $dados['preco'],
            'pro_imagem_url' => $dados['imagem_url'] ?? null,
            'pro_ativo' => $request->boolean('ativo', true),
            'pro_destaque_upsell' => $request->boolean('destaque_upsell'),
            'pro_controlar_estoque' => $request->boolean('controlar_estoque'),
            'pro_est_quantidade' => (int) ($dados['est_quantidade'] ?? 0),
            'pro_exige_maioridade' => $request->boolean('exige_maioridade'),
            'pro_permite_temperatura' => $request->boolean('permite_temperatura'),
            'pro_permite_adicionais' => $request->boolean('permite_adicionais'),
            'pro_ordem' => (int) ($dados['ordem'] ?? 0),
        ];
    }

    private function processarImagem(Request $request, ?string $fallback, ?string $imagemAnterior = null): ?string
    {
        if ($request->hasFile('imagem_upload')) {
            return $this->imageService->armazenar($request->file('imagem_upload'), $imagemAnterior);
        }

        return $fallback;
    }

    private function sincronizarVariacoesEAdicionais(Produto $produto, Request $request, ConfiguracaoLoja $loja): void
    {
        // 1. Variações / Packs — UPSERT não-destrutivo (preserva IDs e histórico de pedido_itens)
        if ($request->boolean('variacoes_estruturado') || $request->has('variacoes_texto')) {
            $existentes = $produto->variacoes()->get()->keyBy('id');
            $existentesPorNome = $existentes->keyBy(fn ($v) => Str::lower(trim($v->prv_nome)));
            $idsMantidos = [];
            $ordem = 1;

            $entradas = [];
            if ($request->boolean('variacoes_estruturado')) {
                $rawVars = $request->input('variacoes', []);
                if (is_array($rawVars)) {
                    foreach ($rawVars as $v) {
                        $nome = trim((string) ($v['nome'] ?? ''));
                        $precoStr = str_replace(',', '.', trim((string) ($v['preco'] ?? '')));
                        if ($nome !== '' && $precoStr !== '' && is_numeric($precoStr)) {
                            $entradas[] = [
                                'id' => ! empty($v['id']) ? (int) $v['id'] : null,
                                'nome' => Str::limit($nome, 100, ''),
                                'preco' => max(0, (float) $precoStr),
                                'fator_estoque' => isset($v['fator_estoque']) && is_numeric($v['fator_estoque']) ? max(1, (int) $v['fator_estoque']) : 1,
                                'ativo' => ! empty($v['ativo']),
                            ];
                        }
                    }
                }
            } else {
                $linhas = preg_split('/\r\n|\r|\n/', trim((string) $request->input('variacoes_texto'))) ?: [];
                foreach ($linhas as $linha) {
                    $linha = trim($linha);
                    if ($linha === '') {
                        continue;
                    }
                    $partes = array_map('trim', explode('|', $linha));
                    if (count($partes) >= 2 && is_numeric(str_replace(',', '.', $partes[1]))) {
                        $entradas[] = [
                            'id' => null,
                            'nome' => Str::limit($partes[0], 100, ''),
                            'preco' => max(0, (float) str_replace(',', '.', $partes[1])),
                            'fator_estoque' => isset($partes[2]) && is_numeric($partes[2]) ? max(1, (int) $partes[2]) : 1,
                            'ativo' => true,
                        ];
                    }
                }
            }

            foreach ($entradas as $ent) {
                $chaveNome = Str::lower(trim($ent['nome']));
                $varExistente = null;
                if ($ent['id'] && $existentes->has($ent['id'])) {
                    $varExistente = $existentes->get($ent['id']);
                } elseif ($existentesPorNome->has($chaveNome)) {
                    $candidato = $existentesPorNome->get($chaveNome);
                    if (! in_array($candidato->id, $idsMantidos, true)) {
                        $varExistente = $candidato;
                    }
                }

                if ($varExistente) {
                    $varExistente->update([
                        'prv_nome' => $ent['nome'],
                        'prv_preco' => $ent['preco'],
                        'prv_fator_estoque' => $ent['fator_estoque'],
                        'prv_ativo' => $ent['ativo'],
                        'prv_ordem' => $ordem++,
                    ]);
                    $idsMantidos[] = $varExistente->id;
                } else {
                    $nova = ProdutoVariacao::create([
                        'prv_produto_id' => $produto->id,
                        'prv_nome' => $ent['nome'],
                        'prv_preco' => $ent['preco'],
                        'prv_fator_estoque' => $ent['fator_estoque'],
                        'prv_ativo' => $ent['ativo'],
                        'prv_ordem' => $ordem++,
                    ]);
                    $idsMantidos[] = $nova->id;
                }
            }

            foreach ($existentes as $varAntiga) {
                if (in_array($varAntiga->id, $idsMantidos, true)) {
                    continue;
                }
                if (PedidoItem::where('pei_variacao_id', $varAntiga->id)->exists()) {
                    $varAntiga->update(['prv_ativo' => false]);
                } else {
                    $varAntiga->delete();
                }
            }
        }

        // 2. Adicionais Pagos — UPSERT não-destrutivo (preserva IDs e status pra_ativo)
        if ($request->boolean('adicionais_estruturado') || $request->has('adicionais_texto')) {
            $existentesAdd = $produto->adicionais()->get()->keyBy('id');
            $existentesAddPorNome = $existentesAdd->keyBy(fn ($a) => Str::lower(trim($a->pra_nome)));
            $idsAddMantidos = [];

            $entradasAdd = [];
            if ($request->boolean('adicionais_estruturado')) {
                $itensAdd = $request->input('adicionais', []);
                if (is_array($itensAdd)) {
                    foreach ($itensAdd as $add) {
                        $nome = trim((string) ($add['nome'] ?? ''));
                        $precoStr = str_replace(',', '.', trim((string) ($add['preco'] ?? '')));
                        if ($nome !== '' && $precoStr !== '' && is_numeric($precoStr)) {
                            $entradasAdd[] = [
                                'id' => ! empty($add['id']) ? (int) $add['id'] : null,
                                'nome' => Str::limit($nome, 100, ''),
                                'preco' => max(0, (float) $precoStr),
                                'ativo' => ! empty($add['ativo']),
                            ];
                        }
                    }
                }
            } else {
                $linhas = preg_split('/\r\n|\r|\n/', trim((string) $request->input('adicionais_texto'))) ?: [];
                foreach ($linhas as $linha) {
                    $linha = trim($linha);
                    if ($linha === '') {
                        continue;
                    }
                    $partes = array_map('trim', explode('|', $linha));
                    if (count($partes) >= 2 && is_numeric(str_replace(',', '.', $partes[1]))) {
                        $entradasAdd[] = [
                            'id' => null,
                            'nome' => Str::limit($partes[0], 100, ''),
                            'preco' => max(0, (float) str_replace(',', '.', $partes[1])),
                            'ativo' => true,
                        ];
                    }
                }
            }

            foreach ($entradasAdd as $ent) {
                $chaveNome = Str::lower(trim($ent['nome']));
                $addExistente = null;
                if ($ent['id'] && $existentesAdd->has($ent['id'])) {
                    $addExistente = $existentesAdd->get($ent['id']);
                } elseif ($existentesAddPorNome->has($chaveNome)) {
                    $candidato = $existentesAddPorNome->get($chaveNome);
                    if (! in_array($candidato->id, $idsAddMantidos, true)) {
                        $addExistente = $candidato;
                    }
                }

                if ($addExistente) {
                    $addExistente->update([
                        'pra_nome' => $ent['nome'],
                        'pra_preco' => $ent['preco'],
                        'pra_ativo' => $ent['ativo'],
                    ]);
                    $idsAddMantidos[] = $addExistente->id;
                } else {
                    $novo = ProdutoAdicional::create([
                        'pra_produto_id' => $produto->id,
                        'pra_nome' => $ent['nome'],
                        'pra_preco' => $ent['preco'],
                        'pra_ativo' => $ent['ativo'],
                    ]);
                    $idsAddMantidos[] = $novo->id;
                }
            }

            foreach ($existentesAdd as $addAntigo) {
                if (! in_array($addAntigo->id, $idsAddMantidos, true)) {
                    $addAntigo->delete();
                }
            }
        }

        if ($request->boolean('upsells_sync')) {
            $produto->upsells()->delete();
            $sugestoesIds = collect($request->input('upsells_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0 && $id !== $produto->id)
                ->unique()
                ->values();

            $idsValidos = Produto::where('pro_loja_id', $loja->id)
                ->whereIn('id', $sugestoesIds)
                ->pluck('id')
                ->all();
            $ordem = 1;
            foreach ($sugestoesIds as $sugId) {
                if (in_array($sugId, $idsValidos, true)) {
                    ProdutoUpsell::create([
                        'pru_produto_id' => $produto->id,
                        'pru_sugestao_produto_id' => $sugId,
                        'pru_ordem' => $ordem++,
                        'pru_ativo' => true,
                    ]);
                }
            }
        }
    }

    private function gerarSlugUnico(string $nome, int $lojaId): string
    {
        $base = Str::slug($nome) ?: 'produto';
        $slug = $base;
        $contador = 1;
        while (Produto::where('pro_loja_id', $lojaId)->where('pro_slug', $slug)->exists()) {
            $slug = "{$base}-{$contador}";
            $contador++;
        }

        return $slug;
    }

    private function gerarSlugCategoriaUnico(string $nome, int $lojaId): string
    {
        $base = Str::slug($nome) ?: 'categoria';
        $slug = $base;
        $contador = 1;
        while (Categoria::where('cat_loja_id', $lojaId)->where('cat_slug', $slug)->exists()) {
            $slug = "{$base}-{$contador}";
            $contador++;
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bairro;
use App\Models\ConfiguracaoLoja;
use App\Services\LojaContext;
use App\Services\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LojaGestaoController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
        private readonly LojaContext $lojaContext
    ) {}

    public function index(): View
    {
        $loja = $this->lojaContext->adminLoja();
        $lojas = ConfiguracaoLoja::withCount(['produtos', 'pedidos', 'bairros', 'usuarios'])
            ->orderByDesc('col_padrao')
            ->orderByDesc('col_ativa')
            ->orderBy('col_nome_loja')
            ->get();

        return view('admin.lojas', compact('loja', 'lojas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $lojaAtual = $this->lojaContext->adminLoja();

        $slugRaw = trim((string) $request->input('slug', ''));
        if ($slugRaw !== '') {
            $request->merge(['slug' => Str::slug($slugRaw)]);
        }

        $dados = $request->validate([
            'nome_loja' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:configuracoes_loja,col_slug'],
            'logo_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'subtitulo' => ['nullable', 'string', 'max:180'],
            'telefone_whatsapp' => ['required', 'string', 'max:30'],
            'endereco_loja' => ['nullable', 'string', 'max:255'],
            'horario_funcionamento' => ['required', 'string', 'max:120'],
            'tempo_preparo_min' => ['nullable', 'integer', 'min:5', 'max:240'],
            'tempo_preparo_max' => ['nullable', 'integer', 'min:5', 'max:240'],
            'pedido_minimo' => ['nullable', 'numeric', 'min:0'],
            'pix_chave' => ['required', 'string', 'max:140'],
            'pix_titular' => ['required', 'string', 'max:60'],
            'pix_cidade' => ['required', 'string', 'max:40'],
            'cor_primaria' => ['nullable', 'string', 'max:20'],
        ], [
            'slug.unique' => 'Já existe uma loja cadastrada com este endereço (slug).',
            'logo_upload.mimes' => 'A logo da loja deve estar no formato PNG, JPG, JPEG ou WebP.',
            'logo_upload.max' => 'A logo da loja deve ter no máximo 3 MB.',
        ]);

        $logoUrl = null;
        if ($request->hasFile('logo_upload')) {
            $logoUrl = $this->imageService->armazenarLogo($request->file('logo_upload'));
        }

        $slug = ! empty($dados['slug'])
            ? $dados['slug']
            : ConfiguracaoLoja::gerarSlugUnico($dados['nome_loja']);

        $definirPadrao = $request->boolean('padrao');
        $copiarBairros = $request->boolean('copiar_bairros');

        $novaLoja = DB::transaction(function () use ($dados, $slug, $logoUrl, $definirPadrao, $copiarBairros, $lojaAtual, $request): ConfiguracaoLoja {
            if ($definirPadrao) {
                ConfiguracaoLoja::where('col_padrao', true)->update(['col_padrao' => false]);
            }

            $criada = ConfiguracaoLoja::create([
                'col_nome_loja' => trim($dados['nome_loja']),
                'col_slug' => $slug,
                'col_logo' => $logoUrl,
                'col_subtitulo' => $dados['subtitulo'] ?? null,
                'col_telefone_whatsapp' => trim($dados['telefone_whatsapp']),
                'col_endereco_loja' => $dados['endereco_loja'] ?? null,
                'col_horario_funcionamento' => trim($dados['horario_funcionamento']),
                'col_aberta' => $request->boolean('aberta', true),
                'col_ativa' => true,
                'col_padrao' => $definirPadrao,
                'col_tempo_preparo_min' => (int) ($dados['tempo_preparo_min'] ?? 25),
                'col_tempo_preparo_max' => (int) ($dados['tempo_preparo_max'] ?? 45),
                'col_pedido_minimo' => (float) ($dados['pedido_minimo'] ?? 0),
                'col_exibir_pedido_minimo' => $request->boolean('exibir_pedido_minimo', true),
                'col_pix_chave' => trim($dados['pix_chave']),
                'col_pix_titular' => trim($dados['pix_titular']),
                'col_pix_cidade' => trim($dados['pix_cidade']),
                'col_aceita_retirada' => $request->boolean('aceita_retirada', true),
                'col_exibir_upsell' => $request->boolean('exibir_upsell', true),
                'col_cor_primaria' => ! empty($dados['cor_primaria']) ? trim($dados['cor_primaria']) : '#d9480f',
            ]);

            if ($copiarBairros) {
                $bairrosOrigem = Bairro::where('bai_loja_id', $lojaAtual->id)->get();
                foreach ($bairrosOrigem as $b) {
                    Bairro::create([
                        'bai_loja_id' => $criada->id,
                        'bai_nome' => $b->bai_nome,
                        'bai_taxa_entrega' => $b->bai_taxa_entrega,
                        'bai_tempo_estimado_min' => $b->bai_tempo_estimado_min,
                        'bai_ativo' => $b->bai_ativo,
                        'bai_zona' => $b->bai_zona,
                        'bai_area' => $b->bai_area,
                        'bai_populacao' => $b->bai_populacao,
                        'bai_densidade' => $b->bai_densidade,
                        'bai_domicilios' => $b->bai_domicilios,
                    ]);
                }
            }

            return $criada;
        });

        return redirect()->route('admin.lojas.index')
            ->with('sucesso', "Loja \"{$novaLoja->col_nome_loja}\" criada com sucesso! Endereço: /loja/{$novaLoja->col_slug}");
    }

    public function update(Request $request, ConfiguracaoLoja $loja): RedirectResponse
    {
        $slugRaw = trim((string) $request->input('slug', ''));
        if ($slugRaw !== '') {
            $request->merge(['slug' => Str::slug($slugRaw)]);
        }

        $dados = $request->validate([
            'nome_loja' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:100',
                Rule::unique('configuracoes_loja', 'col_slug')->ignore($loja->id),
            ],
            'logo_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'subtitulo' => ['nullable', 'string', 'max:180'],
            'telefone_whatsapp' => ['required', 'string', 'max:30'],
            'endereco_loja' => ['nullable', 'string', 'max:255'],
            'horario_funcionamento' => ['required', 'string', 'max:120'],
            'tempo_preparo_min' => ['required', 'integer', 'min:5', 'max:240'],
            'tempo_preparo_max' => ['required', 'integer', 'min:5', 'max:240'],
            'pedido_minimo' => ['required', 'numeric', 'min:0'],
            'pix_chave' => ['required', 'string', 'max:140'],
            'pix_titular' => ['required', 'string', 'max:60'],
            'pix_cidade' => ['required', 'string', 'max:40'],
            'cor_primaria' => ['nullable', 'string', 'max:20'],
        ], [
            'slug.unique' => 'Já existe outra loja cadastrada com este endereço (slug).',
            'logo_upload.mimes' => 'A logo da loja deve estar no formato PNG, JPG, JPEG ou WebP.',
            'logo_upload.max' => 'A logo da loja deve ter no máximo 3 MB.',
        ]);

        $definirAtiva = $request->boolean('ativa', true);
        $definirPadrao = $request->boolean('padrao');

        if (! $definirAtiva && ! ConfiguracaoLoja::where('id', '!=', $loja->id)->where('col_ativa', true)->exists()) {
            return redirect()->route('admin.lojas.index')
                ->with('erro', 'Não é permitido pausar a única loja ativa do sistema.');
        }

        if ($definirPadrao) {
            $definirAtiva = true;
        }

        $logoUrl = $loja->col_logo;
        if ($request->hasFile('logo_upload')) {
            $logoUrl = $this->imageService->armazenarLogo($request->file('logo_upload'), $loja->col_logo);
        } elseif ($request->boolean('remover_logo')) {
            $this->imageService->removerSeEnviada($loja->col_logo);
            $logoUrl = null;
        }

        DB::transaction(function () use ($loja, $dados, $logoUrl, $definirAtiva, $definirPadrao, $request): void {
            if ($definirPadrao) {
                ConfiguracaoLoja::where('id', '!=', $loja->id)
                    ->where('col_padrao', true)
                    ->update(['col_padrao' => false]);
            }

            $loja->update([
                'col_nome_loja' => trim($dados['nome_loja']),
                'col_slug' => $dados['slug'],
                'col_logo' => $logoUrl,
                'col_subtitulo' => $dados['subtitulo'] ?? null,
                'col_telefone_whatsapp' => trim($dados['telefone_whatsapp']),
                'col_endereco_loja' => $dados['endereco_loja'] ?? null,
                'col_horario_funcionamento' => trim($dados['horario_funcionamento']),
                'col_aberta' => $request->boolean('aberta'),
                'col_ativa' => $definirAtiva,
                'col_padrao' => $definirPadrao ?: $loja->col_padrao,
                'col_tempo_preparo_min' => (int) $dados['tempo_preparo_min'],
                'col_tempo_preparo_max' => (int) $dados['tempo_preparo_max'],
                'col_pedido_minimo' => (float) $dados['pedido_minimo'],
                'col_exibir_pedido_minimo' => $request->boolean('exibir_pedido_minimo'),
                'col_pix_chave' => trim($dados['pix_chave']),
                'col_pix_titular' => trim($dados['pix_titular']),
                'col_pix_cidade' => trim($dados['pix_cidade']),
                'col_aceita_retirada' => $request->boolean('aceita_retirada'),
                'col_exibir_upsell' => $request->boolean('exibir_upsell'),
                'col_cor_primaria' => ! empty($dados['cor_primaria']) ? trim($dados['cor_primaria']) : '#d9480f',
            ]);

            if (! $definirAtiva && $loja->col_padrao) {
                $loja->update(['col_padrao' => false]);
                $outraAtiva = ConfiguracaoLoja::where('id', '!=', $loja->id)
                    ->where('col_ativa', true)
                    ->orderBy('id')
                    ->first();
                $outraAtiva?->update(['col_padrao' => true]);
            }
        });

        return redirect()->route('admin.lojas.index')
            ->with('sucesso', "Loja \"{$loja->fresh()->col_nome_loja}\" atualizada com sucesso!");
    }

    public function toggle(ConfiguracaoLoja $loja): RedirectResponse
    {
        $novoStatus = ! $loja->col_ativa;

        if (! $novoStatus && ! ConfiguracaoLoja::where('id', '!=', $loja->id)->where('col_ativa', true)->exists()) {
            return redirect()->route('admin.lojas.index')
                ->with('erro', 'Não é permitido pausar a única loja ativa do sistema.');
        }

        DB::transaction(function () use ($loja, $novoStatus): void {
            $loja->col_ativa = $novoStatus;
            if (! $novoStatus && $loja->col_padrao) {
                $loja->col_padrao = false;
                $outraAtiva = ConfiguracaoLoja::where('id', '!=', $loja->id)
                    ->where('col_ativa', true)
                    ->orderBy('id')
                    ->first();
                $outraAtiva?->update(['col_padrao' => true]);
            }
            $loja->save();
        });

        $label = $novoStatus ? 'Ativa' : 'Pausada';

        return redirect()->route('admin.lojas.index')
            ->with('sucesso', "Loja \"{$loja->col_nome_loja}\" alterada para {$label}.");
    }

    public function selecionar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'loja_id' => ['required', 'integer', 'exists:configuracoes_loja,id'],
            'destino' => ['nullable', 'in:back,kds,cardapio,operacao,relatorios'],
        ]);

        $loja = ConfiguracaoLoja::findOrFail($dados['loja_id']);
        $this->lojaContext->selecionarLojaAdmin($loja);

        $destino = $dados['destino'] ?? 'back';
        $mensagem = "Loja ativa alterada para \"{$loja->col_nome_loja}\".";

        return match ($destino) {
            'kds' => redirect()->route('admin.kds')->with('sucesso', $mensagem),
            'cardapio' => redirect()->route('admin.cardapio.index')->with('sucesso', $mensagem),
            'operacao' => redirect()->route('admin.operacao.index')->with('sucesso', $mensagem),
            'relatorios' => redirect()->route('admin.relatorios.index')->with('sucesso', $mensagem),
            default => redirect()->back()->with('sucesso', $mensagem),
        };
    }
}

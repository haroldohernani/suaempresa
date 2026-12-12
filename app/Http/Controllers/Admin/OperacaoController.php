<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bairro;
use App\Models\ConfiguracaoLoja;
use App\Models\Cupom;
use App\Models\Motoboy;
use App\Models\User;
use App\Services\LojaContext;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperacaoController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
        private readonly LojaContext $lojaContext
    ) {}

    public function index(): View
    {
        $loja = $this->lojaContext->adminLoja();
        $bairros = Bairro::where('bai_loja_id', $loja->id)->orderBy('bai_nome')->get();
        $zonasBairros = $bairros->pluck('bai_zona')->filter()->unique()->sort()->values();
        $cupons = Cupom::where('cup_loja_id', $loja->id)->orderByDesc('cup_ativo')->orderBy('cup_codigo')->get();
        $motoboys = Motoboy::where('mot_loja_id', $loja->id)->orderByDesc('mot_ativo')->orderBy('mot_nome')->get();
        $usuarios = User::with('loja')
            ->orderByRaw("CASE WHEN use_status = 'Ativo' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
        $lojas = ConfiguracaoLoja::orderByDesc('col_padrao')->orderBy('col_nome_loja')->get();

        return view('admin.operacao', compact('loja', 'bairros', 'zonasBairros', 'cupons', 'motoboys', 'usuarios', 'lojas'));
    }

    public function atualizarLoja(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome_loja' => ['required', 'string', 'max:120'],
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
        ], [
            'logo_upload.mimes' => 'A logo da empresa deve estar no formato PNG, JPG, JPEG ou WebP.',
            'logo_upload.max' => 'A logo da empresa deve ter no máximo 3 MB.',
            'logo_upload.uploaded' => 'Falha ao enviar a logo. Tente um arquivo menor (até 3 MB).',
        ]);

        $loja = $this->lojaContext->adminLoja();
        $logoUrl = $loja->col_logo;

        if ($request->hasFile('logo_upload')) {
            $logoUrl = $this->imageService->armazenarLogo($request->file('logo_upload'), $loja->col_logo);
        } elseif ($request->boolean('remover_logo')) {
            $this->imageService->removerSeEnviada($loja->col_logo);
            $logoUrl = null;
        }

        $loja->update([
            'col_nome_loja' => $dados['nome_loja'],
            'col_logo' => $logoUrl,
            'col_subtitulo' => $dados['subtitulo'] ?? null,
            'col_telefone_whatsapp' => $dados['telefone_whatsapp'],
            'col_endereco_loja' => $dados['endereco_loja'] ?? null,
            'col_horario_funcionamento' => $dados['horario_funcionamento'],
            'col_tempo_preparo_min' => (int) $dados['tempo_preparo_min'],
            'col_tempo_preparo_max' => (int) $dados['tempo_preparo_max'],
            'col_pedido_minimo' => (float) $dados['pedido_minimo'],
            'col_exibir_pedido_minimo' => $request->boolean('exibir_pedido_minimo'),
            'col_pix_chave' => $dados['pix_chave'],
            'col_pix_titular' => $dados['pix_titular'],
            'col_pix_cidade' => $dados['pix_cidade'],
            'col_aberta' => $request->boolean('aberta'),
            'col_aceita_retirada' => $request->boolean('aceita_retirada'),
            'col_exibir_upsell' => $request->boolean('exibir_upsell'),
        ]);

        return redirect()->route('admin.operacao.index')
            ->with('sucesso', "Configurações da loja \"{$loja->col_nome_loja}\" atualizadas com sucesso!");
    }

    public function toggleAberta(Request $request): JsonResponse
    {
        if (! $request->user()?->podeAlterarStatusLoja()) {
            return response()->json([
                'ok' => false,
                'mensagem' => 'Seu perfil não possui permissão para abrir ou fechar a loja.',
            ], 403);
        }

        $loja = $this->lojaContext->adminLoja($request->user());
        $loja->col_aberta = ! $loja->col_aberta;
        $loja->save();

        return response()->json([
            'ok' => true,
            'loja_id' => $loja->id,
            'aberta' => $loja->col_aberta,
        ]);
    }

    public function storeBairro(Request $request): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bairros', 'bai_nome')->where('bai_loja_id', $loja->id),
            ],
            'taxa_entrega' => ['required', 'numeric', 'min:0'],
            'tempo_estimado_min' => ['required', 'integer', 'min:5', 'max:180'],
            'zona' => ['nullable', 'string', 'max:40'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'populacao' => ['nullable', 'integer', 'min:0'],
            'densidade' => ['nullable', 'numeric', 'min:0'],
            'domicilios' => ['nullable', 'integer', 'min:0'],
        ]);

        Bairro::create([
            'bai_loja_id' => $loja->id,
            'bai_nome' => trim($dados['nome']),
            'bai_taxa_entrega' => (float) $dados['taxa_entrega'],
            'bai_tempo_estimado_min' => (int) $dados['tempo_estimado_min'],
            'bai_ativo' => true,
            'bai_zona' => ! empty($dados['zona']) ? trim($dados['zona']) : null,
            'bai_area' => $dados['area'] ?? null,
            'bai_populacao' => $dados['populacao'] ?? null,
            'bai_densidade' => $dados['densidade'] ?? null,
            'bai_domicilios' => $dados['domicilios'] ?? null,
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Bairro adicionado!');
    }

    public function updateBairro(Request $request, Bairro $bairro): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $bairro->bai_loja_id === (int) $loja->id, 404);

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bairros', 'bai_nome')->where('bai_loja_id', $loja->id)->ignore($bairro->id),
            ],
            'taxa_entrega' => ['required', 'numeric', 'min:0'],
            'tempo_estimado_min' => ['required', 'integer', 'min:5', 'max:180'],
            'zona' => ['nullable', 'string', 'max:40'],
        ]);

        $bairro->update([
            'bai_nome' => trim($dados['nome']),
            'bai_zona' => ! empty($dados['zona']) ? trim($dados['zona']) : null,
            'bai_taxa_entrega' => (float) $dados['taxa_entrega'],
            'bai_tempo_estimado_min' => (int) $dados['tempo_estimado_min'],
            'bai_ativo' => $request->boolean('ativo'),
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', "Bairro {$bairro->bai_nome} atualizado!");
    }

    public function toggleBairro(Bairro $bairro): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $bairro->bai_loja_id === (int) $loja->id, 404);

        $bairro->bai_ativo = ! $bairro->bai_ativo;
        $bairro->save();

        $statusLabel = $bairro->bai_ativo ? 'Ativo' : 'Pausado';

        return redirect()->route('admin.operacao.index')
            ->with('sucesso', "Bairro {$bairro->bai_nome} alterado para {$statusLabel}.");
    }

    public function destroyBairro(Bairro $bairro): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $bairro->bai_loja_id === (int) $loja->id, 404);

        $bairro->delete();

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Bairro removido.');
    }

    public function storeCupom(Request $request): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();

        $request->merge([
            'codigo' => strtoupper(trim((string) $request->input('codigo', ''))),
        ]);

        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:40',
                Rule::unique('cupons', 'cup_codigo')->where('cup_loja_id', $loja->id),
            ],
            'tipo' => ['required', 'in:percentual,fixo'],
            'valor' => [
                'required',
                'numeric',
                'min:0.01',
                $request->input('tipo') === 'percentual' ? 'max:100' : 'max:999999.99',
            ],
            'pedido_minimo' => ['nullable', 'numeric', 'min:0'],
            'uso_maximo' => ['nullable', 'integer', 'min:1'],
            'valido_ate' => ['nullable', 'date'],
        ], [
            'codigo.unique' => 'Já existe um cupom cadastrado com este código nesta loja.',
            'valor.max' => 'Para cupom percentual, o desconto não pode ultrapassar 100%.',
        ]);

        Cupom::create([
            'cup_loja_id' => $loja->id,
            'cup_codigo' => $dados['codigo'],
            'cup_tipo' => $dados['tipo'],
            'cup_valor' => (float) $dados['valor'],
            'cup_pedido_minimo' => (float) ($dados['pedido_minimo'] ?? 0),
            'cup_uso_maximo' => ! empty($dados['uso_maximo']) ? (int) $dados['uso_maximo'] : null,
            'cup_valido_ate' => ! empty($dados['valido_ate']) ? $dados['valido_ate'] : null,
            'cup_ativo' => true,
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Cupom criado com sucesso!');
    }

    public function updateCupom(Request $request, Cupom $cupom): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $cupom->cup_loja_id === (int) $loja->id, 404);

        $request->merge([
            'codigo' => strtoupper(trim((string) $request->input('codigo', ''))),
        ]);

        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:40',
                Rule::unique('cupons', 'cup_codigo')->where('cup_loja_id', $loja->id)->ignore($cupom->id),
            ],
            'tipo' => ['required', 'in:percentual,fixo'],
            'valor' => [
                'required',
                'numeric',
                'min:0.01',
                $request->input('tipo') === 'percentual' ? 'max:100' : 'max:999999.99',
            ],
            'pedido_minimo' => ['nullable', 'numeric', 'min:0'],
            'uso_maximo' => ['nullable', 'integer', 'min:1'],
            'valido_ate' => ['nullable', 'date'],
        ], [
            'codigo.unique' => 'Já existe outro cupom cadastrado com este código nesta loja.',
            'valor.max' => 'Para cupom percentual, o desconto não pode ultrapassar 100%.',
        ]);

        $cupom->update([
            'cup_codigo' => $dados['codigo'],
            'cup_tipo' => $dados['tipo'],
            'cup_valor' => (float) $dados['valor'],
            'cup_pedido_minimo' => (float) ($dados['pedido_minimo'] ?? 0),
            'cup_uso_maximo' => ! empty($dados['uso_maximo']) ? (int) $dados['uso_maximo'] : null,
            'cup_valido_ate' => ! empty($dados['valido_ate']) ? $dados['valido_ate'] : null,
            'cup_ativo' => $request->boolean('ativo'),
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', "Cupom {$cupom->cup_codigo} atualizado!");
    }

    public function toggleCupom(Cupom $cupom): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $cupom->cup_loja_id === (int) $loja->id, 404);

        $cupom->cup_ativo = ! $cupom->cup_ativo;
        $cupom->save();

        return redirect()->route('admin.operacao.index')->with('sucesso', "Cupom {$cupom->cup_codigo} atualizado.");
    }

    public function destroyCupom(Cupom $cupom): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $cupom->cup_loja_id === (int) $loja->id, 404);

        $cupom->delete();

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Cupom removido.');
    }

    public function storeMotoboy(Request $request): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['required', 'string', 'max:30'],
            'documento' => ['nullable', 'string', 'max:30'],
            'veiculo_tipo' => ['nullable', 'in:moto,bicicleta,carro,a_pe'],
            'veiculo_modelo' => ['nullable', 'string', 'max:80'],
            'veiculo_placa' => ['nullable', 'string', 'max:15'],
            'chave_pix' => ['nullable', 'string', 'max:140'],
            'foto_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ], [
            'foto_upload.mimes' => 'A foto do motoboy deve estar no formato PNG, JPG, JPEG ou WebP.',
            'foto_upload.max' => 'A foto do motoboy deve ter no máximo 3 MB.',
            'foto_upload.uploaded' => 'Falha ao enviar a foto do motoboy. Tente um arquivo menor (até 3 MB).',
        ]);

        $fotoUrl = null;
        if ($request->hasFile('foto_upload')) {
            $fotoUrl = $this->imageService->armazenarFotoMotoboy($request->file('foto_upload'));
        }

        Motoboy::create([
            'mot_loja_id' => $loja->id,
            'mot_nome' => trim($dados['nome']),
            'mot_telefone' => trim($dados['telefone']),
            'mot_documento' => ! empty($dados['documento']) ? trim($dados['documento']) : null,
            'mot_veiculo_tipo' => $dados['veiculo_tipo'] ?: 'moto',
            'mot_veiculo_modelo' => ! empty($dados['veiculo_modelo']) ? trim($dados['veiculo_modelo']) : null,
            'mot_veiculo_placa' => ! empty($dados['veiculo_placa']) ? strtoupper(trim($dados['veiculo_placa'])) : null,
            'mot_foto' => $fotoUrl,
            'mot_chave_pix' => ! empty($dados['chave_pix']) ? trim($dados['chave_pix']) : null,
            'mot_ativo' => true,
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Motoboy cadastrado com sucesso!');
    }

    public function updateMotoboy(Request $request, Motoboy $motoboy): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $motoboy->mot_loja_id === (int) $loja->id, 404);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['required', 'string', 'max:30'],
            'documento' => ['nullable', 'string', 'max:30'],
            'veiculo_tipo' => ['required', 'in:moto,bicicleta,carro,a_pe'],
            'veiculo_modelo' => ['nullable', 'string', 'max:80'],
            'veiculo_placa' => ['nullable', 'string', 'max:15'],
            'chave_pix' => ['nullable', 'string', 'max:140'],
            'foto_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ], [
            'foto_upload.mimes' => 'A foto do motoboy deve estar no formato PNG, JPG, JPEG ou WebP.',
            'foto_upload.max' => 'A foto do motoboy deve ter no máximo 3 MB.',
            'foto_upload.uploaded' => 'Falha ao enviar a foto do motoboy. Tente um arquivo menor (até 3 MB).',
        ]);

        $fotoUrl = $motoboy->mot_foto;
        if ($request->hasFile('foto_upload')) {
            $fotoUrl = $this->imageService->armazenarFotoMotoboy($request->file('foto_upload'), $motoboy->mot_foto);
        } elseif ($request->boolean('remover_foto')) {
            $this->imageService->removerSeEnviada($motoboy->mot_foto);
            $fotoUrl = null;
        }

        $motoboy->update([
            'mot_nome' => trim($dados['nome']),
            'mot_telefone' => trim($dados['telefone']),
            'mot_documento' => ! empty($dados['documento']) ? trim($dados['documento']) : null,
            'mot_veiculo_tipo' => $dados['veiculo_tipo'],
            'mot_veiculo_modelo' => ! empty($dados['veiculo_modelo']) ? trim($dados['veiculo_modelo']) : null,
            'mot_veiculo_placa' => ! empty($dados['veiculo_placa']) ? strtoupper(trim($dados['veiculo_placa'])) : null,
            'mot_foto' => $fotoUrl,
            'mot_chave_pix' => ! empty($dados['chave_pix']) ? trim($dados['chave_pix']) : null,
            'mot_ativo' => $request->boolean('ativo'),
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', "Motoboy {$motoboy->mot_nome} atualizado!");
    }

    public function toggleMotoboy(Motoboy $motoboy): RedirectResponse
    {
        $loja = $this->lojaContext->adminLoja();
        abort_unless((int) $motoboy->mot_loja_id === (int) $loja->id, 404);

        $motoboy->mot_ativo = ! $motoboy->mot_ativo;
        $motoboy->save();

        $statusLabel = $motoboy->mot_ativo ? 'Ativo' : 'Pausado';

        return redirect()->route('admin.operacao.index')
            ->with('sucesso', "Motoboy {$motoboy->mot_nome} alterado para {$statusLabel}.");
    }

    public function storeUsuario(Request $request): RedirectResponse
    {
        $lojaAtual = $this->lojaContext->adminLoja();

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'use_tipo' => ['required', Rule::in([User::TIPO_ADMINISTRADOR, User::TIPO_ATENDENTE])],
            'use_loja_id' => ['nullable', 'integer', 'exists:configuracoes_loja,id'],
            'foto_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ], [
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.min' => 'A senha deve ter no mínimo 6 caracteres.',
            'foto_upload.mimes' => 'A foto do usuário deve estar no formato PNG, JPG, JPEG ou WebP.',
            'foto_upload.max' => 'A foto do usuário deve ter no máximo 3 MB.',
        ]);

        $fotoUrl = null;
        if ($request->hasFile('foto_upload')) {
            $fotoUrl = $this->imageService->armazenarFotoUsuario($request->file('foto_upload'));
        }

        // Administrador gerencia todas as lojas (use_loja_id = null); Atendente fica vinculado a uma loja
        $lojaVinculadaId = $dados['use_tipo'] === User::TIPO_ADMINISTRADOR
            ? null
            : (! empty($dados['use_loja_id']) ? (int) $dados['use_loja_id'] : $lojaAtual->id);

        User::create([
            'name' => trim($dados['name']),
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']),
            'use_foto' => $fotoUrl,
            'use_status' => User::STATUS_ATIVO,
            'use_tipo' => $dados['use_tipo'],
            'use_loja_id' => $lojaVinculadaId,
        ]);

        return redirect()->route('admin.operacao.index')->with('sucesso', 'Usuário cadastrado com sucesso!');
    }

    public function updateUsuario(Request $request, User $usuario): RedirectResponse
    {
        $lojaAtual = $this->lojaContext->adminLoja();

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'use_tipo' => ['required', Rule::in([User::TIPO_ADMINISTRADOR, User::TIPO_ATENDENTE])],
            'use_status' => ['required', Rule::in([User::STATUS_ATIVO, User::STATUS_INATIVO])],
            'use_loja_id' => ['nullable', 'integer', 'exists:configuracoes_loja,id'],
            'foto_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ], [
            'email.unique' => 'Já existe outro usuário cadastrado com este e-mail.',
            'password.min' => 'A nova senha deve ter no mínimo 6 caracteres.',
            'foto_upload.mimes' => 'A foto do usuário deve estar no formato PNG, JPG, JPEG ou WebP.',
            'foto_upload.max' => 'A foto do usuário deve ter no máximo 3 MB.',
        ]);

        $logado = $request->user();
        if ($logado && $logado->id === $usuario->id && $dados['use_status'] === User::STATUS_INATIVO) {
            return redirect()->route('admin.operacao.index')
                ->with('erro', 'Você não pode inativar o próprio usuário logado.');
        }

        $deixaDeSerAdminAtivo = $usuario->isAdministrador()
            && $usuario->isAtivo()
            && ($dados['use_tipo'] !== User::TIPO_ADMINISTRADOR || $dados['use_status'] !== User::STATUS_ATIVO);

        if ($deixaDeSerAdminAtivo && ! $this->existeOutroAdministradorAtivo($usuario->id)) {
            return redirect()->route('admin.operacao.index')
                ->with('erro', 'Não é permitido inativar ou rebaixar o último Administrador ativo do sistema.');
        }

        $fotoUrl = $usuario->use_foto;
        if ($request->hasFile('foto_upload')) {
            $fotoUrl = $this->imageService->armazenarFotoUsuario($request->file('foto_upload'), $usuario->use_foto);
        } elseif ($request->boolean('remover_foto')) {
            $this->imageService->removerSeEnviada($usuario->use_foto);
            $fotoUrl = null;
        }

        $lojaVinculadaId = $dados['use_tipo'] === User::TIPO_ADMINISTRADOR
            ? null
            : (! empty($dados['use_loja_id']) ? (int) $dados['use_loja_id'] : ($usuario->use_loja_id ?: $lojaAtual->id));

        $payload = [
            'name' => trim($dados['name']),
            'email' => $dados['email'],
            'use_foto' => $fotoUrl,
            'use_tipo' => $dados['use_tipo'],
            'use_status' => $dados['use_status'],
            'use_loja_id' => $lojaVinculadaId,
        ];

        if (! empty($dados['password'])) {
            $payload['password'] = Hash::make($dados['password']);
        }

        $usuario->update($payload);

        return redirect()->route('admin.operacao.index')->with('sucesso', "Usuário {$usuario->name} atualizado!");
    }

    public function toggleUsuario(Request $request, User $usuario): RedirectResponse
    {
        $logado = $request->user();
        $novoStatus = $usuario->isAtivo() ? User::STATUS_INATIVO : User::STATUS_ATIVO;

        if ($logado && $logado->id === $usuario->id && $novoStatus === User::STATUS_INATIVO) {
            return redirect()->route('admin.operacao.index')
                ->with('erro', 'Você não pode inativar o próprio usuário logado.');
        }

        if (
            $novoStatus === User::STATUS_INATIVO
            && $usuario->isAdministrador()
            && ! $this->existeOutroAdministradorAtivo($usuario->id)
        ) {
            return redirect()->route('admin.operacao.index')
                ->with('erro', 'Não é permitido inativar o último Administrador ativo do sistema.');
        }

        $usuario->use_status = $novoStatus;
        $usuario->save();

        return redirect()->route('admin.operacao.index')
            ->with('sucesso', "Usuário {$usuario->name} alterado para {$novoStatus}.");
    }

    private function existeOutroAdministradorAtivo(int $ignorarUserId): bool
    {
        return User::where('id', '!=', $ignorarUserId)
            ->where('use_tipo', User::TIPO_ADMINISTRADOR)
            ->where('use_status', User::STATUS_ATIVO)
            ->exists();
    }
}

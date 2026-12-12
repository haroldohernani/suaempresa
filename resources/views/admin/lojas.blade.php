@extends('layouts.admin')

@section('title', 'Gestão de Lojas (Multi-Loja)')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0"><i class="bi bi-buildings-fill text-primary me-2"></i>Gestão de Lojas</h1>
            <div class="small text-muted">
                Cadastre e gerencie várias lojas com um único login de <strong>Administrador</strong>. Cada loja tem vitrine (<code>/loja/slug</code>), cardápio, bairros, cupons, motoboys, KDS e relatórios independentes.
            </div>
        </div>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNovaLoja">
            <i class="bi bi-plus-lg me-1"></i>Nova Loja
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" id="buscaLoja" class="form-control" placeholder="Filtrar loja por nome ou endereço (slug)...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select id="filtroStatusLoja" class="form-select form-select-sm">
                        <option value="">Todos os status</option>
                        <option value="ativa">Ativa</option>
                        <option value="pausada">Pausada</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 text-end">
                    <span class="badge bg-light text-dark border" id="contadorLojas">{{ $lojas->count() }} loja(s)</span>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-uppercase">
                    <tr>
                        <th>Loja &amp; Endereço Público</th>
                        <th>Expediente</th>
                        <th>Resumo</th>
                        <th>Status</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lojas as $l)
                        @php
                            $emGerenciamento = $loja->id === $l->id;
                            $urlPublica = $l->url_vitrine;
                        @endphp
                        <tr class="js-loja-row {{ $emGerenciamento ? 'table-primary bg-opacity-10' : '' }}"
                            data-busca="{{ mb_strtolower(trim($l->col_nome_loja . ' ' . ($l->col_slug ?? '') . ' ' . ($l->col_telefone_whatsapp ?? ''))) }}"
                            data-status="{{ $l->col_ativa ? 'ativa' : 'pausada' }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                                         style="width: 44px; height: 44px; padding: 3px;">
                                        <img src="{{ $l->col_logo ?: '/icons/icon.svg' }}" alt="{{ $l->col_nome_loja }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                    </div>
                                    <div>
                                        <div class="fw-bold d-flex flex-wrap align-items-center gap-1">
                                            <span>{{ $l->col_nome_loja }}</span>
                                            @if ($l->col_padrao)
                                                <span class="badge bg-dark">Principal (/)</span>
                                            @endif
                                            @if ($emGerenciamento)
                                                <span class="badge bg-primary">Selecionada</span>
                                            @endif
                                        </div>
                                        <div class="text-muted font-monospace" style="font-size: 0.74rem;">
                                            /loja/{{ $l->col_slug }} • {{ $l->col_telefone_whatsapp }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $l->col_aberta ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                                    <i class="bi {{ $l->col_aberta ? 'bi-shop' : 'bi-lock-fill' }} me-1"></i>
                                    {{ $l->col_aberta ? 'Aberta' : 'Fechada' }}
                                </span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $l->col_horario_funcionamento }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge bg-light text-dark border">{{ $l->produtos_count }} prod.</span>
                                    <span class="badge bg-light text-dark border">{{ $l->pedidos_count }} ped.</span>
                                    <span class="badge bg-light text-dark border">{{ $l->bairros_count }} bairros</span>
                                    <span class="badge bg-light text-dark border">{{ $l->usuarios_count }} atend.</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $l->col_ativa ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $l->col_ativa ? 'Ativa' : 'Pausada' }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('admin.lojas.selecionar') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="loja_id" value="{{ $l->id }}">
                                    <input type="hidden" name="destino" value="kds">
                                    <button type="submit" class="btn btn-sm btn-primary py-0 px-2 fw-semibold" title="Selecionar esta loja e abrir o KDS">
                                        <i class="bi bi-speedometer2 me-1"></i>Gerenciar
                                    </button>
                                </form>
                                @if ($l->col_ativa)
                                    <a href="{{ $urlPublica }}" target="_blank" class="btn btn-sm btn-outline-dark py-0 px-2" title="Abrir vitrine pública desta loja">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('admin.lojas.toggle', $l) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Ativar/Pausar loja">
                                        <i class="bi bi-power"></i>
                                    </button>
                                </form>
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary py-0 px-2 js-editar-loja"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditarLoja"
                                        data-action="{{ route('admin.lojas.update', $l) }}"
                                        data-nome="{{ $l->col_nome_loja }}"
                                        data-slug="{{ $l->col_slug }}"
                                        data-subtitulo="{{ $l->col_subtitulo ?? '' }}"
                                        data-whatsapp="{{ $l->col_telefone_whatsapp }}"
                                        data-endereco="{{ $l->col_endereco_loja ?? '' }}"
                                        data-horario="{{ $l->col_horario_funcionamento }}"
                                        data-prep-min="{{ $l->col_tempo_preparo_min }}"
                                        data-prep-max="{{ $l->col_tempo_preparo_max }}"
                                        data-pedido-minimo="{{ $l->col_pedido_minimo }}"
                                        data-exibir-pedido-minimo="{{ $l->col_exibir_pedido_minimo ? '1' : '0' }}"
                                        data-pix-chave="{{ $l->col_pix_chave }}"
                                        data-pix-titular="{{ $l->col_pix_titular }}"
                                        data-pix-cidade="{{ $l->col_pix_cidade }}"
                                        data-cor="{{ $l->col_cor_primaria ?: '#d9480f' }}"
                                        data-logo="{{ $l->col_logo ?? '' }}"
                                        data-aberta="{{ $l->col_aberta ? '1' : '0' }}"
                                        data-ativa="{{ $l->col_ativa ? '1' : '0' }}"
                                        data-padrao="{{ $l->col_padrao ? '1' : '0' }}"
                                        data-retirada="{{ $l->col_aceita_retirada ? '1' : '0' }}"
                                        data-upsell="{{ $l->col_exibir_upsell ? '1' : '0' }}"
                                        title="Alterar loja">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Nova Loja --}}
    <div class="modal fade" id="modalNovaLoja" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('admin.lojas.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-building-add text-primary me-1"></i>Cadastrar Nova Loja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <label for="novaLojaNome" class="form-label small fw-semibold">Nome da Loja *</label>
                            <input type="text" id="novaLojaNome" name="nome_loja" class="form-control" maxlength="120" required placeholder="Ex: Pizzaria Bella Massa">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="novaLojaSlug" class="form-label small fw-semibold">Endereço da Vitrine (slug)</label>
                            <div class="input-group">
                                <span class="input-group-text small text-muted">/loja/</span>
                                <input type="text" id="novaLojaSlug" name="slug" class="form-control font-monospace" maxlength="100" placeholder="pizzaria-bella-massa">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Logo da Loja (PNG, JPG ou WebP)</label>
                            <input type="file" name="logo_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Subtítulo / Slogan</label>
                            <input type="text" name="subtitulo" class="form-control" maxlength="180" placeholder="Ex: Pizzas artesanais no forno a lenha">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">WhatsApp (com DDI/DDD) *</label>
                            <input type="text" name="telefone_whatsapp" class="form-control" maxlength="30" required placeholder="5592999990000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Horário de Funcionamento *</label>
                            <input type="text" name="horario_funcionamento" class="form-control" maxlength="120" value="Todos os dias • 18:00 às 23:30" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Endereço da Loja</label>
                            <input type="text" name="endereco_loja" class="form-control" maxlength="255">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Prep. Mín (min)</label>
                            <input type="number" name="tempo_preparo_min" class="form-control" value="25" min="5" max="240">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Prep. Máx (min)</label>
                            <input type="number" name="tempo_preparo_max" class="form-control" value="45" min="5" max="240">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Pedido Mínimo (R$)</label>
                            <input type="number" step="0.01" min="0" name="pedido_minimo" class="form-control" value="20.00">
                        </div>
                        <div class="col-12"><hr class="my-1"><div class="small fw-bold text-success"><i class="bi bi-qr-code me-1"></i>Dados do Pix da Nova Loja</div></div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Chave Pix *</label>
                            <input type="text" name="pix_chave" class="form-control" maxlength="140" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Titular *</label>
                            <input type="text" name="pix_titular" class="form-control" maxlength="60" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Cidade *</label>
                            <input type="text" name="pix_cidade" class="form-control" maxlength="40" value="MANAUS" required>
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border d-flex flex-column gap-2 small">
                                <label class="form-check mb-0">
                                    <input type="checkbox" name="copiar_bairros" value="1" class="form-check-input" checked>
                                    <span class="fw-semibold text-primary">Copiar bairros e taxas de entrega da loja selecionada ({{ $loja->col_nome_loja }})</span>
                                </label>
                                <div class="d-flex flex-wrap gap-3">
                                    <label class="form-check mb-0"><input type="checkbox" name="aberta" value="1" class="form-check-input" checked> Loja Aberta</label>
                                    <label class="form-check mb-0"><input type="checkbox" name="aceita_retirada" value="1" class="form-check-input" checked> Aceita Retirada</label>
                                    <label class="form-check mb-0"><input type="checkbox" name="exibir_upsell" value="1" class="form-check-input" checked> Exibir Upsell</label>
                                    <label class="form-check mb-0"><input type="checkbox" name="exibir_pedido_minimo" value="1" class="form-check-input" checked> Exigir Pedido Mínimo</label>
                                    <label class="form-check mb-0"><input type="checkbox" name="padrao" value="1" class="form-check-input"> Definir como Loja Principal (/)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Criar Loja
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Único Reutilizável de Edição de Loja --}}
    <div class="modal fade" id="modalEditarLoja" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" id="formEditarLoja" action="" enctype="multipart/form-data" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-building-gear text-primary me-1"></i>Alterar Loja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Logo da Loja (PNG, JPG ou WebP)</label>
                            <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                <div class="rounded border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden"
                                     style="width: 64px; height: 64px; padding: 4px;">
                                    <img id="editLojaLogoPreview" src="/icons/icon.svg" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" id="editLojaLogoInput" name="logo_upload" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    <label id="editLojaRemoverLogoWrap" class="form-check form-check-inline mt-1 mb-0 small text-danger d-none">
                                        <input type="checkbox" id="editLojaRemoverLogo" name="remover_logo" value="1" class="form-check-input">
                                        <span>Remover logo atual</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="editLojaNome" class="form-label small fw-semibold">Nome da Loja *</label>
                            <input type="text" id="editLojaNome" name="nome_loja" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="editLojaSlug" class="form-label small fw-semibold">Slug da Vitrine *</label>
                            <div class="input-group">
                                <span class="input-group-text small text-muted">/loja/</span>
                                <input type="text" id="editLojaSlug" name="slug" class="form-control font-monospace" maxlength="100" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="editLojaSubtitulo" class="form-label small fw-semibold">Subtítulo / Slogan</label>
                            <input type="text" id="editLojaSubtitulo" name="subtitulo" class="form-control" maxlength="180">
                        </div>
                        <div class="col-md-6">
                            <label for="editLojaWhatsapp" class="form-label small fw-semibold">WhatsApp *</label>
                            <input type="text" id="editLojaWhatsapp" name="telefone_whatsapp" class="form-control" maxlength="30" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editLojaHorario" class="form-label small fw-semibold">Horário de Funcionamento *</label>
                            <input type="text" id="editLojaHorario" name="horario_funcionamento" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-12">
                            <label for="editLojaEndereco" class="form-label small fw-semibold">Endereço da Loja</label>
                            <input type="text" id="editLojaEndereco" name="endereco_loja" class="form-control" maxlength="255">
                        </div>
                        <div class="col-4">
                            <label for="editLojaPrepMin" class="form-label small fw-semibold">Prep. Mín (min)</label>
                            <input type="number" id="editLojaPrepMin" name="tempo_preparo_min" class="form-control" min="5" max="240" required>
                        </div>
                        <div class="col-4">
                            <label for="editLojaPrepMax" class="form-label small fw-semibold">Prep. Máx (min)</label>
                            <input type="number" id="editLojaPrepMax" name="tempo_preparo_max" class="form-control" min="5" max="240" required>
                        </div>
                        <div class="col-4">
                            <label for="editLojaPedidoMin" class="form-label small fw-semibold">Pedido Mínimo (R$)</label>
                            <input type="number" step="0.01" min="0" id="editLojaPedidoMin" name="pedido_minimo" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label for="editLojaPixChave" class="form-label small fw-semibold">Chave Pix *</label>
                            <input type="text" id="editLojaPixChave" name="pix_chave" class="form-control" maxlength="140" required>
                        </div>
                        <div class="col-md-4">
                            <label for="editLojaPixTitular" class="form-label small fw-semibold">Titular Pix *</label>
                            <input type="text" id="editLojaPixTitular" name="pix_titular" class="form-control" maxlength="60" required>
                        </div>
                        <div class="col-md-3">
                            <label for="editLojaPixCidade" class="form-label small fw-semibold">Cidade Pix *</label>
                            <input type="text" id="editLojaPixCidade" name="pix_cidade" class="form-control" maxlength="40" required>
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border d-flex flex-wrap gap-3 small">
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaAtiva" name="ativa" value="1" class="form-check-input"> <strong>Loja Ativa</strong></label>
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaAberta" name="aberta" value="1" class="form-check-input"> Aberta p/ Pedidos</label>
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaRetirada" name="aceita_retirada" value="1" class="form-check-input"> Aceita Retirada</label>
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaUpsell" name="exibir_upsell" value="1" class="form-check-input"> Exibir Upsell</label>
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaExibirMin" name="exibir_pedido_minimo" value="1" class="form-check-input"> Exigir Pedido Mínimo</label>
                                <label class="form-check mb-0"><input type="checkbox" id="editLojaPadrao" name="padrao" value="1" class="form-check-input"> <strong>Loja Principal (/)</strong></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Auto-geração de slug no cadastro de nova loja
            const inpNovaNome = document.getElementById('novaLojaNome');
            const inpNovaSlug = document.getElementById('novaLojaSlug');
            let slugEditadoManual = false;
            inpNovaSlug?.addEventListener('input', () => { slugEditadoManual = true; });
            inpNovaNome?.addEventListener('input', () => {
                if (!inpNovaSlug || slugEditadoManual) return;
                inpNovaSlug.value = inpNovaNome.value
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            });

            // Modal único reutilizável de edição de loja
            const formEdit = document.getElementById('formEditarLoja');
            const imgPreview = document.getElementById('editLojaLogoPreview');
            const inpLogo = document.getElementById('editLojaLogoInput');
            const wrapRemover = document.getElementById('editLojaRemoverLogoWrap');
            const chkRemover = document.getElementById('editLojaRemoverLogo');

            inpLogo?.addEventListener('change', () => {
                const file = inpLogo.files && inpLogo.files[0];
                if (file && imgPreview) {
                    imgPreview.src = URL.createObjectURL(file);
                    if (chkRemover) chkRemover.checked = false;
                }
            });

            document.querySelectorAll('.js-editar-loja').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (formEdit) formEdit.action = btn.dataset.action || '';
                    document.getElementById('editLojaNome').value = btn.dataset.nome || '';
                    document.getElementById('editLojaSlug').value = btn.dataset.slug || '';
                    document.getElementById('editLojaSubtitulo').value = btn.dataset.subtitulo || '';
                    document.getElementById('editLojaWhatsapp').value = btn.dataset.whatsapp || '';
                    document.getElementById('editLojaHorario').value = btn.dataset.horario || '';
                    document.getElementById('editLojaEndereco').value = btn.dataset.endereco || '';
                    document.getElementById('editLojaPrepMin').value = btn.dataset.prepMin || '25';
                    document.getElementById('editLojaPrepMax').value = btn.dataset.prepMax || '45';
                    document.getElementById('editLojaPedidoMin').value = btn.dataset.pedidoMinimo || '0.00';
                    document.getElementById('editLojaPixChave').value = btn.dataset.pixChave || '';
                    document.getElementById('editLojaPixTitular').value = btn.dataset.pixTitular || '';
                    document.getElementById('editLojaPixCidade').value = btn.dataset.pixCidade || '';
                    document.getElementById('editLojaAtiva').checked = btn.dataset.ativa === '1';
                    document.getElementById('editLojaAberta').checked = btn.dataset.aberta === '1';
                    document.getElementById('editLojaRetirada').checked = btn.dataset.retirada === '1';
                    document.getElementById('editLojaUpsell').checked = btn.dataset.upsell === '1';
                    document.getElementById('editLojaExibirMin').checked = btn.dataset.exibirPedidoMinimo === '1';
                    document.getElementById('editLojaPadrao').checked = btn.dataset.padrao === '1';

                    if (inpLogo) inpLogo.value = '';
                    if (chkRemover) chkRemover.checked = false;
                    const logoAtual = btn.dataset.logo || '';
                    if (imgPreview) imgPreview.src = logoAtual || '/icons/icon.svg';
                    wrapRemover?.classList.toggle('d-none', !logoAtual);
                });
            });

            // Busca + Filtro por Status
            const busca = document.getElementById('buscaLoja');
            const filtroStatus = document.getElementById('filtroStatusLoja');
            const contador = document.getElementById('contadorLojas');
            const linhas = Array.from(document.querySelectorAll('.js-loja-row'));

            const filtrar = () => {
                const termo = (busca?.value || '').trim().toLowerCase();
                const status = (filtroStatus?.value || '').trim().toLowerCase();
                let visiveis = 0;

                linhas.forEach((tr) => {
                    const txt = tr.dataset.busca || '';
                    const st = tr.dataset.status || '';
                    const ok = (termo === '' || txt.includes(termo)) && (status === '' || st === status);
                    tr.classList.toggle('d-none', !ok);
                    if (ok) visiveis++;
                });

                if (contador) contador.textContent = `${visiveis} loja(s)`;
            };

            busca?.addEventListener('input', filtrar);
            filtroStatus?.addEventListener('change', filtrar);
        });
    </script>
@endpush

import * as bootstrap from 'bootstrap';
import { apiFetch } from './http';

interface KdsItem {
    quantidade: number;
    produto_nome: string;
    variacao_nome: string | null;
    temperatura: string | null;
    adicionais: { nome: string; preco: number }[];
    observacao: string | null;
    subtotal: number;
}

interface KdsMotoboy {
    id: number;
    nome: string;
    telefone: string;
    foto: string | null;
    veiculo_resumo: string | null;
    veiculo_placa: string | null;
}

interface KdsPedido {
    id: number;
    codigo: string;
    cliente_nome: string;
    cliente_whatsapp: string;
    tipo_entrega: 'delivery' | 'retirada';
    motoboy_id: number | null;
    motoboy_nome_snapshot: string | null;
    motoboy: KdsMotoboy | null;
    endereco_formatado: string;
    endereco_referencia: string | null;
    forma_pagamento: string;
    forma_pagamento_label: string;
    troco_para: number | null;
    status_pagamento: string;
    status_pagamento_label: string;
    status: 'novo' | 'preparo' | 'entrega' | 'concluido' | 'cancelado';
    status_label: string;
    subtotal: number;
    desconto: number;
    cupom_codigo: string | null;
    taxa_entrega: number;
    total: number;
    pix_txid: string | null;
    observacao: string | null;
    confirmou_maioridade: boolean;
    motivo_cancelamento: string | null;
    criado_ha: string;
    horario: string;
    imprimir_url: string;
    rastrear_url: string;
    whatsapp_url: string;
    itens: KdsItem[];
}

interface KdsConfig {
    csrf_token: string;
    poll_url: string;
    status_url_template: string;
    motoboy_url_template?: string;
    simular_pix_url_template: string;
    verificar_pix_url_template?: string;
    usa_asaas_pix?: boolean;
    exibir_simular_pix?: boolean;
    toggle_loja_url: string;
    ultimo_id_inicial: number;
}

declare global {
    interface Window {
        KDS_CONFIG?: KdsConfig;
    }
}

const fmtBRL = (v: number): string =>
    v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

const escapeHtml = (str: string): string =>
    str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

document.addEventListener('DOMContentLoaded', () => {
    const rawCfg = window.KDS_CONFIG;
    if (!rawCfg) return;
    const cfg: KdsConfig = rawCfg;

    const STORAGE_SOM_KEY = 'kds_som_ativo';
    let ultimoIdConhecido = cfg.ultimo_id_inicial || 0;
    let somAtivado = localStorage.getItem(STORAGE_SOM_KEY) !== '0';
    let audioDesbloqueado = false;
    let motoboysAtivos: KdsMotoboy[] = [];
    let pedidoPendenteDespachoId: string | null = null;
    const alertaAudio = new Audio('/sounds/novo-pedido.wav');
    alertaAudio.preload = 'auto';

    const bannerAudioUnlock = document.getElementById('kdsAudioUnlockBanner');
    const btnLiberarAudioAgora = document.getElementById('btnLiberarAudioAgora');
    const btnSom = document.getElementById('btnToggleSom');
    const bannerFeedback = document.getElementById('kdsFeedbackAlerta');
    let feedbackTimer: number | null = null;

    function mostrarFeedbackKds(mensagem: string, tipo: 'success' | 'warning' | 'danger' = 'success'): void {
        if (!bannerFeedback) return;
        const icone =
            tipo === 'success'
                ? 'bi-check-circle-fill'
                : tipo === 'warning'
                ? 'bi-clock-history'
                : 'bi-exclamation-triangle-fill';
        bannerFeedback.className = `alert alert-${tipo} d-flex align-items-center gap-2 shadow-sm py-2 px-3 small`;
        bannerFeedback.innerHTML = `<i class="bi ${icone}"></i><span>${escapeHtml(mensagem)}</span>`;
        if (feedbackTimer) window.clearTimeout(feedbackTimer);
        feedbackTimer = window.setTimeout(() => {
            bannerFeedback.classList.add('d-none');
        }, 7000);
    }

    function atualizarBotaoSom(): void {
        if (!btnSom) return;
        if (somAtivado) {
            btnSom.classList.remove('btn-outline-warning');
            btnSom.classList.add('btn-warning', 'text-dark');
            btnSom.innerHTML = '<i class="bi bi-volume-up-fill me-1"></i>Som Ativo';
        } else {
            btnSom.classList.remove('btn-warning', 'text-dark');
            btnSom.classList.add('btn-outline-warning');
            btnSom.innerHTML = '<i class="bi bi-volume-mute-fill me-1"></i>Ativar Som';
            bannerAudioUnlock?.classList.add('d-none');
        }
    }

    async function tentarDesbloquearAudio(silencioso = true): Promise<boolean> {
        if (!somAtivado) return false;
        try {
            const volumeOriginal = alertaAudio.volume;
            if (silencioso) {
                alertaAudio.muted = true;
                alertaAudio.volume = 0;
            }
            alertaAudio.currentTime = 0;
            await alertaAudio.play();
            if (silencioso) {
                alertaAudio.pause();
                alertaAudio.currentTime = 0;
                alertaAudio.muted = false;
                alertaAudio.volume = volumeOriginal;
            }
            audioDesbloqueado = true;
            bannerAudioUnlock?.classList.add('d-none');
            return true;
        } catch {
            alertaAudio.muted = false;
            alertaAudio.volume = 1;
            if (somAtivado) {
                bannerAudioUnlock?.classList.remove('d-none');
            }
            return false;
        }
    }

    function registrarDesbloqueioNoPrimeiroToque(): void {
        const liberar = async (): Promise<void> => {
            if (!somAtivado || audioDesbloqueado) return;
            await tentarDesbloquearAudio(true);
        };
        document.addEventListener('pointerdown', liberar, { once: true });
        document.addEventListener('keydown', liberar, { once: true });
    }

    atualizarBotaoSom();
    if (somAtivado) {
        tentarDesbloquearAudio(true).then((ok) => {
            if (!ok) registrarDesbloqueioNoPrimeiroToque();
        });
    }

    btnLiberarAudioAgora?.addEventListener('click', async () => {
        const ok = await tentarDesbloquearAudio(false);
        if (!ok) tocarAlertaSonoro();
    });

    const modalDespacharEl = document.getElementById('modalDespacharMotoboy');
    const modalDespacharCodigo = document.getElementById('despacharPedidoCodigo');
    const listaMotoboysDespacho = document.getElementById('listaMotoboysDespacho');
    const btnDespacharSemMotoboy = document.getElementById('btnDespacharSemMotoboy') as HTMLButtonElement | null;

    const getModalDespachar = (): bootstrap.Modal | null =>
        modalDespacharEl ? bootstrap.Modal.getOrCreateInstance(modalDespacharEl) : null;

    btnDespacharSemMotoboy?.addEventListener('click', async () => {
        if (!pedidoPendenteDespachoId) return;
        const id = pedidoPendenteDespachoId;
        pedidoPendenteDespachoId = null;
        getModalDespachar()?.hide();
        await alterarStatus(id, 'entrega');
    });

    function abrirModalDespacharMotoboy(pedidoId: string, codigo: string): void {
        pedidoPendenteDespachoId = pedidoId;
        if (modalDespacharCodigo) modalDespacharCodigo.textContent = `#${codigo}`;

        if (listaMotoboysDespacho) {
            listaMotoboysDespacho.innerHTML = motoboysAtivos
                .map((m) => {
                    const avatar = m.foto
                        ? `<img src="${escapeHtml(m.foto)}" alt="${escapeHtml(m.nome)}" class="rounded-circle object-fit-cover flex-shrink-0 border" style="width:42px;height:42px;">`
                        : `<span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;"><i class="bi bi-bicycle fs-5"></i></span>`;
                    return `
                        <button type="button" class="btn btn-outline-primary text-start d-flex align-items-center gap-3 p-2 js-confirmar-despacho-motoboy" data-motoboy-id="${m.id}">
                            ${avatar}
                            <div class="flex-grow-1">
                                <div class="fw-bold">${escapeHtml(m.nome)}</div>
                                <div class="small text-muted">${escapeHtml(m.veiculo_resumo || m.telefone)}</div>
                            </div>
                            <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                        </button>
                    `;
                })
                .join('');

            listaMotoboysDespacho.querySelectorAll<HTMLButtonElement>('.js-confirmar-despacho-motoboy').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const motoboyId = Number(btn.dataset.motoboyId);
                    if (!pedidoPendenteDespachoId || !motoboyId) return;
                    const id = pedidoPendenteDespachoId;
                    pedidoPendenteDespachoId = null;
                    getModalDespachar()?.hide();
                    await alterarStatus(id, 'entrega', undefined, motoboyId);
                });
            });
        }

        getModalDespachar()?.show();
    }

    function gerarLinkWhatsAppMotoboy(p: KdsPedido, motoboy: KdsMotoboy): string {
        let tel = (motoboy.telefone || '').replace(/\D+/g, '');
        if (tel.length === 10 || tel.length === 11) tel = '55' + tel;
        const linhas = [
            `Entrega *#${p.codigo}*`,
            `Cliente: ${p.cliente_nome} (${p.cliente_whatsapp})`,
            `Endereço: ${p.endereco_formatado}`,
            p.endereco_referencia ? `Ref: ${p.endereco_referencia}` : '',
            `Pagamento: ${p.forma_pagamento_label} (${p.status_pagamento_label}) — ${fmtBRL(p.total)}`,
            p.forma_pagamento === 'dinheiro' && p.troco_para
                ? `Troco p/ ${fmtBRL(p.troco_para)} (levar ${fmtBRL(Math.max(0, p.troco_para - p.total))})`
                : '',
        ].filter(Boolean);
        return `https://wa.me/${tel}?text=${encodeURIComponent(linhas.join('\n'))}`;
    }

    function tocarAlertaSonoro(): void {
        if (!somAtivado) return;
        alertaAudio.currentTime = 0;
        alertaAudio.play().catch(() => {
            // Fallback via Web Audio API se necessário
            try {
                const ctx = new AudioContext();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.frequency.setValueAtTime(1318, ctx.currentTime + 0.18);
                gain.gain.setValueAtTime(0.25, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.45);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.45);
            } catch {
                // ignore
            }
        });
    }

    // Botão para alternar alerta sonoro (já inicia ativado ao logar)
    btnSom?.addEventListener('click', () => {
        somAtivado = !somAtivado;
        localStorage.setItem(STORAGE_SOM_KEY, somAtivado ? '1' : '0');
        atualizarBotaoSom();
        if (somAtivado) {
            audioDesbloqueado = true;
            bannerAudioUnlock?.classList.add('d-none');
            tocarAlertaSonoro();
        }
    });

    // Botão Abrir / Fechar Loja rápido
    const btnLoja = document.getElementById('btnToggleLojaKds') as HTMLButtonElement | null;
    btnLoja?.addEventListener('click', async () => {
        btnLoja.disabled = true;
        try {
            const resp = await apiFetch(
                cfg.toggle_loja_url,
                { method: 'POST' },
                { withCsrf: true, fallbackToken: cfg.csrf_token }
            );
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            const data = await resp.json();
            atualizarBotaoLoja(Boolean(data.aberta));
        } finally {
            btnLoja.disabled = false;
        }
    });

    function atualizarBotaoLoja(aberta: boolean): void {
        if (!btnLoja) return;
        if (aberta) {
            btnLoja.className = 'btn btn-sm btn-success fw-semibold';
            btnLoja.innerHTML = '<i class="bi bi-shop me-1"></i>Loja Aberta';
        } else {
            btnLoja.className = 'btn btn-sm btn-danger fw-semibold';
            btnLoja.innerHTML = '<i class="bi bi-shop-window me-1"></i>Loja Fechada';
        }
    }

    function renderizarCard(p: KdsPedido): string {
        const badgePag =
            p.status_pagamento === 'pago'
                ? '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Pago</span>'
                : p.status_pagamento === 'pendente'
                ? '<span class="badge bg-warning text-dark"><i class="bi bi-qr-code me-1"></i>Aguardando Pix</span>'
                : p.status_pagamento === 'estornado'
                ? '<span class="badge bg-danger">Estornado</span>'
                : '<span class="badge bg-secondary">Na Entrega</span>';

        const itensHtml = p.itens
            .map((i) => {
                const adds = i.adicionais.length
                    ? `<div class="text-success" style="font-size:0.75rem;">+ ${i.adicionais.map((a) => escapeHtml(a.nome)).join(', ')}</div>`
                    : '';
                const obs = i.observacao
                    ? `<div class="text-danger fst-italic" style="font-size:0.75rem;">Obs: ${escapeHtml(i.observacao)}</div>`
                    : '';
                return `
                    <div class="py-1 border-bottom border-light">
                        <div class="d-flex justify-content-between small">
                            <span><strong>${i.quantidade}x</strong> ${escapeHtml(i.produto_nome)}</span>
                            <span class="text-muted">${fmtBRL(i.subtotal)}</span>
                        </div>
                        ${i.variacao_nome ? `<div class="text-muted" style="font-size:0.75rem;">${escapeHtml(i.variacao_nome)}</div>` : ''}
                        ${i.temperatura ? `<span class="badge bg-info-subtle text-info-emphasis" style="font-size:0.68rem;">${escapeHtml(i.temperatura)}</span>` : ''}
                        ${adds}
                        ${obs}
                    </div>
                `;
            })
            .join('');

        let acoesPrimarias = '';
        if (p.status === 'novo') {
            acoesPrimarias = `
                <button class="btn btn-sm btn-primary flex-grow-1 fw-semibold js-kds-status" data-id="${p.id}" data-status="preparo">
                    <i class="bi bi-check2-circle me-1"></i>Aceitar / Preparar
                </button>
                <button class="btn btn-sm btn-outline-danger js-kds-cancelar" data-id="${p.id}" title="Recusar e estornar estoque">
                    <i class="bi bi-x-lg"></i>
                </button>
            `;
        } else if (p.status === 'preparo') {
            const labelProx = p.tipo_entrega === 'retirada' ? 'Pronto p/ Retirada' : 'Despachar Entrega';
            const precisaEscolherMotoboy =
                p.tipo_entrega === 'delivery' && !p.motoboy_id && motoboysAtivos.length > 0;
            acoesPrimarias = `
                <button class="btn btn-sm btn-warning text-dark flex-grow-1 fw-semibold js-kds-status"
                        data-id="${p.id}"
                        data-codigo="${escapeHtml(p.codigo)}"
                        data-status="entrega"
                        data-escolher-motoboy="${precisaEscolherMotoboy ? '1' : '0'}">
                    <i class="bi bi-bicycle me-1"></i>${labelProx}
                </button>
                <button class="btn btn-sm btn-outline-danger js-kds-cancelar" data-id="${p.id}" title="Cancelar e estornar estoque">
                    <i class="bi bi-x-lg"></i>
                </button>
            `;
        } else if (p.status === 'entrega') {
            acoesPrimarias = `
                <button class="btn btn-sm btn-success flex-grow-1 fw-semibold js-kds-status" data-id="${p.id}" data-status="concluido">
                    <i class="bi bi-check-all me-1"></i>Concluir Pedido
                </button>
            `;
        }

        const isPixPendente =
            p.forma_pagamento === 'pix' && p.status_pagamento === 'pendente' && p.status !== 'cancelado';

        const btnVerificarPix =
            isPixPendente && cfg.usa_asaas_pix
                ? `<button class="btn btn-sm btn-outline-primary w-100 mt-2 js-kds-verificar-pix" data-id="${p.id}">
                        <i class="bi bi-arrow-repeat me-1"></i>Verificar Pix
                   </button>`
                : '';

        const btnSimularPix =
            isPixPendente && cfg.exibir_simular_pix !== false
                ? `<button class="btn btn-sm btn-outline-success w-100 mt-2 js-kds-simular-pix" data-id="${p.id}">
                        <i class="bi bi-lightning-charge-fill me-1"></i>Simular Webhook Pix (Aprovar)
                   </button>`
                : '';

        const trocoHtml =
            p.forma_pagamento === 'dinheiro' && p.troco_para
                ? `<div class="small text-warning-emphasis fw-semibold mt-1"><i class="bi bi-cash-coin me-1"></i>Troco p/ ${fmtBRL(p.troco_para)} (levar ${fmtBRL(Math.max(0, p.troco_para - p.total))})</div>`
                : '';

        let motoboyHtml = '';
        if (p.tipo_entrega === 'delivery') {
            const nomeMotoboy = p.motoboy?.nome || p.motoboy_nome_snapshot;
            const podeAlterarMotoboy = p.status === 'preparo' || p.status === 'entrega';

            const resumoMotoboy = nomeMotoboy
                ? `<div class="d-flex align-items-center justify-content-between gap-2 bg-primary-subtle bg-opacity-50 border border-primary-subtle rounded px-2 py-1 mb-1">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            ${
                                p.motoboy?.foto
                                    ? `<img src="${escapeHtml(p.motoboy.foto)}" alt="${escapeHtml(nomeMotoboy)}" class="rounded-circle object-fit-cover flex-shrink-0 border" style="width:28px;height:28px;">`
                                    : `<span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:28px;height:28px;font-size:0.75rem;"><i class="bi bi-bicycle"></i></span>`
                            }
                            <div class="text-truncate" style="font-size:0.78rem;">
                                <div class="fw-semibold text-truncate">${escapeHtml(nomeMotoboy)}</div>
                                ${p.motoboy?.veiculo_resumo ? `<div class="text-muted text-truncate" style="font-size:0.7rem;">${escapeHtml(p.motoboy.veiculo_resumo)}</div>` : ''}
                            </div>
                        </div>
                        ${
                            p.motoboy?.telefone
                                ? `<a href="${gerarLinkWhatsAppMotoboy(p, p.motoboy)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success py-0 px-2 flex-shrink-0" title="Enviar rota ao motoboy via WhatsApp"><i class="bi bi-whatsapp"></i></a>`
                                : ''
                        }
                   </div>`
                : '';

            const selectMotoboy =
                podeAlterarMotoboy && motoboysAtivos.length > 0
                    ? `<select class="form-select form-select-sm js-kds-motoboy" data-id="${p.id}" aria-label="Selecionar motoboy">
                            <option value="">${nomeMotoboy ? 'Remover motoboy...' : 'Vincular motoboy...'}</option>
                            ${motoboysAtivos
                                .map(
                                    (m) =>
                                        `<option value="${m.id}" ${p.motoboy_id === m.id ? 'selected' : ''}>${escapeHtml(m.nome)}${m.veiculo_placa ? ` (${escapeHtml(m.veiculo_placa)})` : ''}</option>`
                                )
                                .join('')}
                       </select>`
                    : '';

            if (resumoMotoboy || selectMotoboy) {
                motoboyHtml = `<div class="mb-2">${resumoMotoboy}${selectMotoboy}</div>`;
            }
        }

        return `
            <div class="card kds-card status-${p.status} mb-3 ${p.status === 'novo' ? 'pulse-new' : ''}">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold fs-6">#${escapeHtml(p.codigo)}</span>
                        <span class="text-muted small"><i class="bi bi-clock me-1"></i>${escapeHtml(p.horario)}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        ${badgePag}
                        <span class="badge bg-light text-dark border">${escapeHtml(p.forma_pagamento_label)}</span>
                        ${p.tipo_entrega === 'retirada' ? '<span class="badge bg-info text-dark">Retirada</span>' : ''}
                        ${p.confirmou_maioridade ? '<span class="badge bg-dark">+18 OK</span>' : ''}
                    </div>
                    <div class="small mb-2">
                        <div class="fw-semibold"><i class="bi bi-person me-1"></i>${escapeHtml(p.cliente_nome)}</div>
                        <div class="text-muted"><i class="bi bi-whatsapp me-1 text-success"></i>${escapeHtml(p.cliente_whatsapp)}</div>
                        <div class="text-muted"><i class="bi bi-geo-alt me-1"></i>${escapeHtml(p.endereco_formatado)}</div>
                        ${p.endereco_referencia ? `<div class="text-muted">Ref: ${escapeHtml(p.endereco_referencia)}</div>` : ''}
                    </div>
                    ${motoboyHtml}
                    <div class="bg-light rounded p-2 mb-2">
                        ${itensHtml}
                    </div>
                    ${p.observacao ? `<div class="alert alert-warning py-1 px-2 small mb-2"><strong>Obs:</strong> ${escapeHtml(p.observacao)}</div>` : ''}
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted">${p.cupom_codigo ? `Cupom ${escapeHtml(p.cupom_codigo)} (-${fmtBRL(p.desconto)})` : 'Total do Pedido'}</span>
                        <span class="fw-bold fs-5 text-primary">${fmtBRL(p.total)}</span>
                    </div>
                    ${trocoHtml}
                    <div class="d-flex gap-2 mt-2">
                        ${acoesPrimarias}
                    </div>
                    ${btnVerificarPix}
                    ${btnSimularPix}
                    <div class="d-flex justify-content-between gap-1 mt-2 pt-2 border-top">
                        <a href="${p.imprimir_url}" target="_blank" class="btn btn-sm btn-light border flex-fill" title="Imprimir comanda térmica 80mm/58mm">
                            <i class="bi bi-printer me-1"></i>Comanda
                        </a>
                        <a href="${p.rastrear_url}" target="_blank" class="btn btn-sm btn-light border flex-fill" title="Ver tela de acompanhamento do cliente">
                            <i class="bi bi-eye me-1"></i>Cliente
                        </a>
                        <a href="${p.whatsapp_url}" target="_blank" class="btn btn-sm btn-light border text-success" title="Abrir WhatsApp">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                    </div>
                </div>
            </div>
        `;
    }

    function renderizarBoard(pedidos: KdsPedido[], contadores: Record<string, number>): void {
        const colunas: ('novo' | 'preparo' | 'entrega' | 'concluido')[] = ['novo', 'preparo', 'entrega', 'concluido'];

        colunas.forEach((status) => {
            const lista = pedidos.filter((p) => p.status === status);
            const container = document.getElementById(`col-${status}`);
            const badge = document.getElementById(`count-${status}`);
            if (badge) badge.textContent = String(contadores[status] ?? lista.length);
            if (container) {
                container.innerHTML = lista.length
                    ? lista.map(renderizarCard).join('')
                    : '<div class="text-center text-muted small py-4">Nenhum pedido nesta etapa</div>';
            }
        });

        const cancelados = pedidos.filter((p) => p.status === 'cancelado');
        const badgeCancel = document.getElementById('count-cancelado');
        if (badgeCancel) badgeCancel.textContent = String(cancelados.length);

        const horaSync = document.getElementById('kdsLastSync');
        if (horaSync) {
            horaSync.textContent = new Date().toLocaleTimeString('pt-BR');
        }

        vincularEventosCards();
    }

    function vincularEventosCards(): void {
        document.querySelectorAll<HTMLButtonElement>('.js-kds-status').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.id!;
                const status = btn.dataset.status!;
                if (status === 'entrega' && btn.dataset.escolherMotoboy === '1') {
                    abrirModalDespacharMotoboy(id, btn.dataset.codigo || id);
                    return;
                }
                btn.disabled = true;
                await alterarStatus(id, status);
            });
        });

        document.querySelectorAll<HTMLSelectElement>('.js-kds-motoboy').forEach((sel) => {
            sel.addEventListener('change', async () => {
                const id = sel.dataset.id!;
                const motoboyId = sel.value ? Number(sel.value) : null;
                sel.disabled = true;
                await atribuirMotoboy(id, motoboyId);
            });
        });

        document.querySelectorAll<HTMLButtonElement>('.js-kds-cancelar').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.id!;
                const motivo = window.prompt('Motivo do cancelamento (o estoque das bebidas será estornado automaticamente):', 'Item indisponível no momento');
                if (motivo === null) return;
                btn.disabled = true;
                await alterarStatus(id, 'cancelado', motivo);
            });
        });

        document.querySelectorAll<HTMLButtonElement>('.js-kds-verificar-pix').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.id!;
                const htmlOriginal = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Verificando Pix...';
                try {
                    const template = cfg.verificar_pix_url_template || '/admin/api/pedidos/__ID__/verificar-pix';
                    const url = template.replace('__ID__', id);
                    const resp = await apiFetch(
                        url,
                        { method: 'POST' },
                        { withCsrf: true, fallbackToken: cfg.csrf_token }
                    );
                    if (resp.status === 401) {
                        window.location.href = '/login';
                        return;
                    }
                    const data = await resp.json().catch(() => ({}));
                    if (data.pago) {
                        mostrarFeedbackKds(data.mensagem || 'Pagamento Pix confirmado no Asaas!', 'success');
                        await buscarPedidos();
                    } else if (resp.ok) {
                        mostrarFeedbackKds(data.mensagem || 'Pagamento ainda não localizado no Asaas.', 'warning');
                        btn.disabled = false;
                        btn.innerHTML = htmlOriginal;
                    } else {
                        mostrarFeedbackKds(data.mensagem || 'Não foi possível consultar o Asaas agora.', 'danger');
                        btn.disabled = false;
                        btn.innerHTML = htmlOriginal;
                    }
                } catch {
                    mostrarFeedbackKds('Erro de conexão ao verificar o Pix no Asaas.', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = htmlOriginal;
                }
            });
        });

        document.querySelectorAll<HTMLButtonElement>('.js-kds-simular-pix').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.id!;
                btn.disabled = true;
                const url = cfg.simular_pix_url_template.replace('__ID__', id);
                const resp = await apiFetch(
                    url,
                    { method: 'POST' },
                    { withCsrf: true, fallbackToken: cfg.csrf_token }
                );
                if (resp.status === 401) {
                    window.location.href = '/login';
                    return;
                }
                await buscarPedidos();
            });
        });
    }

    async function atribuirMotoboy(id: string, motoboyId: number | null): Promise<void> {
        const template = cfg.motoboy_url_template || '/admin/api/pedidos/__ID__/motoboy';
        const url = template.replace('__ID__', id);
        const resp = await apiFetch(
            url,
            {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ motoboy_id: motoboyId }),
            },
            { withCsrf: true, fallbackToken: cfg.csrf_token }
        );
        if (resp.status === 401) {
            window.location.href = '/login';
            return;
        }
        await buscarPedidos();
    }

    async function alterarStatus(id: string, status: string, motivo?: string, motoboyId?: number | null): Promise<void> {
        const url = cfg.status_url_template.replace('__ID__', id);
        const payload: Record<string, unknown> = { status, motivo_cancelamento: motivo ?? null };
        if (motoboyId !== undefined && motoboyId !== null) {
            payload.motoboy_id = motoboyId;
        }
        const resp = await apiFetch(
            url,
            {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            },
            { withCsrf: true, fallbackToken: cfg.csrf_token }
        );
        if (resp.status === 401) {
            window.location.href = '/login';
            return;
        }
        await buscarPedidos();
    }

    async function buscarPedidos(): Promise<void> {
        try {
            const resp = await apiFetch(cfg.poll_url, { method: 'GET' }, { withCsrf: false });
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (!resp.ok) return;
            const data = await resp.json();

            atualizarBotaoLoja(Boolean(data.loja_aberta));
            motoboysAtivos = Array.isArray(data.motoboys_ativos) ? data.motoboys_ativos : [];

            const ultimoId = Number(data.ultimo_id || 0);
            const novosIds: number[] = data.novos_ids || [];
            if (ultimoId > ultimoIdConhecido && novosIds.some((id) => id > ultimoIdConhecido)) {
                tocarAlertaSonoro();
                const banner = document.getElementById('kdsNovoAlerta');
                if (banner) {
                    banner.classList.remove('d-none');
                    setTimeout(() => banner.classList.add('d-none'), 6000);
                }
            }
            if (ultimoId > ultimoIdConhecido) {
                ultimoIdConhecido = ultimoId;
            }

            renderizarBoard(data.pedidos || [], data.contadores || {});
        } catch {
            // tenta no próximo intervalo de 5s
        }
    }

    document.getElementById('btnKdsAtualizar')?.addEventListener('click', buscarPedidos);

    // Primeira carga + polling a cada 5 segundos
    buscarPedidos();
    window.setInterval(buscarPedidos, 5000);
});

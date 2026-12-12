import * as bootstrap from 'bootstrap';
import { apiFetch } from './http';
import { calcularTotaisCarrinho } from './pricing';

interface Variacao {
    id: number;
    nome: string;
    preco: number;
    fator_estoque: number;
}

interface Adicional {
    id: number;
    nome: string;
    preco: number;
}

interface ProdutoCatalogo {
    id: number;
    categoria_id: number;
    nome: string;
    descricao: string | null;
    preco: number;
    imagem_url: string | null;
    controlar_estoque: boolean;
    est_quantidade: number;
    disponivel: boolean;
    exige_maioridade: boolean;
    permite_temperatura: boolean;
    permite_adicionais: boolean;
    destaque_upsell: boolean;
    upsell_ids: number[];
    variacoes: Variacao[];
    adicionais: Adicional[];
}

interface Bairro {
    id: number;
    nome: string;
    taxa_entrega: number;
    tempo_estimado_min: number;
}

interface CartItem {
    uid: string;
    produto_id: number;
    produto_nome: string;
    imagem_url: string | null;
    variacao_id: number | null;
    variacao_nome: string | null;
    fator_estoque: number;
    temperatura: string | null;
    adicionais: Adicional[];
    quantidade: number;
    preco_unitario: number;
    observacao: string;
    exige_maioridade: boolean;
}

interface ClienteSalvo {
    cliente_nome: string;
    cliente_whatsapp: string;
    tipo_entrega: 'delivery' | 'retirada';
    bairro_id: string;
    endereco_rua: string;
    endereco_numero: string;
    endereco_complemento: string;
    endereco_referencia: string;
}

interface LojaBootConfig {
    loja_id: number;
    loja_slug?: string | null;
    aberta: boolean;
    pedido_minimo: number;
    aceita_retirada: boolean;
    exibir_upsell: boolean;
    csrf_token: string;
    url_validar_cupom: string;
    url_criar_pedido: string;
    produtos: ProdutoCatalogo[];
    bairros: Bairro[];
}

declare global {
    interface Window {
        LOJA_CONFIG?: LojaBootConfig;
    }
}

let STORAGE_CART_KEY = 'emporio_cart_v1';
const STORAGE_CLIENTE_KEY = 'emporio_cliente_v1';
const SESSION_AGE_KEY = 'emporio_maioridade_v1';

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
    const rawConfig = window.LOJA_CONFIG;
    if (!rawConfig) return;
    const config: LojaBootConfig = rawConfig;

    // Isola o carrinho no navegador por loja (evita misturar itens entre lojas diferentes)
    STORAGE_CART_KEY = `emporio_cart_v2_loja_${config.loja_id}`;

    const produtosMap = new Map<number, ProdutoCatalogo>(
        config.produtos.map((p) => [p.id, p])
    );
    const bairrosMap = new Map<number, Bairro>(
        config.bairros.map((b) => [b.id, b])
    );

    let cartSincronizadoNoBoot = false;
    let cart: CartItem[] = carregarCarrinho();
    let cupomAplicado: { codigo: string; desconto: number } | null = null;
    let produtoModalAtual: ProdutoCatalogo | null = null;
    let acaoPendenteMaioridade: (() => void) | null = null;
    let categoriaAtiva = 'todas';

    // Bootstrap Modals / Offcanvas (getOrCreateInstance evita conflito com data-bs-toggle)
    const elProdutoModal = document.getElementById('produtoModal');
    const produtoModal = elProdutoModal ? bootstrap.Modal.getOrCreateInstance(elProdutoModal) : null;

    const elMaioridadeModal = document.getElementById('maioridadeModal');
    const maioridadeModal = elMaioridadeModal ? bootstrap.Modal.getOrCreateInstance(elMaioridadeModal) : null;

    const elCartOffcanvas = document.getElementById('cartOffcanvas');
    const cartOffcanvas = elCartOffcanvas
        ? bootstrap.Offcanvas.getOrCreateInstance(elCartOffcanvas, { scroll: true, backdrop: true })
        : null;

    let etapaCarrinhoAtual: 1 | 2 = 1;

    function desativarFocusTrapOffcanvas(): void {
        if (!elCartOffcanvas) return;
        const inst = bootstrap.Offcanvas.getOrCreateInstance(elCartOffcanvas) as
            | (bootstrap.Offcanvas & { _focustrap?: { deactivate: () => void } })
            | null;
        inst?._focustrap?.deactivate();
    }

    function mostrarEtapaCarrinho(etapa: 1 | 2): void {
        etapaCarrinhoAtual = etapa;
        const step1 = document.getElementById('cartStep1');
        const step2 = document.getElementById('cartStep2');
        const pill1 = document.getElementById('stepPill1');
        const pill2 = document.getElementById('stepPill2');

        step1?.classList.toggle('d-none', etapa !== 1);
        step2?.classList.toggle('d-none', etapa !== 2);

        if (pill1 && pill2) {
            pill1.classList.toggle('active', etapa === 1);
            pill1.classList.toggle('done', etapa === 2);
            pill2.classList.toggle('active', etapa === 2);
            pill2.classList.remove('done');
        }

        const body = document.getElementById('cartOffcanvasBody');
        if (body) body.scrollTop = 0;
    }

    // Blindagem para teclado virtual em tablets (iPadOS / Android)
    elCartOffcanvas?.addEventListener('shown.bs.offcanvas', () => {
        desativarFocusTrapOffcanvas();
        if (cart.length === 0) {
            mostrarEtapaCarrinho(1);
        }
    });

    elCartOffcanvas?.addEventListener('focusin', (ev) => {
        desativarFocusTrapOffcanvas();
        const target = ev.target as HTMLElement | null;
        if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
            window.setTimeout(() => {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 260);
        }
    });

    // Ajusta padding inferior do carrinho dinamicamente quando o teclado virtual do tablet sobe
    if (window.visualViewport && elCartOffcanvas) {
        const atualizarTecladoViewport = () => {
            const vv = window.visualViewport;
            if (!vv) return;
            const inset = Math.max(0, window.innerHeight - vv.height - vv.offsetTop);
            elCartOffcanvas.style.setProperty('--keyboard-inset', `${Math.round(inset)}px`);
        };
        window.visualViewport.addEventListener('resize', atualizarTecladoViewport);
        window.visualViewport.addEventListener('scroll', atualizarTecladoViewport);
    }

    document.getElementById('btnIrParaCheckout')?.addEventListener('click', () => {
        const { subtotal } = calcularTotais();
        if (!config.aberta || cart.length === 0 || subtotal < config.pedido_minimo) return;
        mostrarEtapaCarrinho(2);
        desativarFocusTrapOffcanvas();
    });

    document.getElementById('btnVoltarParaCarrinho')?.addEventListener('click', () => {
        mostrarEtapaCarrinho(1);
    });

    document.getElementById('stepPill1')?.addEventListener('click', () => {
        mostrarEtapaCarrinho(1);
    });

    document.getElementById('stepPill2')?.addEventListener('click', () => {
        const { subtotal } = calcularTotais();
        if (!config.aberta || cart.length === 0 || subtotal < config.pedido_minimo) return;
        mostrarEtapaCarrinho(2);
        desativarFocusTrapOffcanvas();
    });

    // -----------------------------------------
    // LocalStorage Helpers (com Auto-Reconciliação contra o Catálogo Atual)
    // -----------------------------------------
    function carregarCarrinho(): CartItem[] {
        try {
            const raw = localStorage.getItem(STORAGE_CART_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw) as CartItem[];
            if (!Array.isArray(parsed)) return [];

            const reconciliados: CartItem[] = [];
            let houveAlteracao = false;

            for (const item of parsed) {
                const prod = produtosMap.get(item.produto_id);
                if (!prod || !prod.disponivel) {
                    houveAlteracao = true;
                    continue;
                }

                // Reconcilia variação/pack por ID ou fallback por nome (auto-cura de IDs obsoletos)
                let variacao: Variacao | null = null;
                if (prod.variacoes.length > 0) {
                    if (item.variacao_id !== null) {
                        variacao = prod.variacoes.find((v) => v.id === item.variacao_id) || null;
                    }
                    if (!variacao && item.variacao_nome) {
                        const alvo = item.variacao_nome.trim().toLowerCase();
                        variacao = prod.variacoes.find((v) => v.nome.trim().toLowerCase() === alvo) || null;
                        if (variacao) houveAlteracao = true;
                    }
                    if (!variacao) {
                        houveAlteracao = true;
                        continue;
                    }
                } else if (item.variacao_id !== null) {
                    houveAlteracao = true;
                }

                // Reconcilia adicionais ativos e preços atuais
                const adicionaisValidos: Adicional[] = [];
                if (prod.permite_adicionais && Array.isArray(item.adicionais)) {
                    for (const addAntigo of item.adicionais) {
                        const addAtual =
                            prod.adicionais.find((a) => a.id === addAntigo.id) ||
                            prod.adicionais.find((a) => a.nome.trim().toLowerCase() === (addAntigo.nome || '').trim().toLowerCase());
                        if (addAtual) {
                            if (addAtual.id !== addAntigo.id || addAtual.preco !== addAntigo.preco) {
                                houveAlteracao = true;
                            }
                            adicionaisValidos.push(addAtual);
                        } else {
                            houveAlteracao = true;
                        }
                    }
                } else if (Array.isArray(item.adicionais) && item.adicionais.length > 0) {
                    houveAlteracao = true;
                }

                const precoBase = variacao ? variacao.preco : prod.preco;
                const fator = variacao ? variacao.fator_estoque : 1;
                const precoUnit = Number((precoBase + adicionaisValidos.reduce((s, a) => s + a.preco, 0)).toFixed(2));

                if (
                    precoUnit !== item.preco_unitario ||
                    fator !== item.fator_estoque ||
                    prod.nome !== item.produto_nome
                ) {
                    houveAlteracao = true;
                }

                const obs = item.observacao || '';
                const uid = [
                    prod.id,
                    variacao?.id ?? '0',
                    item.temperatura ?? '',
                    adicionaisValidos.map((a) => a.id).sort().join(','),
                    obs.toLowerCase(),
                ].join('|');

                reconciliados.push({
                    uid,
                    produto_id: prod.id,
                    produto_nome: prod.nome,
                    imagem_url: prod.imagem_url,
                    variacao_id: variacao?.id ?? null,
                    variacao_nome: variacao?.nome ?? null,
                    fator_estoque: fator,
                    temperatura: prod.permite_temperatura ? (item.temperatura || 'Gelada') : null,
                    adicionais: adicionaisValidos,
                    quantidade: Math.max(1, item.quantidade || 1),
                    preco_unitario: precoUnit,
                    observacao: obs,
                    exige_maioridade: prod.exige_maioridade,
                });
            }

            if (houveAlteracao) {
                localStorage.setItem(STORAGE_CART_KEY, JSON.stringify(reconciliados));
                cartSincronizadoNoBoot = true;
            }

            return reconciliados;
        } catch {
            return [];
        }
    }

    function salvarCarrinho(): void {
        localStorage.setItem(STORAGE_CART_KEY, JSON.stringify(cart));
    }

    function maioridadeConfirmada(): boolean {
        return sessionStorage.getItem(SESSION_AGE_KEY) === '1';
    }

    function exigirMaioridadeSeNecessario(produto: ProdutoCatalogo, onOk: () => void): void {
        if (!produto.exige_maioridade || maioridadeConfirmada()) {
            onOk();
            return;
        }
        acaoPendenteMaioridade = onOk;
        maioridadeModal?.show();
    }

    document.getElementById('btnConfirmarMaioridade')?.addEventListener('click', () => {
        sessionStorage.setItem(SESSION_AGE_KEY, '1');
        maioridadeModal?.hide();
        if (acaoPendenteMaioridade) {
            const fn = acaoPendenteMaioridade;
            acaoPendenteMaioridade = null;
            fn();
        }
    });

    // -----------------------------------------
    // Filtro por Categoria e Busca Instantânea
    // -----------------------------------------
    const inputBusca = document.getElementById('buscaProduto') as HTMLInputElement | null;
    const btnLimparBusca = document.getElementById('btnLimparBusca');

    function aplicarFiltros(): void {
        const termo = (inputBusca?.value || '').trim().toLowerCase();
        const secoes = document.querySelectorAll<HTMLElement>('.categoria-section');
        let totalVisiveis = 0;

        secoes.forEach((sec) => {
            const catId = sec.dataset.categoriaId || '';
            const catCombina = categoriaAtiva === 'todas' || categoriaAtiva === catId;
            const cards = sec.querySelectorAll<HTMLElement>('.produto-col');
            let visiveisNaSecao = 0;

            cards.forEach((card) => {
                const texto = (card.dataset.searchText || '').toLowerCase();
                const mostrar = catCombina && (termo === '' || texto.includes(termo));
                card.classList.toggle('d-none', !mostrar);
                if (mostrar) visiveisNaSecao++;
            });

            sec.classList.toggle('d-none', visiveisNaSecao === 0);
            totalVisiveis += visiveisNaSecao;
        });

        document.getElementById('semResultadosBusca')?.classList.toggle('d-none', totalVisiveis > 0);
        btnLimparBusca?.classList.toggle('d-none', termo === '');
    }

    inputBusca?.addEventListener('input', aplicarFiltros);
    btnLimparBusca?.addEventListener('click', () => {
        if (inputBusca) inputBusca.value = '';
        aplicarFiltros();
    });

    document.querySelectorAll<HTMLButtonElement>('.category-pill').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.category-pill').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            categoriaAtiva = btn.dataset.categoria || 'todas';
            aplicarFiltros();
        });
    });

    // -----------------------------------------
    // Estoque usado atualmente no carrinho
    // -----------------------------------------
    function unidadesNoCarrinho(produtoId: number): number {
        return cart
            .filter((i) => i.produto_id === produtoId)
            .reduce((acc, i) => acc + i.quantidade * i.fator_estoque, 0);
    }

    // -----------------------------------------
    // Modal de Customização do Produto
    // -----------------------------------------
    function abrirModalProduto(produtoId: number): void {
        const produto = produtosMap.get(produtoId);
        if (!produto || !produto.disponivel) return;

        exigirMaioridadeSeNecessario(produto, () => {
            produtoModalAtual = produto;
            renderizarModalProduto(produto);
            produtoModal?.show();
        });
    }

    function renderizarModalProduto(p: ProdutoCatalogo): void {
        const imgEl = document.getElementById('modalProdutoImg') as HTMLImageElement;
        const tituloEl = document.getElementById('modalProdutoNome')!;
        const descEl = document.getElementById('modalProdutoDesc')!;
        const badgesEl = document.getElementById('modalProdutoBadges')!;
        const variacoesWrap = document.getElementById('modalVariacoesWrap')!;
        const variacoesList = document.getElementById('modalVariacoesList')!;
        const tempWrap = document.getElementById('modalTemperaturaWrap')!;
        const adicionaisWrap = document.getElementById('modalAdicionaisWrap')!;
        const adicionaisList = document.getElementById('modalAdicionaisList')!;
        const obsInput = document.getElementById('modalProdutoObs') as HTMLInputElement;
        const qtdInput = document.getElementById('modalProdutoQtd') as HTMLInputElement;

        const imgUrl = p.imagem_url || '/images/produtos/smash.svg';
        imgEl.src = imgUrl;
        imgEl.alt = p.nome;
        imgEl.classList.toggle('is-svg-banner', imgUrl.toLowerCase().endsWith('.svg'));
        tituloEl.textContent = p.nome;
        descEl.textContent = p.descricao || '';
        obsInput.value = '';
        qtdInput.value = '1';

        const badges: string[] = [];
        if (p.exige_maioridade) {
            badges.push('<span class="badge bg-dark"><i class="bi bi-shield-exclamation me-1"></i>+18</span>');
        }
        if (p.controlar_estoque) {
            const restante = Math.max(0, p.est_quantidade - unidadesNoCarrinho(p.id));
            badges.push(`<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-box-seam me-1"></i>Estoque disponível: ${restante} un.</span>`);
        }
        badgesEl.innerHTML = badges.join(' ');

        // Variações / Packs
        if (p.variacoes.length > 0) {
            variacoesWrap.classList.remove('d-none');
            const restante = Math.max(0, p.est_quantidade - unidadesNoCarrinho(p.id));
            let firstCheckedDone = false;

            variacoesList.innerHTML = p.variacoes
                .map((v) => {
                    const bloqueada = p.controlar_estoque && v.fator_estoque > restante;
                    const checked = !bloqueada && !firstCheckedDone;
                    if (checked) firstCheckedDone = true;
                    return `
                        <label class="list-group-item d-flex justify-content-between align-items-center ${bloqueada ? 'bg-light text-muted' : 'cursor-pointer'}">
                            <div class="d-flex align-items-center gap-2">
                                <input class="form-check-input mt-0 modal-variacao-radio" type="radio"
                                    name="modal_variacao" value="${v.id}"
                                    data-preco="${v.preco}" data-fator="${v.fator_estoque}"
                                    ${checked ? 'checked' : ''} ${bloqueada ? 'disabled' : ''}>
                                <div>
                                    <div class="fw-semibold">${escapeHtml(v.nome)}</div>
                                    ${v.fator_estoque > 1 ? `<small class="text-muted">Consome ${v.fator_estoque} un. do estoque</small>` : ''}
                                    ${bloqueada ? '<small class="text-danger d-block">Estoque insuficiente para este pack</small>' : ''}
                                </div>
                            </div>
                            <span class="fw-bold text-primary">${fmtBRL(v.preco)}</span>
                        </label>
                    `;
                })
                .join('');
        } else {
            variacoesWrap.classList.add('d-none');
            variacoesList.innerHTML = '';
        }

        // Temperatura
        tempWrap.classList.toggle('d-none', !p.permite_temperatura);
        const radioGelada = document.getElementById('tempGelada') as HTMLInputElement | null;
        if (radioGelada) radioGelada.checked = true;

        // Adicionais pagos
        if (p.permite_adicionais && p.adicionais.length > 0) {
            adicionaisWrap.classList.remove('d-none');
            adicionaisList.innerHTML = p.adicionais
                .map(
                    (a) => `
                    <label class="list-group-item d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <input class="form-check-input mt-0 modal-adicional-check" type="checkbox"
                                value="${a.id}" data-preco="${a.preco}" data-nome="${escapeHtml(a.nome)}">
                            <span>${escapeHtml(a.nome)}</span>
                        </div>
                        <span class="text-success fw-semibold">+ ${fmtBRL(a.preco)}</span>
                    </label>
                `
                )
                .join('');
        } else {
            adicionaisWrap.classList.add('d-none');
            adicionaisList.innerHTML = '';
        }

        atualizarPrecoModal();
    }

    function atualizarPrecoModal(): void {
        if (!produtoModalAtual) return;
        const p = produtoModalAtual;

        let precoBase = p.preco;
        let fator = 1;
        const varSelecionada = document.querySelector<HTMLInputElement>('.modal-variacao-radio:checked');
        if (varSelecionada) {
            precoBase = parseFloat(varSelecionada.dataset.preco || '0');
            fator = parseInt(varSelecionada.dataset.fator || '1', 10);
        }

        let somaAdicionais = 0;
        document.querySelectorAll<HTMLInputElement>('.modal-adicional-check:checked').forEach((chk) => {
            somaAdicionais += parseFloat(chk.dataset.preco || '0');
        });

        const qtdInput = document.getElementById('modalProdutoQtd') as HTMLInputElement;
        let qtd = Math.max(1, parseInt(qtdInput.value || '1', 10));

        const erroEstoque = document.getElementById('modalErroEstoque')!;
        const btnAdd = document.getElementById('btnModalAdicionarCarrinho') as HTMLButtonElement;

        if (p.controlar_estoque) {
            const restante = Math.max(0, p.est_quantidade - unidadesNoCarrinho(p.id));
            const maxPermitido = Math.floor(restante / fator);
            if (maxPermitido <= 0) {
                erroEstoque.textContent = 'Estoque esgotado (considerando itens já no seu carrinho).';
                erroEstoque.classList.remove('d-none');
                btnAdd.disabled = true;
            } else if (qtd > maxPermitido) {
                qtd = maxPermitido;
                qtdInput.value = String(qtd);
                erroEstoque.textContent = `Máximo disponível agora: ${maxPermitido} unidade(s) desta opção.`;
                erroEstoque.classList.remove('d-none');
                btnAdd.disabled = !config.aberta;
            } else {
                erroEstoque.classList.add('d-none');
                btnAdd.disabled = !config.aberta;
            }
        } else {
            erroEstoque.classList.add('d-none');
            btnAdd.disabled = !config.aberta;
        }

        const total = (precoBase + somaAdicionais) * qtd;
        const precoBtn = document.getElementById('modalBtnPreco')!;
        precoBtn.textContent = fmtBRL(total);
    }

    elProdutoModal?.addEventListener('change', (ev) => {
        const target = ev.target as HTMLElement;
        if (
            target.classList.contains('modal-variacao-radio') ||
            target.classList.contains('modal-adicional-check')
        ) {
            atualizarPrecoModal();
        }
    });

    document.getElementById('btnModalQtdMenos')?.addEventListener('click', () => {
        const inp = document.getElementById('modalProdutoQtd') as HTMLInputElement;
        inp.value = String(Math.max(1, parseInt(inp.value || '1', 10) - 1));
        atualizarPrecoModal();
    });

    document.getElementById('btnModalQtdMais')?.addEventListener('click', () => {
        const inp = document.getElementById('modalProdutoQtd') as HTMLInputElement;
        inp.value = String(Math.min(99, parseInt(inp.value || '1', 10) + 1));
        atualizarPrecoModal();
    });

    document.getElementById('btnModalAdicionarCarrinho')?.addEventListener('click', () => {
        if (!produtoModalAtual || !config.aberta) return;
        const p = produtoModalAtual;

        let variacao: Variacao | null = null;
        const varRadio = document.querySelector<HTMLInputElement>('.modal-variacao-radio:checked');
        if (varRadio) {
            const vid = parseInt(varRadio.value, 10);
            variacao = p.variacoes.find((v) => v.id === vid) || null;
        }

        const temperatura = p.permite_temperatura
            ? document.querySelector<HTMLInputElement>('input[name="modal_temperatura"]:checked')?.value || 'Gelada'
            : null;

        const adicionais: Adicional[] = [];
        document.querySelectorAll<HTMLInputElement>('.modal-adicional-check:checked').forEach((chk) => {
            const aid = parseInt(chk.value, 10);
            const found = p.adicionais.find((a) => a.id === aid);
            if (found) adicionais.push(found);
        });

        const qtd = Math.max(1, parseInt((document.getElementById('modalProdutoQtd') as HTMLInputElement).value || '1', 10));
        const obs = ((document.getElementById('modalProdutoObs') as HTMLInputElement).value || '').trim();

        const precoBase = variacao ? variacao.preco : p.preco;
        const fator = variacao ? variacao.fator_estoque : 1;
        const precoUnit = precoBase + adicionais.reduce((s, a) => s + a.preco, 0);

        const keyParts = [
            p.id,
            variacao?.id ?? '0',
            temperatura ?? '',
            adicionais.map((a) => a.id).sort().join(','),
            obs.toLowerCase(),
        ];
        const uid = keyParts.join('|');

        const existente = cart.find((i) => i.uid === uid);
        if (existente) {
            existente.quantidade += qtd;
        } else {
            cart.push({
                uid,
                produto_id: p.id,
                produto_nome: p.nome,
                imagem_url: p.imagem_url,
                variacao_id: variacao?.id ?? null,
                variacao_nome: variacao?.nome ?? null,
                fator_estoque: fator,
                temperatura,
                adicionais,
                quantidade: qtd,
                preco_unitario: precoUnit,
                observacao: obs,
                exige_maioridade: p.exige_maioridade,
            });
        }

        salvarCarrinho();
        cupomAplicado = null;
        renderizarCarrinho();
        produtoModal?.hide();
        mostrarToast(`"${p.nome}" adicionado ao carrinho!`);
    });

    // Clique nos cards do catálogo
    document.querySelectorAll<HTMLElement>('.js-open-produto').forEach((el) => {
        el.addEventListener('click', () => {
            const id = parseInt(el.dataset.produtoId || '0', 10);
            if (id) abrirModalProduto(id);
        });
    });

    // -----------------------------------------
    // Renderização do Carrinho Inteligente & Checkout
    // -----------------------------------------
    function limparEstadoCupom(): void {
        cupomAplicado = null;
        const inputCupom = document.getElementById('inputCupom') as HTMLInputElement | null;
        const msgCupom = document.getElementById('cupomFeedback');
        if (inputCupom) inputCupom.value = '';
        if (msgCupom) {
            msgCupom.textContent = '';
            msgCupom.className = 'small mt-1';
        }
    }

    function calcularTotais(): { subtotal: number; desconto: number; taxa: number; total: number } {
        const tipoEntrega = (document.querySelector<HTMLInputElement>('input[name="tipo_entrega"]:checked')?.value || 'delivery') as 'delivery' | 'retirada';
        let taxaBairro = 0;
        if (tipoEntrega === 'delivery') {
            const bairroSel = document.getElementById('checkoutBairro') as HTMLSelectElement | null;
            const bid = parseInt(bairroSel?.value || '0', 10);
            taxaBairro = bairrosMap.get(bid)?.taxa_entrega ?? 0;
        }

        const resumo = calcularTotaisCarrinho({
            itens: cart,
            tipoEntrega,
            taxaBairro,
            descontoCupom: cupomAplicado?.desconto ?? 0,
        });

        return {
            subtotal: resumo.subtotal,
            desconto: resumo.desconto,
            taxa: resumo.taxa,
            total: resumo.total,
        };
    }

    function renderizarCarrinho(): void {
        const totalItens = cart.reduce((acc, i) => acc + i.quantidade, 0);
        if (totalItens === 0 && cupomAplicado) {
            limparEstadoCupom();
        }
        const { subtotal, desconto, taxa, total } = calcularTotais();

        // Badges no topo e barra flutuante mobile
        document.querySelectorAll('.js-cart-count').forEach((el) => (el.textContent = String(totalItens)));
        document.querySelectorAll('.js-cart-total').forEach((el) => (el.textContent = fmtBRL(total)));

        const mobileBar = document.getElementById('mobileCartBar');
        mobileBar?.classList.toggle('d-none', totalItens === 0);

        const emptyState = document.getElementById('cartEmptyState');
        const filledState = document.getElementById('cartFilledState');
        emptyState?.classList.toggle('d-none', totalItens > 0);
        filledState?.classList.toggle('d-none', totalItens === 0);

        const listaEl = document.getElementById('cartItemsList');
        if (listaEl) {
            listaEl.innerHTML = cart
                .map(
                    (item, idx) => `
                    <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom">
                        <div class="flex-grow-1">
                            <div class="fw-semibold small">
                                ${escapeHtml(item.produto_nome)}
                                ${item.exige_maioridade ? '<span class="badge bg-dark ms-1">+18</span>' : ''}
                            </div>
                            ${item.variacao_nome ? `<div class="text-muted" style="font-size:0.78rem;">${escapeHtml(item.variacao_nome)}</div>` : ''}
                            ${item.temperatura ? `<span class="badge bg-primary-subtle text-primary-emphasis" style="font-size:0.7rem;"><i class="bi bi-thermometer-snow me-1"></i>${escapeHtml(item.temperatura)}</span>` : ''}
                            ${
                                item.adicionais.length > 0
                                    ? `<div class="text-success" style="font-size:0.75rem;">+ ${item.adicionais.map((a) => escapeHtml(a.nome)).join(', ')}</div>`
                                    : ''
                            }
                            ${item.observacao ? `<div class="text-muted fst-italic" style="font-size:0.75rem;">Obs: ${escapeHtml(item.observacao)}</div>` : ''}
                            <div class="fw-bold text-primary small mt-1">${fmtBRL(item.preco_unitario * item.quantidade)}</div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 js-cart-dec" data-idx="${idx}">-</button>
                            <span class="fw-bold px-1 small">${item.quantidade}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 js-cart-inc" data-idx="${idx}">+</button>
                            <button type="button" class="btn btn-sm btn-outline-danger px-2 py-0 ms-1 js-cart-rm" data-idx="${idx}" title="Remover">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                `
                )
                .join('');

            listaEl.querySelectorAll<HTMLButtonElement>('.js-cart-dec').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.idx || '0', 10);
                    if (cart[idx].quantidade > 1) {
                        cart[idx].quantidade -= 1;
                    } else {
                        cart.splice(idx, 1);
                    }
                    cupomAplicado = null;
                    salvarCarrinho();
                    renderizarCarrinho();
                });
            });

            listaEl.querySelectorAll<HTMLButtonElement>('.js-cart-inc').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.idx || '0', 10);
                    const item = cart[idx];
                    const prod = produtosMap.get(item.produto_id);
                    if (prod && prod.controlar_estoque) {
                        const usadas = unidadesNoCarrinho(prod.id);
                        if (usadas + item.fator_estoque > prod.est_quantidade) {
                            mostrarToast(`Estoque máximo de ${prod.nome} atingido.`, 'warning');
                            return;
                        }
                    }
                    item.quantidade += 1;
                    cupomAplicado = null;
                    salvarCarrinho();
                    renderizarCarrinho();
                });
            });

            listaEl.querySelectorAll<HTMLButtonElement>('.js-cart-rm').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.idx || '0', 10);
                    cart.splice(idx, 1);
                    cupomAplicado = null;
                    salvarCarrinho();
                    renderizarCarrinho();
                });
            });
        }

        // Upsell exclusivamente contextual por produto ("Aproveite e leve também") com interruptor global
        const idsNoCarrinho = new Set(cart.map((i) => i.produto_id));
        const upsellWrap = document.getElementById('cartUpsellWrap');
        const upsellList = document.getElementById('cartUpsellList');

        let sugestoes: ProdutoCatalogo[] = [];
        if (config.exibir_upsell && cart.length > 0) {
            const idsContextuais: number[] = [];

            for (const item of cart) {
                const prod = produtosMap.get(item.produto_id);
                if (prod && Array.isArray(prod.upsell_ids) && prod.upsell_ids.length > 0) {
                    for (const sugId of prod.upsell_ids) {
                        if (!idsNoCarrinho.has(sugId) && !idsContextuais.includes(sugId)) {
                            idsContextuais.push(sugId);
                        }
                    }
                }
            }

            sugestoes = idsContextuais
                .map((id) => produtosMap.get(id))
                .filter((p): p is ProdutoCatalogo => Boolean(p && p.disponivel));
        }
        if (upsellWrap && upsellList) {
            upsellWrap.classList.toggle('d-none', sugestoes.length === 0);
            upsellList.innerHTML = sugestoes
                .slice(0, 4)
                .map((p) => {
                    const precoMin = p.variacoes.length > 0 ? p.variacoes[0].preco : p.preco;
                    return `
                        <div class="upsell-card p-2 d-flex flex-column justify-content-between">
                            <div class="fw-semibold small text-truncate" title="${escapeHtml(p.nome)}">${escapeHtml(p.nome)}</div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fw-bold text-primary small">${fmtBRL(precoMin)}</span>
                                <button type="button" class="btn btn-sm btn-primary py-0 px-2 js-upsell-add" data-id="${p.id}">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                            </div>
                        </div>
                    `;
                })
                .join('');

            upsellList.querySelectorAll<HTMLButtonElement>('.js-upsell-add').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const pid = parseInt(btn.dataset.id || '0', 10);
                    const p = produtosMap.get(pid);
                    if (!p) return;
                    if (p.variacoes.length > 0 || p.permite_temperatura || p.permite_adicionais) {
                        cartOffcanvas?.hide();
                        abrirModalProduto(p.id);
                    } else {
                        cart.push({
                            uid: `${p.id}|0|||`,
                            produto_id: p.id,
                            produto_nome: p.nome,
                            imagem_url: p.imagem_url,
                            variacao_id: null,
                            variacao_nome: null,
                            fator_estoque: 1,
                            temperatura: null,
                            adicionais: [],
                            quantidade: 1,
                            preco_unitario: p.preco,
                            observacao: '',
                            exige_maioridade: p.exige_maioridade,
                        });
                        salvarCarrinho();
                        renderizarCarrinho();
                    }
                });
            });
        }

        // Resumo financeiro (Etapa 1 e Etapa 2)
        document.getElementById('resumoSubtotal')!.textContent = fmtBRL(subtotal);
        document.getElementById('resumoTaxa')!.textContent = fmtBRL(taxa);
        document.getElementById('resumoTotal')!.textContent = fmtBRL(total);

        const subStep1 = document.getElementById('resumoSubtotalStep1');
        if (subStep1) subStep1.textContent = fmtBRL(subtotal);

        const rowDesc = document.getElementById('rowResumoDesconto')!;
        const rowDesc1 = document.getElementById('rowResumoDescontoStep1');
        if (desconto > 0 && cupomAplicado) {
            rowDesc.classList.remove('d-none');
            document.getElementById('resumoCupomLabel')!.textContent = cupomAplicado.codigo;
            document.getElementById('resumoDesconto')!.textContent = `- ${fmtBRL(desconto)}`;
            if (rowDesc1) {
                rowDesc1.classList.remove('d-none');
                const lbl1 = document.getElementById('resumoCupomLabelStep1');
                const val1 = document.getElementById('resumoDescontoStep1');
                if (lbl1) lbl1.textContent = cupomAplicado.codigo;
                if (val1) val1.textContent = `- ${fmtBRL(desconto)}`;
            }
        } else {
            rowDesc.classList.add('d-none');
            rowDesc1?.classList.add('d-none');
        }

        // Alerta de maioridade no checkout
        const temAlcool = cart.some((i) => i.exige_maioridade);
        const boxMaioridade = document.getElementById('checkoutMaioridadeBox');
        const chkMaioridade = document.getElementById('checkoutConfirmouMaioridade') as HTMLInputElement | null;
        boxMaioridade?.classList.toggle('d-none', !temAlcool);
        if (temAlcool && chkMaioridade && maioridadeConfirmada()) {
            chkMaioridade.checked = true;
        }

        // Alerta de pedido mínimo (Etapa 1 e Etapa 2) + botão Continuar
        const alertaMin = document.getElementById('alertaPedidoMinimo')!;
        const alertaMin1 = document.getElementById('alertaPedidoMinimoStep1');
        const btnContinuar = document.getElementById('btnIrParaCheckout') as HTMLButtonElement | null;
        const abaixoMinimo = subtotal > 0 && subtotal < config.pedido_minimo;

        if (abaixoMinimo) {
            const txtMin = `Faltam ${fmtBRL(config.pedido_minimo - subtotal)} para atingir o pedido mínimo de ${fmtBRL(config.pedido_minimo)}.`;
            alertaMin.classList.remove('d-none');
            alertaMin.textContent = txtMin;
            if (alertaMin1) {
                alertaMin1.classList.remove('d-none');
                alertaMin1.textContent = txtMin;
            }
        } else {
            alertaMin.classList.add('d-none');
            alertaMin1?.classList.add('d-none');
        }

        if (btnContinuar) {
            btnContinuar.disabled = !config.aberta || totalItens === 0 || abaixoMinimo;
        }

        if (totalItens === 0 && etapaCarrinhoAtual !== 1) {
            mostrarEtapaCarrinho(1);
        }

        validarTrocoEBotaoEnviar();
    }

    // -----------------------------------------
    // Cupom de Desconto
    // -----------------------------------------
    document.getElementById('btnAplicarCupom')?.addEventListener('click', async () => {
        const input = document.getElementById('inputCupom') as HTMLInputElement;
        const msg = document.getElementById('cupomFeedback')!;
        const codigo = input.value.trim().toUpperCase();
        if (!codigo) return;

        const { subtotal } = calcularTotais();
        msg.className = 'small mt-1 text-muted';
        msg.textContent = 'Validando cupom...';

        try {
            const resp = await apiFetch(
                config.url_validar_cupom,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ loja_id: config.loja_id, codigo, subtotal }),
                },
                { withCsrf: false }
            );
            const data = await resp.json();
            if (!resp.ok || !data.valido) {
                cupomAplicado = null;
                msg.className = 'small mt-1 text-danger';
                msg.textContent = data.mensagem || 'Cupom inválido.';
            } else {
                cupomAplicado = { codigo: data.codigo, desconto: Number(data.desconto) };
                msg.className = 'small mt-1 text-success fw-semibold';
                msg.textContent = `Cupom ${data.codigo} aplicado (-${fmtBRL(Number(data.desconto))})!`;
            }
            renderizarCarrinho();
        } catch {
            msg.className = 'small mt-1 text-danger';
            msg.textContent = 'Erro ao validar cupom.';
        }
    });

    // -----------------------------------------
    // Entrega vs Retirada e Validação de Troco
    // -----------------------------------------
    function atualizarCamposEntrega(): void {
        const tipo = document.querySelector<HTMLInputElement>('input[name="tipo_entrega"]:checked')?.value || 'delivery';
        document.getElementById('camposEnderecoDelivery')?.classList.toggle('d-none', tipo === 'retirada');
        document.getElementById('avisoRetiradaBalcao')?.classList.toggle('d-none', tipo !== 'retirada');
        renderizarCarrinho();
    }

    document.querySelectorAll<HTMLInputElement>('input[name="tipo_entrega"]').forEach((r) => {
        r.addEventListener('change', atualizarCamposEntrega);
    });
    document.getElementById('checkoutBairro')?.addEventListener('change', () => renderizarCarrinho());

    function validarTrocoEBotaoEnviar(): void {
        const forma = document.querySelector<HTMLInputElement>('input[name="forma_pagamento"]:checked')?.value || 'pix';
        const wrapTroco = document.getElementById('campoTrocoWrap')!;
        const inputTroco = document.getElementById('checkoutTrocoPara') as HTMLInputElement;
        const feedbackTroco = document.getElementById('trocoFeedback')!;
        const btnSubmit = document.getElementById('btnFinalizarPedido') as HTMLButtonElement;

        wrapTroco.classList.toggle('d-none', forma !== 'dinheiro');

        const { subtotal, total } = calcularTotais();
        let valido = config.aberta && cart.length > 0 && subtotal >= config.pedido_minimo;

        if (forma === 'dinheiro') {
            const raw = inputTroco.value.replace(',', '.').trim();
            const val = parseFloat(raw);
            if (!raw || Number.isNaN(val)) {
                feedbackTroco.className = 'small mt-1 text-danger';
                feedbackTroco.textContent = `Informe para quanto precisa de troco (mínimo ${fmtBRL(total)}).`;
                valido = false;
            } else if (val < total) {
                feedbackTroco.className = 'small mt-1 text-danger fw-semibold';
                feedbackTroco.textContent = `O valor informado (${fmtBRL(val)}) é menor que o total (${fmtBRL(total)}).`;
                valido = false;
            } else {
                const troco = val - total;
                feedbackTroco.className = 'small mt-1 text-success fw-semibold';
                feedbackTroco.textContent =
                    troco > 0
                        ? `Troco a levar: ${fmtBRL(troco)}`
                        : 'Valor exato — sem necessidade de troco.';
            }
        }

        btnSubmit.disabled = !valido;
    }

    document.querySelectorAll<HTMLInputElement>('input[name="forma_pagamento"]').forEach((r) => {
        r.addEventListener('change', validarTrocoEBotaoEnviar);
    });
    document.getElementById('checkoutTrocoPara')?.addEventListener('input', validarTrocoEBotaoEnviar);

    // -----------------------------------------
    // Guest Checkout: Preencher & Salvar Dados no LocalStorage
    // -----------------------------------------
    function preencherClienteSalvo(): void {
        try {
            const raw = localStorage.getItem(STORAGE_CLIENTE_KEY);
            if (!raw) return;
            const c = JSON.parse(raw) as Partial<ClienteSalvo>;
            const setVal = (id: string, val?: string) => {
                const el = document.getElementById(id) as HTMLInputElement | HTMLSelectElement | null;
                if (el && val) el.value = val;
            };
            setVal('checkoutNome', c.cliente_nome);
            setVal('checkoutWhatsapp', c.cliente_whatsapp);
            setVal('checkoutBairro', c.bairro_id);
            setVal('checkoutRua', c.endereco_rua);
            setVal('checkoutNumero', c.endereco_numero);
            setVal('checkoutComplemento', c.endereco_complemento);
            setVal('checkoutReferencia', c.endereco_referencia);

            if (c.tipo_entrega === 'retirada' || c.tipo_entrega === 'delivery') {
                const radioEntrega = document.querySelector<HTMLInputElement>(
                    `input[name="tipo_entrega"][value="${c.tipo_entrega}"]`
                );
                if (radioEntrega) {
                    radioEntrega.checked = true;
                }
            }
        } catch {
            // ignore
        }
    }

    // -----------------------------------------
    // Envio do Pedido para o Laravel
    // -----------------------------------------
    const formCheckout = document.getElementById('formCheckout') as HTMLFormElement | null;
    formCheckout?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        if (!config.aberta || cart.length === 0) return;

        const erroBox = document.getElementById('checkoutErroBox')!;
        erroBox.classList.add('d-none');

        const tipoEntrega = (document.querySelector<HTMLInputElement>('input[name="tipo_entrega"]:checked')?.value || 'delivery') as 'delivery' | 'retirada';
        const formaPagamento = document.querySelector<HTMLInputElement>('input[name="forma_pagamento"]:checked')?.value || 'pix';

        const clienteNome = (document.getElementById('checkoutNome') as HTMLInputElement).value.trim();
        const clienteWhatsapp = (document.getElementById('checkoutWhatsapp') as HTMLInputElement).value.trim();
        const bairroId = (document.getElementById('checkoutBairro') as HTMLSelectElement).value;
        const rua = (document.getElementById('checkoutRua') as HTMLInputElement).value.trim();
        const numero = (document.getElementById('checkoutNumero') as HTMLInputElement).value.trim();
        const complemento = (document.getElementById('checkoutComplemento') as HTMLInputElement).value.trim();
        const referencia = (document.getElementById('checkoutReferencia') as HTMLInputElement).value.trim();
        const observacao = (document.getElementById('checkoutObs') as HTMLTextAreaElement).value.trim();
        const trocoRaw = (document.getElementById('checkoutTrocoPara') as HTMLInputElement).value.replace(',', '.').trim();
        const confirmouMaioridade = (document.getElementById('checkoutConfirmouMaioridade') as HTMLInputElement)?.checked || false;

        const temAlcool = cart.some((i) => i.exige_maioridade);
        if (temAlcool && !confirmouMaioridade) {
            erroBox.textContent = 'Confirme que você tem 18 anos ou mais para finalizar pedidos com bebidas alcoólicas.';
            erroBox.classList.remove('d-none');
            return;
        }

        const btnSubmit = document.getElementById('btnFinalizarPedido') as HTMLButtonElement;
        const textoOriginal = btnSubmit.innerHTML;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando pedido...';

        // Salva dados do cliente no navegador para a próxima compra
        const dadosCliente: ClienteSalvo = {
            cliente_nome: clienteNome,
            cliente_whatsapp: clienteWhatsapp,
            tipo_entrega: tipoEntrega,
            bairro_id: bairroId,
            endereco_rua: rua,
            endereco_numero: numero,
            endereco_complemento: complemento,
            endereco_referencia: referencia,
        };
        localStorage.setItem(STORAGE_CLIENTE_KEY, JSON.stringify(dadosCliente));

        try {
            const payload = {
                loja_id: config.loja_id,
                cliente_nome: clienteNome,
                cliente_whatsapp: clienteWhatsapp,
                tipo_entrega: tipoEntrega,
                bairro_id: tipoEntrega === 'delivery' ? (bairroId ? parseInt(bairroId, 10) : null) : null,
                endereco_rua: tipoEntrega === 'delivery' ? rua : null,
                endereco_numero: tipoEntrega === 'delivery' ? numero : null,
                endereco_complemento: tipoEntrega === 'delivery' ? complemento : null,
                endereco_referencia: tipoEntrega === 'delivery' ? referencia : null,
                forma_pagamento: formaPagamento,
                troco_para: formaPagamento === 'dinheiro' && trocoRaw ? parseFloat(trocoRaw) : null,
                cupom_codigo: cupomAplicado?.codigo ?? null,
                observacao: observacao || null,
                confirmou_maioridade: confirmouMaioridade,
                // Envia apenas IDs e quantidades; Laravel recalcula todos os valores no servidor!
                itens: cart.map((i) => ({
                    produto_id: i.produto_id,
                    variacao_id: i.variacao_id,
                    temperatura: i.temperatura,
                    adicionais_ids: i.adicionais.map((a) => a.id),
                    quantidade: i.quantidade,
                    observacao: i.observacao || null,
                })),
            };

            const resp = await apiFetch(
                config.url_criar_pedido,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload),
                },
                { withCsrf: false }
            );

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                const primeiraMsg =
                    data.errors && typeof data.errors === 'object'
                        ? (Object.values(data.errors).flat()[0] as string)
                        : data.message || 'Não foi possível finalizar o pedido. Verifique os dados.';

                const precisaSync =
                    resp.status === 422 &&
                    /opção selecionada|disponível|estoque/i.test(primeiraMsg);

                erroBox.innerHTML = precisaSync
                    ? `<div>${escapeHtml(primeiraMsg)}</div>
                       <button type="button" class="btn btn-sm btn-outline-danger mt-2 fw-semibold" onclick="window.location.reload()">
                           <i class="bi bi-arrow-clockwise me-1"></i>Atualizar cardápio e sincronizar carrinho
                       </button>`
                    : escapeHtml(primeiraMsg);

                erroBox.classList.remove('d-none');
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = textoOriginal;
                return;
            }

            // Limpa carrinho, reseta cupom/estado visual e vai para a tela de acompanhamento / Pix
            cart = [];
            limparEstadoCupom();
            salvarCarrinho();
            renderizarCarrinho();
            window.location.href = data.redirect_url;
        } catch {
            erroBox.textContent = 'Erro de conexão ao enviar pedido. Tente novamente.';
            erroBox.classList.remove('d-none');
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = textoOriginal;
        }
    });

    function mostrarToast(mensagem: string, tipo: 'success' | 'warning' = 'success'): void {
        const toastEl = document.getElementById('lojaToast');
        const toastBody = document.getElementById('lojaToastBody');
        if (!toastEl || !toastBody) return;
        toastEl.className = `toast align-items-center border-0 text-bg-${tipo}`;
        toastBody.textContent = mensagem;
        const t = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2200 });
        t.show();
    }

    // Boot inicial
    preencherClienteSalvo();
    atualizarCamposEntrega();
    renderizarCarrinho();
    if (cartSincronizadoNoBoot) {
        mostrarToast('Seu carrinho foi atualizado automaticamente conforme o cardápio atual.', 'warning');
    }
});

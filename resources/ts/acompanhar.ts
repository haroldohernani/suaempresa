import QRCode from 'qrcode';

interface AcompanharConfig {
    token: string;
    status_url: string;
    webhook_url: string;
    pix_payload: string | null;
    pix_txid: string | null;
    tipo_entrega: 'delivery' | 'retirada';
}

declare global {
    interface Window {
        ACOMPANHAR_CONFIG?: AcompanharConfig;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const rawCfg = window.ACOMPANHAR_CONFIG;
    if (!rawCfg) return;
    const cfg: AcompanharConfig = rawCfg;

    // 1. Renderiza QR Code EMV BR Code nativamente no Canvas
    const canvas = document.getElementById('pixQrCanvas') as HTMLCanvasElement | null;
    if (canvas && cfg.pix_payload) {
        QRCode.toCanvas(canvas, cfg.pix_payload, {
            width: 220,
            margin: 2,
            color: { dark: '#111827', light: '#ffffff' },
        }).catch(() => {
            // fallback já exibido via Copia e Cola
        });
    }

    // 2. Copiar código Pix Copia e Cola
    const btnCopiar = document.getElementById('btnCopiarPix');
    btnCopiar?.addEventListener('click', async () => {
        if (!cfg.pix_payload) return;
        try {
            await navigator.clipboard.writeText(cfg.pix_payload);
            btnCopiar.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Código Pix copiado!';
            btnCopiar.classList.replace('btn-primary', 'btn-success');
            setTimeout(() => {
                btnCopiar.innerHTML = '<i class="bi bi-clipboard-check me-1"></i>Copiar código Pix';
                btnCopiar.classList.replace('btn-success', 'btn-primary');
            }, 2500);
        } catch {
            const inp = document.getElementById('pixCopiaColaInput') as HTMLInputElement | null;
            inp?.select();
            document.execCommand('copy');
        }
    });

    // 3. Simulador de Webhook Pix (para demonstração ao vivo)
    const btnSimular = document.getElementById('btnSimularWebhookPix') as HTMLButtonElement | null;
    btnSimular?.addEventListener('click', async () => {
        if (!cfg.pix_txid) return;
        btnSimular.disabled = true;
        btnSimular.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Disparando Webhook Pix...';

        try {
            const resp = await fetch(cfg.webhook_url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ txid: cfg.pix_txid }),
            });
            if (resp.ok) {
                await atualizarStatus();
            } else {
                btnSimular.disabled = false;
                btnSimular.innerHTML = '<i class="bi bi-lightning-charge-fill me-1"></i>Simular Confirmação Pix (Webhook)';
            }
        } catch {
            btnSimular.disabled = false;
            btnSimular.innerHTML = '<i class="bi bi-lightning-charge-fill me-1"></i>Simular Confirmação Pix (Webhook)';
        }
    });

    // 4. Polling ao vivo do andamento do pedido (a cada 5 segundos)
    const ordemEtapas = ['novo', 'preparo', 'entrega', 'concluido'];

    function aplicarEstadoVisual(status: string, statusLabel: string, statusPag: string, statusPagLabel: string, pagoEm: string | null, motivoCancel: string | null): void {
        const badgeStatus = document.getElementById('badgeStatusAtual');
        if (badgeStatus) {
            badgeStatus.textContent = statusLabel;
            badgeStatus.className = 'badge fs-6 px-3 py-2 ' + (
                status === 'concluido' ? 'bg-success' :
                status === 'cancelado' ? 'bg-danger' :
                status === 'entrega' ? 'bg-primary' :
                status === 'preparo' ? 'bg-warning text-dark' : 'bg-dark'
            );
        }

        const badgePag = document.getElementById('badgeStatusPagamento');
        if (badgePag) {
            badgePag.textContent = statusPagLabel + (pagoEm ? ` (${pagoEm})` : '');
            badgePag.className = 'badge ' + (
                statusPag === 'pago' ? 'bg-success' :
                statusPag === 'estornado' ? 'bg-danger' : 'bg-warning text-dark'
            );
        }

        const boxPixPendente = document.getElementById('boxPixPendente');
        const boxPixConfirmado = document.getElementById('boxPixConfirmado');
        if (statusPag === 'pago') {
            boxPixPendente?.classList.add('d-none');
            boxPixConfirmado?.classList.remove('d-none');
        }

        const alertaCancelado = document.getElementById('alertaPedidoCancelado');
        const stepper = document.getElementById('trackingStepper');
        if (status === 'cancelado') {
            stepper?.classList.add('d-none');
            if (alertaCancelado) {
                alertaCancelado.classList.remove('d-none');
                const motivoEl = document.getElementById('textoMotivoCancelamento');
                if (motivoEl && motivoCancel) motivoEl.textContent = motivoCancel;
            }
            return;
        }

        const idxAtual = ordemEtapas.indexOf(status);
        document.querySelectorAll<HTMLElement>('.tracking-step').forEach((el) => {
            const stepKey = el.dataset.step || '';
            const idx = ordemEtapas.indexOf(stepKey);
            el.classList.remove('done', 'active');
            if (idx < idxAtual || status === 'concluido') {
                el.classList.add('done');
            } else if (idx === idxAtual) {
                el.classList.add('active');
            }
        });
    }

    interface MotoboyPublico {
        nome: string | null;
        foto: string | null;
        veiculo_resumo: string | null;
        placa: string | null;
    }

    function atualizarMotoboyVisual(motoboy: MotoboyPublico | null): void {
        const box = document.getElementById('boxMotoboyEntrega');
        if (!box) return;

        if (!motoboy || !motoboy.nome) {
            box.classList.add('d-none');
            return;
        }

        box.classList.remove('d-none');

        const nomeEl = document.getElementById('motoboyNomeTexto');
        if (nomeEl) nomeEl.textContent = motoboy.nome;

        const veiculoEl = document.getElementById('motoboyVeiculoTexto');
        if (veiculoEl) {
            if (motoboy.veiculo_resumo) {
                veiculoEl.textContent = motoboy.veiculo_resumo;
                veiculoEl.classList.remove('d-none');
            } else {
                veiculoEl.classList.add('d-none');
            }
        }

        const imgEl = document.getElementById('motoboyFotoImg') as HTMLImageElement | null;
        const fallbackEl = document.getElementById('motoboyFotoFallback');
        if (imgEl && fallbackEl) {
            if (motoboy.foto) {
                imgEl.src = motoboy.foto;
                imgEl.alt = motoboy.nome;
                imgEl.classList.remove('d-none');
                fallbackEl.classList.add('d-none');
            } else {
                imgEl.classList.add('d-none');
                fallbackEl.classList.remove('d-none');
            }
        }
    }

    async function atualizarStatus(): Promise<void> {
        try {
            const resp = await fetch(cfg.status_url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!resp.ok) return;
            const d = await resp.json();
            aplicarEstadoVisual(
                d.status,
                d.status_label,
                d.status_pagamento,
                d.status_pagamento_label,
                d.pago_em,
                d.motivo_cancelamento
            );
            atualizarMotoboyVisual(d.motoboy || null);
        } catch {
            // tenta novamente no próximo ciclo
        }
    }

    window.setInterval(atualizarStatus, 5000);
});

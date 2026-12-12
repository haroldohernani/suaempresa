export interface ItemPrecificavel {
    preco_unitario: number;
    quantidade: number;
}

export interface EntradaCalculoCarrinho {
    itens: ItemPrecificavel[];
    tipoEntrega: 'delivery' | 'retirada';
    taxaBairro: number;
    descontoCupom: number;
    freteGratisAcimaDe?: number | null;
}

export interface ResumoTotaisCarrinho {
    totalItens: number;
    subtotal: number;
    desconto: number;
    taxa: number;
    total: number;
    freteGratisAplicado: boolean;
}

/**
 * Motor puro de precificação do carrinho (sem acoplamento ao DOM).
 * Garante invariante de domínio: carrinho vazio SEMPRE resulta em totais zerados (R$ 0,00),
 * nunca somando taxa de entrega ou desconto residual.
 */
export function calcularTotaisCarrinho(entrada: EntradaCalculoCarrinho): ResumoTotaisCarrinho {
    const totalItens = entrada.itens.reduce((acc, item) => acc + Math.max(0, item.quantidade), 0);
    const subtotalBruto = entrada.itens.reduce(
        (acc, item) => acc + Math.max(0, item.preco_unitario) * Math.max(0, item.quantidade),
        0
    );

    if (totalItens === 0 || subtotalBruto <= 0) {
        return {
            totalItens: 0,
            subtotal: 0,
            desconto: 0,
            taxa: 0,
            total: 0,
            freteGratisAplicado: false,
        };
    }

    const subtotal = Number(subtotalBruto.toFixed(2));
    const desconto = Number(Math.min(Math.max(0, entrada.descontoCupom), subtotal).toFixed(2));

    let taxa = 0;
    let freteGratisAplicado = false;

    if (entrada.tipoEntrega === 'delivery') {
        const taxaBase = Math.max(0, entrada.taxaBairro);
        const limiteFreteGratis = entrada.freteGratisAcimaDe ?? null;
        if (limiteFreteGratis !== null && limiteFreteGratis > 0 && subtotal >= limiteFreteGratis) {
            taxa = 0;
            freteGratisAplicado = taxaBase > 0;
        } else {
            taxa = Number(taxaBase.toFixed(2));
        }
    }

    const total = Number((Math.max(0, subtotal - desconto) + taxa).toFixed(2));

    return {
        totalItens,
        subtotal,
        desconto,
        taxa,
        total,
        freteGratisAplicado,
    };
}

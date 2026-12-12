<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comanda #{{ $pedido->ped_codigo }} — {{ $loja->col_nome_loja }}</title>
    <style>
        :root { --paper-width: 80mm; }
        body {
            background: #e9ecef;
            font-family: "Courier New", Courier, monospace;
            margin: 0;
            padding: 16px;
            color: #000;
        }
        .toolbar {
            max-width: 420px;
            margin: 0 auto 14px;
            display: flex;
            gap: 8px;
            justify-content: center;
            font-family: system-ui, sans-serif;
        }
        .toolbar button {
            padding: 8px 14px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            background: #fff;
            cursor: pointer;
            font-weight: 600;
        }
        .toolbar button.primary {
            background: #d9480f;
            border-color: #d9480f;
            color: #fff;
        }
        .cupom {
            width: var(--paper-width);
            margin: 0 auto;
            background: #fff;
            padding: 10px 8px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            font-size: 12px;
            line-height: 1.35;
        }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .sep { border-top: 1px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .item-sub { padding-left: 10px; font-size: 11px; }
        .big { font-size: 16px; font-weight: 800; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .cupom { width: var(--paper-width); box-shadow: none; margin: 0; padding: 2mm; }
            @page { margin: 0; size: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="document.documentElement.style.setProperty('--paper-width', '80mm')">Papel 80mm</button>
        <button type="button" onclick="document.documentElement.style.setProperty('--paper-width', '58mm')">Papel 58mm</button>
        <button type="button" class="primary" onclick="window.print()">Imprimir Comanda</button>
    </div>

    <div class="cupom">
        <div class="center">
            @if ($loja->col_logo)
                <div style="margin-bottom: 6px;">
                    <img src="{{ $loja->col_logo }}"
                         alt="{{ $loja->col_nome_loja }}"
                         style="max-width: 140px; max-height: 54px; object-fit: contain; filter: grayscale(100%) contrast(1.25);">
                </div>
            @endif
            <div class="bold" style="font-size: 14px;">{{ strtoupper($loja->col_nome_loja) }}</div>
            <div>{{ $loja->col_endereco_loja }}</div>
            <div>WhatsApp: {{ $loja->col_telefone_whatsapp }}</div>
        </div>

        <div class="sep"></div>

        <div class="center">
            <div class="big">PEDIDO #{{ $pedido->ped_codigo }}</div>
            <div>{{ $pedido->created_at?->format('d/m/Y H:i') }}</div>
            <div class="bold">{{ $pedido->ped_tipo_entrega === 'retirada' ? '*** RETIRADA NO BALCÃO ***' : '*** ENTREGA (DELIVERY) ***' }}</div>
        </div>

        <div class="sep"></div>

        <div><span class="bold">Cliente:</span> {{ $pedido->ped_cliente_nome }}</div>
        <div><span class="bold">Fone:</span> {{ $pedido->ped_cliente_whatsapp }}</div>
        <div><span class="bold">Endereço:</span> {{ $pedido->endereco_formatado }}</div>
        @if ($pedido->ped_endereco_referencia)
            <div><span class="bold">Ref.:</span> {{ $pedido->ped_endereco_referencia }}</div>
        @endif
        @if ($pedido->ped_tipo_entrega === 'delivery' && ($pedido->motoboy || $pedido->ped_motoboy_nome_snapshot))
            @php
                $nomeEntregador = $pedido->motoboy?->mot_nome ?? $pedido->ped_motoboy_nome_snapshot;
                $placaEntregador = $pedido->motoboy?->mot_veiculo_placa;
            @endphp
            <div>
                <span class="bold">Entregador:</span> {{ $nomeEntregador }}@if ($placaEntregador) ({{ strtoupper($placaEntregador) }})@endif
            </div>
        @endif
        @if ($pedido->ped_confirmou_maioridade)
            <div class="bold" style="margin-top:4px;">[!] CONFERIR DOCUMENTO (+18) NA ENTREGA</div>
        @endif

        <div class="sep"></div>

        <div class="bold" style="margin-bottom: 4px;">ITENS DO PEDIDO</div>
        @foreach ($pedido->itens as $item)
            <div class="row bold">
                <span>{{ $item->pei_quantidade }}x {{ $item->pei_produto_nome }}</span>
                <span>{{ number_format((float) $item->pei_subtotal, 2, ',', '.') }}</span>
            </div>
            @if ($item->pei_variacao_nome)
                <div class="item-sub">Opcao: {{ $item->pei_variacao_nome }}</div>
            @endif
            @if ($item->pei_temperatura)
                <div class="item-sub">Temp: {{ strtoupper($item->pei_temperatura) }}</div>
            @endif
            @if (! empty($item->pei_adicionais_json))
                @foreach ($item->pei_adicionais_json as $add)
                    <div class="item-sub">+ {{ $add['nome'] }} (R$ {{ number_format((float) $add['preco'], 2, ',', '.') }})</div>
                @endforeach
            @endif
            @if ($item->pei_observacao)
                <div class="item-sub bold">OBS: {{ $item->pei_observacao }}</div>
            @endif
        @endforeach

        @if ($pedido->ped_observacao)
            <div class="sep"></div>
            <div class="bold">OBS GERAL: {{ $pedido->ped_observacao }}</div>
        @endif

        <div class="sep"></div>

        <div class="row"><span>Subtotal:</span><span>R$ {{ number_format((float) $pedido->ped_subtotal, 2, ',', '.') }}</span></div>
        @if ((float) $pedido->ped_desconto > 0)
            <div class="row"><span>Cupom ({{ $pedido->ped_cupom_codigo }}):</span><span>-R$ {{ number_format((float) $pedido->ped_desconto, 2, ',', '.') }}</span></div>
        @endif
        <div class="row"><span>Taxa Entrega:</span><span>R$ {{ number_format((float) $pedido->ped_taxa_entrega, 2, ',', '.') }}</span></div>
        <div class="row big" style="margin-top: 4px;">
            <span>TOTAL:</span>
            <span>R$ {{ number_format((float) $pedido->ped_total, 2, ',', '.') }}</span>
        </div>

        <div class="sep"></div>

        <div><span class="bold">Pagamento:</span> {{ $pedido->forma_pagamento_label }}</div>
        <div><span class="bold">Status Pag.:</span> {{ strtoupper($pedido->status_pagamento_label) }}</div>
        @if ($pedido->ped_forma_pagamento === 'dinheiro' && $pedido->ped_troco_para)
            <div><span class="bold">Troco para:</span> R$ {{ number_format((float) $pedido->ped_troco_para, 2, ',', '.') }}</div>
            <div class="bold">Levar troco: R$ {{ number_format(max(0, (float) $pedido->ped_troco_para - (float) $pedido->ped_total), 2, ',', '.') }}</div>
        @endif

        <div class="sep"></div>
        <div class="center" style="font-size: 11px;">
            Obrigado pela preferência!<br>
            Sistema de Pedidos Online
        </div>
    </div>
</body>
</html>

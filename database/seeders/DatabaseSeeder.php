<?php

namespace Database\Seeders;

use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\ConfiguracaoLoja;
use App\Models\Cupom;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Produto;
use App\Models\ProdutoAdicional;
use App\Models\ProdutoUpsell;
use App\Models\ProdutoVariacao;
use App\Models\User;
use App\Services\PixBrCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Configurações da Loja Principal (Multi-Loja)
        $loja = ConfiguracaoLoja::updateOrCreate(
            ['id' => 1],
            [
                'col_nome_loja' => 'Empório & Adega Express',
                'col_slug' => 'emporio-adega-express',
                'col_subtitulo' => 'Bebidas Geladas, Lanches Artesanais & Conveniência',
                'col_telefone_whatsapp' => '559281614980',
                'col_endereco_loja' => 'Av. Brasil, 1250 - Centro',
                'col_horario_funcionamento' => 'Todos os dias • 11:00 às 23:30',
                'col_aberta' => true,
                'col_ativa' => true,
                'col_padrao' => true,
                'col_tempo_preparo_min' => 25,
                'col_tempo_preparo_max' => 40,
                'col_pedido_minimo' => 20.00,
                'col_exibir_pedido_minimo' => true,
                'col_pix_chave' => 'pix@emporioexpress.com.br',
                'col_pix_titular' => 'EMPORIO EXPRESS LTDA',
                'col_pix_cidade' => 'SAO PAULO',
                'col_aceita_retirada' => true,
                'col_exibir_upsell' => true,
                'col_cor_primaria' => '#d9480f',
            ]
        );

        // 2. Usuários (Administrador Global + Atendente vinculado à Loja #1)
        User::updateOrCreate(
            ['email' => 'admin@emporioexpress.com.br'],
            [
                'name' => 'Administrador Empório',
                'password' => Hash::make('admin123'),
                'use_status' => User::STATUS_ATIVO,
                'use_tipo' => User::TIPO_ADMINISTRADOR,
                'use_loja_id' => null,
                'email_verified_at' => now(),
            ]
        );
        User::updateOrCreate(
            ['email' => 'atendente@emporioexpress.com.br'],
            [
                'name' => 'Atendente Balcão',
                'password' => Hash::make('atendente123'),
                'use_status' => User::STATUS_ATIVO,
                'use_tipo' => User::TIPO_ATENDENTE,
                'use_loja_id' => $loja->id,
                'email_verified_at' => now(),
            ]
        );

        // 3. Categorias
        $catCervejas = Categoria::updateOrCreate(
            ['cat_slug' => 'cervejas-e-adega'],
            ['cat_nome' => 'Cervejas & Adega', 'cat_icone' => 'bi-cup-straw', 'cat_ordem' => 1, 'cat_ativa' => true]
        );
        $catLanches = Categoria::updateOrCreate(
            ['cat_slug' => 'lanches-artesanais'],
            ['cat_nome' => 'Lanches Artesanais', 'cat_icone' => 'bi-fire', 'cat_ordem' => 2, 'cat_ativa' => true]
        );
        $catPorcoes = Categoria::updateOrCreate(
            ['cat_slug' => 'porcoes-e-petiscos'],
            ['cat_nome' => 'Porções & Petiscos', 'cat_icone' => 'bi-basket2-fill', 'cat_ordem' => 3, 'cat_ativa' => true]
        );
        $catRefris = Categoria::updateOrCreate(
            ['cat_slug' => 'refrigerantes-e-aguas'],
            ['cat_nome' => 'Refrigerantes & Águas', 'cat_icone' => 'bi-droplet-half', 'cat_ordem' => 4, 'cat_ativa' => true]
        );
        $catConveniencia = Categoria::updateOrCreate(
            ['cat_slug' => 'conveniencia-e-gelo'],
            ['cat_nome' => 'Conveniência & Gelo', 'cat_icone' => 'bi-snow2', 'cat_ordem' => 5, 'cat_ativa' => true]
        );

        // 4. Produtos Híbridos (Bebidas com estoque rígido/pack/+18/temperatura + Lanches com adicionais)
        $heineken = Produto::updateOrCreate(
            ['pro_slug' => 'heineken-long-neck-330ml'],
            [
                'pro_categoria_id' => $catCervejas->id,
                'pro_nome' => 'Heineken Long Neck 330ml',
                'pro_descricao' => 'Cerveja puro malte premium holandesa. Escolha unidade avulsa, pack ou caixa fechada.',
                'pro_preco' => 8.90,
                'pro_imagem_url' => '/images/produtos/heineken.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 48,
                'pro_exige_maioridade' => true,
                'pro_permite_temperatura' => true,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 1,
            ]
        );
        $this->syncVariacoes($heineken, [
            ['prv_nome' => 'Unidade (Long Neck 330ml)', 'prv_preco' => 8.90, 'prv_fator_estoque' => 1, 'prv_ordem' => 1],
            ['prv_nome' => 'Pack com 6 unidades', 'prv_preco' => 49.90, 'prv_fator_estoque' => 6, 'prv_ordem' => 2],
            ['prv_nome' => 'Caixa com 12 unidades', 'prv_preco' => 94.90, 'prv_fator_estoque' => 12, 'prv_ordem' => 3],
        ]);

        $brahma = Produto::updateOrCreate(
            ['pro_slug' => 'brahma-duplo-malte-lata-350ml'],
            [
                'pro_categoria_id' => $catCervejas->id,
                'pro_nome' => 'Brahma Duplo Malte Lata 350ml',
                'pro_descricao' => 'Combinação do malte Pilsner com o malte Munich. Estoque controlado em tempo real.',
                'pro_preco' => 5.50,
                'pro_imagem_url' => '/images/produtos/brahma.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 72,
                'pro_exige_maioridade' => true,
                'pro_permite_temperatura' => true,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 2,
            ]
        );
        $this->syncVariacoes($brahma, [
            ['prv_nome' => 'Unidade (Lata 350ml)', 'prv_preco' => 5.50, 'prv_fator_estoque' => 1, 'prv_ordem' => 1],
            ['prv_nome' => 'Pack com 6 latas', 'prv_preco' => 30.90, 'prv_fator_estoque' => 6, 'prv_ordem' => 2],
            ['prv_nome' => 'Fardo com 12 latas', 'prv_preco' => 58.90, 'prv_fator_estoque' => 12, 'prv_ordem' => 3],
        ]);

        $comboGin = Produto::updateOrCreate(
            ['pro_slug' => 'combo-gin-tanqueray-tonicas'],
            [
                'pro_categoria_id' => $catCervejas->id,
                'pro_nome' => 'Combo Gin Tanqueray 750ml + 4 Tônicas',
                'pro_descricao' => 'Garrafa 750ml original acompanhada de 4 latas de água tônica Schweppes.',
                'pro_preco' => 159.90,
                'pro_imagem_url' => '/images/produtos/gin.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 8,
                'pro_exige_maioridade' => true,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 3,
            ]
        );

        $smash = Produto::updateOrCreate(
            ['pro_slug' => 'smash-burger-duplo-bacon'],
            [
                'pro_categoria_id' => $catLanches->id,
                'pro_nome' => 'Smash Burger Duplo Bacon',
                'pro_descricao' => 'Pão brioche selado na manteiga, 2 blends bovinos 100g, cheddar cremoso, bacon crocante e maionese defumada.',
                'pro_preco' => 34.90,
                'pro_imagem_url' => '/images/produtos/smash.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => false,
                'pro_est_quantidade' => 0,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => true,
                'pro_ordem' => 1,
            ]
        );
        $this->syncAdicionais($smash, [
            ['pra_nome' => 'Bacon Extra Crocante', 'pra_preco' => 6.00],
            ['pra_nome' => 'Cheddar Cremoso Extra', 'pra_preco' => 5.00],
            ['pra_nome' => 'Hambúrguer Extra 100g', 'pra_preco' => 9.00],
            ['pra_nome' => 'Maionese Defumada à Parte', 'pra_preco' => 3.50],
        ]);

        $picanha = Produto::updateOrCreate(
            ['pro_slug' => 'x-picanha-artesanal-da-casa'],
            [
                'pro_categoria_id' => $catLanches->id,
                'pro_nome' => 'X-Picanha Artesanal da Casa',
                'pro_descricao' => 'Hambúrguer de picanha 180g grelhado na brasa, queijo prato derretido, cebola caramelizada e alface americana.',
                'pro_preco' => 41.90,
                'pro_imagem_url' => '/images/produtos/picanha.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => false,
                'pro_est_quantidade' => 0,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => true,
                'pro_ordem' => 2,
            ]
        );
        $this->syncAdicionais($picanha, [
            ['pra_nome' => 'Queijo Coalho Grelhado', 'pra_preco' => 6.50],
            ['pra_nome' => 'Cebola Caramelizada Extra', 'pra_preco' => 4.50],
            ['pra_nome' => 'Bacon Extra Crocante', 'pra_preco' => 6.00],
        ]);

        $frango = Produto::updateOrCreate(
            ['pro_slug' => 'crispy-chicken-especial'],
            [
                'pro_categoria_id' => $catLanches->id,
                'pro_nome' => 'Crispy Chicken Especial',
                'pro_descricao' => 'Peito de frango super crocante, molho honey mustard, picles artesanal e pão brioche macio.',
                'pro_preco' => 29.90,
                'pro_imagem_url' => '/images/produtos/frango.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => false,
                'pro_est_quantidade' => 0,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => true,
                'pro_ordem' => 3,
            ]
        );
        $this->syncAdicionais($frango, [
            ['pra_nome' => 'Catupiry Original', 'pra_preco' => 5.50],
            ['pra_nome' => 'Bacon Extra Crocante', 'pra_preco' => 6.00],
        ]);

        $batata = Produto::updateOrCreate(
            ['pro_slug' => 'batata-frita-cheddar-bacon'],
            [
                'pro_categoria_id' => $catPorcoes->id,
                'pro_nome' => 'Batata Frita Cheddar & Bacon (500g)',
                'pro_descricao' => 'Batatas sequinhas e crocantes cobertas com cheddar cremoso e cubos de bacon tostado.',
                'pro_preco' => 28.90,
                'pro_imagem_url' => '/images/produtos/batata.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => true,
                'pro_controlar_estoque' => false,
                'pro_est_quantidade' => 0,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 1,
            ]
        );

        $aneis = Produto::updateOrCreate(
            ['pro_slug' => 'aneis-de-cebola-empanados'],
            [
                'pro_categoria_id' => $catPorcoes->id,
                'pro_nome' => 'Anéis de Cebola Empanados (300g)',
                'pro_descricao' => 'Porção crocante acompanhada de molho barbecue artesanal.',
                'pro_preco' => 24.90,
                'pro_imagem_url' => '/images/produtos/cebola.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => true,
                'pro_controlar_estoque' => false,
                'pro_est_quantidade' => 0,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 2,
            ]
        );

        $coca = Produto::updateOrCreate(
            ['pro_slug' => 'coca-cola-original'],
            [
                'pro_categoria_id' => $catRefris->id,
                'pro_nome' => 'Coca-Cola Original',
                'pro_descricao' => 'Escolha lata 350ml ou garrafa 2L, gelada ou temperatura ambiente.',
                'pro_preco' => 6.50,
                'pro_imagem_url' => '/images/produtos/coca.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => true,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 60,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => true,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 1,
            ]
        );
        $this->syncVariacoes($coca, [
            ['prv_nome' => 'Lata 350ml', 'prv_preco' => 6.50, 'prv_fator_estoque' => 1, 'prv_ordem' => 1],
            ['prv_nome' => 'Pack com 6 latas', 'prv_preco' => 36.00, 'prv_fator_estoque' => 6, 'prv_ordem' => 2],
            ['prv_nome' => 'Garrafa PET 2 Litros', 'prv_preco' => 13.90, 'prv_fator_estoque' => 2, 'prv_ordem' => 3],
        ]);

        $guarana = Produto::updateOrCreate(
            ['pro_slug' => 'guarana-antarctica-lata-350ml'],
            [
                'pro_categoria_id' => $catRefris->id,
                'pro_nome' => 'Guaraná Antarctica Lata 350ml',
                'pro_descricao' => 'Sabor original do Brasil, entregue trincando de gelado.',
                'pro_preco' => 5.90,
                'pro_imagem_url' => '/images/produtos/guarana.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 36,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => true,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 2,
            ]
        );

        Produto::updateOrCreate(
            ['pro_slug' => 'agua-mineral-sem-gas-500ml'],
            [
                'pro_categoria_id' => $catRefris->id,
                'pro_nome' => 'Água Mineral sem Gás 500ml',
                'pro_descricao' => 'Água mineral natural leve e refrescante.',
                'pro_preco' => 3.50,
                'pro_imagem_url' => '/images/produtos/agua.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => false,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 40,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => true,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 3,
            ]
        );

        $gelo = Produto::updateOrCreate(
            ['pro_slug' => 'gelo-em-cubos-filtrado-3kg'],
            [
                'pro_categoria_id' => $catConveniencia->id,
                'pro_nome' => 'Gelo em Cubos Filtrado 3kg',
                'pro_descricao' => 'Pacote de gelo cristalino filtrado, ideal para manter suas bebidas geladas.',
                'pro_preco' => 12.00,
                'pro_imagem_url' => '/images/produtos/gelo.svg',
                'pro_ativo' => true,
                'pro_destaque_upsell' => true,
                'pro_controlar_estoque' => true,
                'pro_est_quantidade' => 15,
                'pro_exige_maioridade' => false,
                'pro_permite_temperatura' => false,
                'pro_permite_adicionais' => false,
                'pro_ordem' => 1,
            ]
        );

        // 4.1 Upsells Contextuais por Produto ("Aproveite e leve também")
        $this->syncUpsells($heineken, [$gelo->id, $aneis->id]);
        $this->syncUpsells($brahma, [$gelo->id, $aneis->id]);
        $this->syncUpsells($comboGin, [$gelo->id]);
        $this->syncUpsells($smash, [$batata->id, $coca->id, $guarana->id]);
        $this->syncUpsells($picanha, [$batata->id, $coca->id, $guarana->id]);
        $this->syncUpsells($frango, [$batata->id, $coca->id, $guarana->id]);
        $this->syncUpsells($batata, [$coca->id, $heineken->id]);
        $this->syncUpsells($aneis, [$coca->id, $heineken->id]);

        // 5. Bairros atendidos
        $bairrosData = [
            ['bai_nome' => 'Centro', 'bai_taxa_entrega' => 5.00, 'bai_tempo_estimado_min' => 25, 'bai_zona' => 'Sul'],
            ['bai_nome' => 'Jardim América', 'bai_taxa_entrega' => 7.00, 'bai_tempo_estimado_min' => 30, 'bai_zona' => 'Centro-Sul'],
            ['bai_nome' => 'Vila Nova', 'bai_taxa_entrega' => 8.00, 'bai_tempo_estimado_min' => 35, 'bai_zona' => 'Oeste'],
            ['bai_nome' => 'Bela Vista', 'bai_taxa_entrega' => 9.00, 'bai_tempo_estimado_min' => 35, 'bai_zona' => 'Centro-Oeste'],
            ['bai_nome' => 'Santa Clara', 'bai_taxa_entrega' => 10.00, 'bai_tempo_estimado_min' => 40, 'bai_zona' => 'Norte'],
            ['bai_nome' => 'Parque Industrial', 'bai_taxa_entrega' => 12.00, 'bai_tempo_estimado_min' => 45, 'bai_zona' => 'Leste'],
        ];
        $bairros = [];
        foreach ($bairrosData as $b) {
            $bairros[$b['bai_nome']] = Bairro::updateOrCreate(
                ['bai_nome' => $b['bai_nome']],
                array_merge($b, ['bai_ativo' => true])
            );
        }

        // 6. Cupons de Desconto (Versão Enxuta)
        Cupom::updateOrCreate(
            ['cup_codigo' => 'BEMVINDO10'],
            [
                'cup_tipo' => 'percentual',
                'cup_valor' => 10.00,
                'cup_pedido_minimo' => 25.00,
                'cup_uso_maximo' => 200,
                'cup_usos_atual' => 4,
                'cup_valido_ate' => now()->addMonths(6),
                'cup_ativo' => true,
            ]
        );
        Cupom::updateOrCreate(
            ['cup_codigo' => 'DESCONTO5'],
            [
                'cup_tipo' => 'fixo',
                'cup_valor' => 5.00,
                'cup_pedido_minimo' => 30.00,
                'cup_uso_maximo' => 100,
                'cup_usos_atual' => 2,
                'cup_valido_ate' => now()->addMonths(6),
                'cup_ativo' => true,
            ]
        );
        Cupom::updateOrCreate(
            ['cup_codigo' => 'ADEGA15'],
            [
                'cup_tipo' => 'percentual',
                'cup_valor' => 15.00,
                'cup_pedido_minimo' => 80.00,
                'cup_uso_maximo' => 50,
                'cup_usos_atual' => 1,
                'cup_valido_ate' => now()->addMonths(3),
                'cup_ativo' => true,
            ]
        );

        // 6.1 Motoboys / Entregadores
        $motoboy1 = \App\Models\Motoboy::updateOrCreate(
            ['mot_nome' => 'Lucas Martins'],
            [
                'mot_telefone' => '(11) 98811-2233',
                'mot_veiculo_tipo' => 'moto',
                'mot_veiculo_modelo' => 'Honda CG 160 Preta',
                'mot_veiculo_placa' => 'ABC-1D23',
                'mot_ativo' => true,
            ]
        );
        \App\Models\Motoboy::updateOrCreate(
            ['mot_nome' => 'Marcos Pereira'],
            [
                'mot_telefone' => '(11) 97744-5566',
                'mot_veiculo_tipo' => 'moto',
                'mot_veiculo_modelo' => 'Yamaha Factor 150 Vermelha',
                'mot_veiculo_placa' => 'XYZ-9K88',
                'mot_ativo' => true,
            ]
        );

        // 7. Pedidos de demonstração (popula KDS e Dashboard Financeiro imediatamente)
        if (Pedido::count() === 0) {
            $pixService = app(PixBrCodeService::class);
            $heinekenPack = $heineken->variacoes()->where('prv_fator_estoque', 6)->first();
            $cocaLata = $coca->variacoes()->where('prv_fator_estoque', 1)->first();

            // Pedido 1: Novo (aguardando Pix - ótimo para demonstrar simulador de Webhook ao vivo!)
            $p1 = Pedido::create([
                'ped_codigo' => 'PED-1001',
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => 'Mariana Oliveira',
                'ped_cliente_whatsapp' => '(11) 98765-4321',
                'ped_tipo_entrega' => 'delivery',
                'ped_bairro_id' => $bairros['Centro']->id,
                'ped_bairro_nome_snapshot' => 'Centro',
                'ped_endereco_rua' => 'Rua das Flores',
                'ped_endereco_numero' => '240',
                'ped_endereco_complemento' => 'Apto 42',
                'ped_forma_pagamento' => 'pix',
                'ped_status_pagamento' => 'pendente',
                'ped_status' => Pedido::STATUS_NOVO,
                'ped_subtotal' => 84.80,
                'ped_desconto' => 0,
                'ped_taxa_entrega' => 5.00,
                'ped_total' => 89.80,
                'ped_confirmou_maioridade' => true,
                'ped_estoque_baixado' => true,
                'created_at' => now()->subMinutes(4),
                'updated_at' => now()->subMinutes(4),
            ]);
            $pix1 = $pixService->gerarCobrancaPix($p1, $loja);
            $p1->update(['ped_pix_payload' => $pix1['payload'], 'ped_pix_txid' => $pix1['txid']]);

            PedidoItem::create([
                'pei_pedido_id' => $p1->id,
                'pei_produto_id' => $heineken->id,
                'pei_variacao_id' => $heinekenPack?->id,
                'pei_produto_nome' => $heineken->pro_nome,
                'pei_variacao_nome' => $heinekenPack?->prv_nome,
                'pei_temperatura' => 'Gelada',
                'pei_fator_estoque' => 6,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 49.90,
                'pei_subtotal' => 49.90,
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p1->id,
                'pei_produto_id' => $smash->id,
                'pei_produto_nome' => $smash->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 34.90,
                'pei_subtotal' => 34.90,
                'pei_observacao' => 'Sem cebola, ponto bem passado',
            ]);

            // Pedido 2: Em Preparo (Pago via Pix)
            $p2 = Pedido::create([
                'ped_codigo' => 'PED-1002',
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => 'Carlos Eduardo',
                'ped_cliente_whatsapp' => '(11) 97412-8890',
                'ped_tipo_entrega' => 'delivery',
                'ped_bairro_id' => $bairros['Jardim América']->id,
                'ped_bairro_nome_snapshot' => 'Jardim América',
                'ped_endereco_rua' => 'Av. Independência',
                'ped_endereco_numero' => '815',
                'ped_forma_pagamento' => 'pix',
                'ped_status_pagamento' => 'pago',
                'ped_pago_em' => now()->subMinutes(16),
                'ped_status' => Pedido::STATUS_PREPARO,
                'ped_cupom_codigo' => 'BEMVINDO10',
                'ped_subtotal' => 76.80,
                'ped_desconto' => 7.68,
                'ped_taxa_entrega' => 7.00,
                'ped_total' => 76.12,
                'ped_confirmou_maioridade' => false,
                'ped_estoque_baixado' => true,
                'created_at' => now()->subMinutes(18),
                'updated_at' => now()->subMinutes(10),
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p2->id,
                'pei_produto_id' => $picanha->id,
                'pei_produto_nome' => $picanha->pro_nome,
                'pei_adicionais_json' => [['id' => 1, 'nome' => 'Bacon Extra Crocante', 'preco' => 6.00]],
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 47.90,
                'pei_subtotal' => 47.90,
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p2->id,
                'pei_produto_id' => $batata->id,
                'pei_produto_nome' => $batata->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 28.90,
                'pei_subtotal' => 28.90,
            ]);

            // Pedido 3: Saiu para Entrega (Dinheiro com troco)
            $p3 = Pedido::create([
                'ped_codigo' => 'PED-1003',
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => 'Fernanda Souza',
                'ped_cliente_whatsapp' => '(11) 96333-1204',
                'ped_tipo_entrega' => 'delivery',
                'ped_bairro_id' => $bairros['Vila Nova']->id,
                'ped_bairro_nome_snapshot' => 'Vila Nova',
                'ped_motoboy_id' => $motoboy1->id,
                'ped_motoboy_nome_snapshot' => $motoboy1->mot_nome,
                'ped_endereco_rua' => 'Rua Sete de Setembro',
                'ped_endereco_numero' => '98',
                'ped_endereco_referencia' => 'Portão azul',
                'ped_forma_pagamento' => 'dinheiro',
                'ped_troco_para' => 100.00,
                'ped_status_pagamento' => 'na_entrega',
                'ped_status' => Pedido::STATUS_ENTREGA,
                'ped_subtotal' => 70.90,
                'ped_desconto' => 0,
                'ped_taxa_entrega' => 8.00,
                'ped_total' => 78.90,
                'ped_confirmou_maioridade' => true,
                'ped_estoque_baixado' => true,
                'created_at' => now()->subMinutes(34),
                'updated_at' => now()->subMinutes(7),
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p3->id,
                'pei_produto_id' => $brahma->id,
                'pei_produto_nome' => $brahma->pro_nome,
                'pei_variacao_nome' => 'Fardo com 12 latas',
                'pei_temperatura' => 'Gelada',
                'pei_fator_estoque' => 12,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 58.90,
                'pei_subtotal' => 58.90,
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p3->id,
                'pei_produto_id' => $gelo->id,
                'pei_produto_nome' => $gelo->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 12.00,
                'pei_subtotal' => 12.00,
            ]);

            // Pedido 4: Concluído (Retirada no balcão - Cartão)
            $p4 = Pedido::create([
                'ped_codigo' => 'PED-1004',
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => 'Rafael Mendes',
                'ped_cliente_whatsapp' => '(11) 99100-5511',
                'ped_tipo_entrega' => 'retirada',
                'ped_forma_pagamento' => 'cartao_entrega',
                'ped_status_pagamento' => 'pago',
                'ped_pago_em' => now()->subMinutes(55),
                'ped_status' => Pedido::STATUS_CONCLUIDO,
                'ped_subtotal' => 47.90,
                'ped_desconto' => 0,
                'ped_taxa_entrega' => 0.00,
                'ped_total' => 47.90,
                'ped_confirmou_maioridade' => false,
                'ped_estoque_baixado' => true,
                'created_at' => now()->subMinutes(72),
                'updated_at' => now()->subMinutes(50),
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p4->id,
                'pei_produto_id' => $smash->id,
                'pei_produto_nome' => $smash->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 34.90,
                'pei_subtotal' => 34.90,
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p4->id,
                'pei_produto_id' => $coca->id,
                'pei_variacao_id' => $cocaLata?->id,
                'pei_produto_nome' => $coca->pro_nome,
                'pei_variacao_nome' => $cocaLata?->prv_nome,
                'pei_temperatura' => 'Gelada',
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 2,
                'pei_preco_unitario' => 6.50,
                'pei_subtotal' => 13.00,
            ]);

            // Pedido 5: Concluído (Combo Gin - Pix pago)
            $p5 = Pedido::create([
                'ped_codigo' => 'PED-1005',
                'ped_token_rastreio' => (string) Str::uuid(),
                'ped_cliente_nome' => 'Juliana Costa',
                'ped_cliente_whatsapp' => '(11) 98222-3344',
                'ped_tipo_entrega' => 'delivery',
                'ped_bairro_id' => $bairros['Bela Vista']->id,
                'ped_bairro_nome_snapshot' => 'Bela Vista',
                'ped_endereco_rua' => 'Rua Augusta',
                'ped_endereco_numero' => '1502',
                'ped_forma_pagamento' => 'pix',
                'ped_status_pagamento' => 'pago',
                'ped_pago_em' => now()->subHours(2),
                'ped_status' => Pedido::STATUS_CONCLUIDO,
                'ped_subtotal' => 171.90,
                'ped_desconto' => 0,
                'ped_taxa_entrega' => 9.00,
                'ped_total' => 180.90,
                'ped_confirmou_maioridade' => true,
                'ped_estoque_baixado' => true,
                'created_at' => now()->subHours(2)->subMinutes(15),
                'updated_at' => now()->subHours(1)->subMinutes(40),
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p5->id,
                'pei_produto_id' => $comboGin->id,
                'pei_produto_nome' => $comboGin->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 159.90,
                'pei_subtotal' => 159.90,
            ]);
            PedidoItem::create([
                'pei_pedido_id' => $p5->id,
                'pei_produto_id' => $gelo->id,
                'pei_produto_nome' => $gelo->pro_nome,
                'pei_fator_estoque' => 1,
                'pei_quantidade' => 1,
                'pei_preco_unitario' => 12.00,
                'pei_subtotal' => 12.00,
            ]);
        }

        // Garante vínculo de todos os registros iniciais à Loja Principal
        Categoria::whereNull('cat_loja_id')->update(['cat_loja_id' => $loja->id]);
        Produto::whereNull('pro_loja_id')->update(['pro_loja_id' => $loja->id]);
        Bairro::whereNull('bai_loja_id')->update(['bai_loja_id' => $loja->id]);
        Cupom::whereNull('cup_loja_id')->update(['cup_loja_id' => $loja->id]);
        \App\Models\Motoboy::whereNull('mot_loja_id')->update(['mot_loja_id' => $loja->id]);
        Pedido::whereNull('ped_loja_id')->update(['ped_loja_id' => $loja->id]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variacoes
     */
    private function syncVariacoes(Produto $produto, array $variacoes): void
    {
        if ($produto->variacoes()->exists()) {
            return;
        }
        foreach ($variacoes as $v) {
            ProdutoVariacao::create(array_merge($v, [
                'prv_produto_id' => $produto->id,
                'prv_ativo' => true,
            ]));
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $adicionais
     */
    private function syncAdicionais(Produto $produto, array $adicionais): void
    {
        if ($produto->adicionais()->exists()) {
            return;
        }
        foreach ($adicionais as $a) {
            ProdutoAdicional::create(array_merge($a, [
                'pra_produto_id' => $produto->id,
                'pra_ativo' => true,
            ]));
        }
    }

    /**
     * @param  array<int, int>  $sugestoesIds
     */
    private function syncUpsells(Produto $produto, array $sugestoesIds): void
    {
        if ($produto->upsells()->exists()) {
            return;
        }
        $ordem = 1;
        foreach ($sugestoesIds as $sugId) {
            if ($sugId === $produto->id) {
                continue;
            }
            ProdutoUpsell::create([
                'pru_produto_id' => $produto->id,
                'pru_sugestao_produto_id' => $sugId,
                'pru_ordem' => $ordem++,
                'pru_ativo' => true,
            ]);
        }
    }
}

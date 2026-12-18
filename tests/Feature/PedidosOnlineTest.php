<?php

namespace Tests\Feature;

use App\Jobs\NotificarStatusPedidoWhatsAppJob;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Cupom;
use App\Models\Motoboy;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\User;
use App\Services\OrderService;
use App\Services\WhatsAppService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PedidosOnlineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_vitrine_publica_carrega_com_sucesso(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Empório & Adega Express');
        $response->assertSee('Heineken Long Neck 330ml');
        $response->assertSee('Smash Burger Duplo Bacon');
    }

    public function test_exige_confirmacao_de_maioridade_para_bebida_alcoolica(): void
    {
        $heineken = Produto::where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $bairro = Bairro::firstOrFail();

        $response = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Teste Menor',
            'cliente_whatsapp' => '9281614980',
            'tipo_entrega' => 'delivery',
            'bairro_id' => $bairro->id,
            'endereco_rua' => 'Rua A',
            'endereco_numero' => '10',
            'forma_pagamento' => 'pix',
            'confirmou_maioridade' => false,
            'itens' => [
                ['produto_id' => $heineken->id, 'quantidade' => 3],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['confirmou_maioridade']);
    }

    public function test_cria_pedido_hibrido_baixa_estoque_por_pack_gera_pix_e_confirma_webhook(): void
    {
        $heineken = Produto::with('variacoes')->where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $pack6 = $heineken->variacoes->firstWhere('prv_fator_estoque', 6);
        $estoqueInicial = $heineken->pro_est_quantidade;

        $smash = Produto::with('adicionais')->where('pro_slug', 'smash-burger-duplo-bacon')->firstOrFail();
        $bacon = $smash->adicionais->first();
        $bairro = Bairro::where('bai_nome', 'Centro')->firstOrFail();

        // Subtotal esperado: 49.90 (pack 6) + 34.90 (smash) + 6.00 (bacon) = 90.80
        // Cupom BEMVINDO10 (10%) = 9.08 -> 81.72 + 5.00 entrega = 86.72
        $response = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Cliente Demo',
            'cliente_whatsapp' => '(11) 98888-7777',
            'tipo_entrega' => 'delivery',
            'bairro_id' => $bairro->id,
            'endereco_rua' => 'Av. Paulista',
            'endereco_numero' => '1000',
            'forma_pagamento' => 'pix',
            'cupom_codigo' => 'BEMVINDO10',
            'confirmou_maioridade' => true,
            'itens' => [
                [
                    'produto_id' => $heineken->id,
                    'variacao_id' => $pack6->id,
                    'temperatura' => 'Gelada',
                    'quantidade' => 1,
                ],
                [
                    'produto_id' => $smash->id,
                    'adicionais_ids' => [$bacon->id],
                    'quantidade' => 1,
                    'observacao' => 'Sem picles',
                ],
            ],
        ]);

        $response->assertCreated();
        $codigo = $response->json('codigo');
        $pedido = Pedido::where('ped_codigo', $codigo)->firstOrFail();

        $this->assertEquals(90.80, (float) $pedido->ped_subtotal);
        $this->assertEquals(9.08, (float) $pedido->ped_desconto);
        $this->assertEquals(5.00, (float) $pedido->ped_taxa_entrega);
        $this->assertEquals(86.72, (float) $pedido->ped_total);
        $this->assertEquals('pendente', $pedido->ped_status_pagamento);

        // Valida formato EMV BR Code
        $this->assertNotNull($pedido->ped_pix_payload);
        $this->assertStringStartsWith('000201', $pedido->ped_pix_payload);
        $this->assertStringContainsString('br.gov.bcb.pix', $pedido->ped_pix_payload);
        $this->assertStringContainsString('540586.72', $pedido->ped_pix_payload);

        // Valida baixa rígida de estoque usando prv_fator_estoque = 6
        $heineken->refresh();
        $this->assertEquals($estoqueInicial - 6, $heineken->pro_est_quantidade);

        // Tela de acompanhamento do cliente
        $this->get('/pedido/' . $pedido->ped_token_rastreio)
            ->assertOk()
            ->assertSee($pedido->ped_codigo);

        // Antes do Webhook, o link dinâmico do WhatsApp informa Aguardando Pix
        $wppAntes = $this->get('/pedido/' . $pedido->ped_token_rastreio . '/whatsapp');
        $wppAntes->assertRedirect();
        $this->assertStringContainsString('Aguardando%20Pix', (string) $wppAntes->headers->get('Location'));

        // Simula confirmação de pagamento via Webhook Pix
        $webhookResp = $this->postJson('/api/webhooks/pix', [
            'txid' => $pedido->ped_pix_txid,
        ]);
        $webhookResp->assertOk();
        $pedido->refresh();
        $this->assertEquals('pago', $pedido->ped_status_pagamento);
        $this->assertNotNull($pedido->ped_pago_em);

        // Após o Webhook, o mesmo link do WhatsApp reflete imediatamente "Pago às HH:mm"
        $wppDepois = $this->get('/pedido/' . $pedido->ped_token_rastreio . '/whatsapp');
        $wppDepois->assertRedirect();
        $locationDepois = (string) $wppDepois->headers->get('Location');
        $this->assertStringContainsString('Pago%20%C3%A0s%20', $locationDepois);
        $this->assertStringNotContainsString('Aguardando%20Pix', $locationDepois);
    }

    public function test_valida_troco_em_dinheiro_e_bloqueia_estoque_insuficiente(): void
    {
        $gin = Produto::where('pro_slug', 'combo-gin-tanqueray-tonicas')->firstOrFail();

        // Troco menor que total (159.90) deve falhar
        $respTroco = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Maria',
            'cliente_whatsapp' => '11999991111',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'dinheiro',
            'troco_para' => 100.00,
            'confirmou_maioridade' => true,
            'itens' => [['produto_id' => $gin->id, 'quantidade' => 1]],
        ]);
        $respTroco->assertStatus(422)->assertJsonValidationErrors(['troco_para']);

        // Quantidade acima do estoque (8 un.) deve bloquear
        $respEstoque = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Maria',
            'cliente_whatsapp' => '11999991111',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'cartao_entrega',
            'confirmou_maioridade' => true,
            'itens' => [['produto_id' => $gin->id, 'quantidade' => 20]],
        ]);
        $respEstoque->assertStatus(422)->assertJsonValidationErrors(['estoque']);
    }

    public function test_cancelamento_no_kds_estorna_estoque_automaticamente_e_rotas_admin_funcionam(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $heineken = Produto::with('variacoes')->where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $pack6 = $heineken->variacoes->firstWhere('prv_fator_estoque', 6);
        $estoqueInicial = $heineken->pro_est_quantidade;

        // Cria pedido com 1 pack de 6
        $resp = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Pedro Cancelamento',
            'cliente_whatsapp' => '11988881234',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'cartao_entrega',
            'confirmou_maioridade' => true,
            'itens' => [
                ['produto_id' => $heineken->id, 'variacao_id' => $pack6->id, 'quantidade' => 1],
            ],
        ]);
        $resp->assertCreated();
        $pedido = Pedido::where('ped_codigo', $resp->json('codigo'))->firstOrFail();

        $this->assertEquals($estoqueInicial - 6, $heineken->fresh()->pro_est_quantidade);

        // Admin cancela no KDS -> estoque deve voltar ao valor original!
        $this->actingAs($admin)
            ->patchJson("/admin/api/pedidos/{$pedido->id}/status", [
                'status' => 'cancelado',
                'motivo_cancelamento' => 'Cliente desistiu',
            ])
            ->assertOk();

        $this->assertEquals($estoqueInicial, $heineken->fresh()->pro_est_quantidade);

        // Verifica páginas administrativas essenciais
        $this->actingAs($admin)->get('/admin/kds')->assertOk();
        $this->actingAs($admin)->get('/admin/cardapio')->assertOk();
        $this->actingAs($admin)->get('/admin/operacao')->assertOk();
        $this->actingAs($admin)->get('/admin/relatorios')->assertOk();
        $this->actingAs($admin)->get("/admin/pedidos/{$pedido->id}/imprimir")->assertOk()->assertSee($pedido->ped_codigo);
    }

    public function test_api_publica_de_pedidos_e_stateless_sem_erro_csrf_e_endpoint_de_renovacao_funciona(): void
    {
        // Endpoint de renovação de token CSRF para telas autenticadas/web
        $this->getJson('/csrf-token')
            ->assertOk()
            ->assertJsonStructure(['csrf_token']);

        // Simula cliente abrindo a vitrine, depois o admin logando (regenerando sessão)
        // e o cliente finalizando pedido na API stateless sem enviar token CSRF
        $this->get('/')->assertOk();
        $this->post('/login', [
            'email' => 'admin@emporioexpress.com.br',
            'password' => 'admin123',
        ])->assertRedirect();

        $smash = Produto::where('pro_slug', 'smash-burger-duplo-bacon')->firstOrFail();

        $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Cliente Sem CSRF',
            'cliente_whatsapp' => '92981614980',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                ['produto_id' => $smash->id, 'quantidade' => 1],
            ],
        ])->assertCreated()->assertJson(['ok' => true]);
    }

    public function test_upsell_contextual_interruptor_global_e_pausa_individual_de_adicionais(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $smash = Produto::with(['adicionais', 'upsells'])->where('pro_slug', 'smash-burger-duplo-bacon')->firstOrFail();
        $gelo = Produto::where('pro_slug', 'gelo-em-cubos-filtrado-3kg')->firstOrFail();
        $batata = Produto::where('pro_slug', 'batata-frita-cheddar-bacon')->firstOrFail();

        // Upsell contextual do Smash deve sugerir Batata e NÃO Gelo
        $upsellIdsSmash = $smash->upsells->pluck('pru_sugestao_produto_id')->all();
        $this->assertContains($batata->id, $upsellIdsSmash);
        $this->assertNotContains($gelo->id, $upsellIdsSmash);

        // Toggle rápido de pausa individual em 1 adicional (pra_ativo = false)
        $bacon = $smash->adicionais->firstOrFail();
        $this->actingAs($admin)
            ->patchJson("/admin/api/adicionais/{$bacon->id}/toggle")
            ->assertOk()
            ->assertJson(['ok' => true, 'ativo' => false]);

        $this->assertFalse($bacon->fresh()->pra_ativo);

        // Mesmo que um cliente envie o ID do adicional pausado, o backend NÃO deve cobrá-lo
        $resp = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Teste Adicional Pausado',
            'cliente_whatsapp' => '92981614980',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                [
                    'produto_id' => $smash->id,
                    'adicionais_ids' => [$bacon->id],
                    'quantidade' => 1,
                ],
            ],
        ])->assertCreated();

        $pedido = Pedido::where('ped_codigo', $resp->json('codigo'))->firstOrFail();
        $this->assertEquals((float) $smash->pro_preco, (float) $pedido->ped_total);

        // Toggle rápido de Adicionais Pagos e Upsell Global no produto
        $this->actingAs($admin)
            ->patchJson("/admin/api/produtos/{$smash->id}/toggle-adicionais")
            ->assertOk()
            ->assertJson(['ok' => true, 'permite_adicionais' => false]);

        $this->actingAs($admin)
            ->patchJson("/admin/api/produtos/{$gelo->id}/toggle-upsell")
            ->assertOk()
            ->assertJson(['ok' => true, 'destaque_upsell' => false]);
    }

    public function test_editar_produto_preserva_ids_de_variacoes_e_adicionais_e_protege_historico_de_pedidos(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $heineken = Produto::with('variacoes')->where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $idsAntes = $heineken->variacoes->pluck('id')->all();
        $pack6 = $heineken->variacoes->firstWhere('prv_fator_estoque', 6);

        // Cria um pedido usando o pack6 para gerar histórico em pedido_itens
        $resp = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Cliente Histórico',
            'cliente_whatsapp' => '92981614980',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'confirmou_maioridade' => true,
            'itens' => [
                ['produto_id' => $heineken->id, 'variacao_id' => $pack6->id, 'quantidade' => 1],
            ],
        ])->assertCreated();
        $pedido = Pedido::with('itens')->where('ped_codigo', $resp->json('codigo'))->firstOrFail();
        $itemPedidoId = $pedido->itens->first()->id;

        // Edita o produto (ex: altera preço e desmarca upsells) usando o formulário estruturado
        $variacoesPayload = $heineken->variacoes->map(fn ($v) => [
            'id' => $v->id,
            'nome' => $v->prv_nome,
            'preco' => (float) $v->prv_preco,
            'fator_estoque' => $v->prv_fator_estoque,
            'ativo' => '1',
        ])->values()->all();

        $this->actingAs($admin)
            ->put("/admin/cardapio/produtos/{$heineken->id}", [
                'categoria_id' => $heineken->pro_categoria_id,
                'nome' => $heineken->pro_nome,
                'descricao' => 'Descrição atualizada',
                'preco' => 9.50,
                'est_quantidade' => $heineken->pro_est_quantidade,
                'ativo' => '1',
                'controlar_estoque' => '1',
                'exige_maioridade' => '1',
                'permite_temperatura' => '1',
                'variacoes_estruturado' => '1',
                'variacoes' => $variacoesPayload,
                'upsells_sync' => '1',
            ])
            ->assertRedirect();

        // Os IDs das variações DEVEM permanecer idênticos!
        $idsDepois = $heineken->fresh('variacoes')->variacoes->pluck('id')->all();
        $this->assertEquals($idsAntes, $idsDepois);

        // Se o admin remover o pack6 (que já tem pedido histórico), ele deve ser soft-disabled (prv_ativo=false) sem zerar pedido_itens.pei_variacao_id!
        $semPack6 = array_values(array_filter($variacoesPayload, fn ($v) => $v['id'] !== $pack6->id));
        $this->actingAs($admin)
            ->put("/admin/cardapio/produtos/{$heineken->id}", [
                'categoria_id' => $heineken->pro_categoria_id,
                'nome' => $heineken->pro_nome,
                'preco' => 9.50,
                'est_quantidade' => $heineken->pro_est_quantidade,
                'ativo' => '1',
                'controlar_estoque' => '1',
                'exige_maioridade' => '1',
                'permite_temperatura' => '1',
                'variacoes_estruturado' => '1',
                'variacoes' => $semPack6,
            ])
            ->assertRedirect();

        $this->assertFalse($pack6->fresh()->prv_ativo);
        $this->assertEquals($pack6->id, \App\Models\PedidoItem::findOrFail($itemPedidoId)->pei_variacao_id);
    }

    public function test_campo_cupom_fica_oculto_no_carrinho_quando_nao_ha_cupons_disponiveis(): void
    {
        // Com cupons ativos no seeder, o campo aparece
        $this->get('/')
            ->assertOk()
            ->assertSee('Cupom de desconto')
            ->assertSee('id="inputCupom"', false);

        // Desativa todos os cupons -> faixa e input de cupom no carrinho devem sumir
        \App\Models\Cupom::query()->update(['cup_ativo' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Cupom de desconto')
            ->assertDontSee('id="inputCupom"', false);

        // Cupom ativo porém com limite de uso esgotado também não deve habilitar a caixa
        $cupom = \App\Models\Cupom::firstOrFail();
        $cupom->update(['cup_ativo' => true, 'cup_uso_maximo' => 5, 'cup_usos_atual' => 5]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Cupom de desconto')
            ->assertDontSee('id="inputCupom"', false);
    }

    public function test_upload_otimizado_de_imagem_preserva_foto_em_edicoes_e_limpa_arquivo_antigo(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $smash = Produto::where('pro_slug', 'smash-burger-duplo-bacon')->firstOrFail();

        // 1. Envia primeira foto (1200x900) -> deve otimizar e salvar em /storage/produtos/...
        $foto1 = UploadedFile::fake()->image('burger.jpg', 1200, 900);
        $this->actingAs($admin)
            ->put("/admin/cardapio/produtos/{$smash->id}", [
                'categoria_id' => $smash->pro_categoria_id,
                'nome' => $smash->pro_nome,
                'preco' => 35.90,
                'ativo' => '1',
                'imagem_url' => $smash->pro_imagem_url,
                'imagem_upload' => $foto1,
            ])
            ->assertRedirect();

        $urlFoto1 = $smash->fresh()->pro_imagem_url;
        $this->assertNotNull($urlFoto1);
        $this->assertStringStartsWith('/storage/produtos/', $urlFoto1);
        $pathFoto1 = substr($urlFoto1, strlen('/storage/'));
        Storage::disk('public')->assertExists($pathFoto1);

        // 2. Edita apenas o preço mantendo imagem_url atual -> foto enviada DEVE ser preservada
        $this->actingAs($admin)
            ->put("/admin/cardapio/produtos/{$smash->id}", [
                'categoria_id' => $smash->pro_categoria_id,
                'nome' => $smash->pro_nome,
                'preco' => 36.90,
                'ativo' => '1',
                'imagem_url' => $urlFoto1,
            ])
            ->assertRedirect();

        $this->assertEquals($urlFoto1, $smash->fresh()->pro_imagem_url);
        Storage::disk('public')->assertExists($pathFoto1);

        // 3. Troca por uma segunda foto -> foto antiga deve ser removida (zero órfãos)
        $foto2 = UploadedFile::fake()->image('burger2.png', 1000, 1000);
        $this->actingAs($admin)
            ->put("/admin/cardapio/produtos/{$smash->id}", [
                'categoria_id' => $smash->pro_categoria_id,
                'nome' => $smash->pro_nome,
                'preco' => 36.90,
                'ativo' => '1',
                'imagem_url' => $urlFoto1,
                'imagem_upload' => $foto2,
            ])
            ->assertRedirect();

        $urlFoto2 = $smash->fresh()->pro_imagem_url;
        $this->assertNotEquals($urlFoto1, $urlFoto2);
        Storage::disk('public')->assertMissing($pathFoto1);
        Storage::disk('public')->assertExists(substr((string) $urlFoto2, strlen('/storage/')));
    }

    public function test_upload_de_logo_png_da_loja_exibe_na_vitrine_e_comanda_e_permite_remocao(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $loja = \App\Models\ConfiguracaoLoja::atual();
        $pedido = Pedido::firstOrFail();

        $payloadBase = [
            'nome_loja' => $loja->col_nome_loja,
            'subtitulo' => $loja->col_subtitulo,
            'telefone_whatsapp' => $loja->col_telefone_whatsapp,
            'endereco_loja' => $loja->col_endereco_loja,
            'horario_funcionamento' => $loja->col_horario_funcionamento,
            'tempo_preparo_min' => $loja->col_tempo_preparo_min,
            'tempo_preparo_max' => $loja->col_tempo_preparo_max,
            'pedido_minimo' => $loja->col_pedido_minimo,
            'pix_chave' => $loja->col_pix_chave,
            'pix_titular' => $loja->col_pix_titular,
            'pix_cidade' => $loja->col_pix_cidade,
            'aberta' => '1',
            'aceita_retirada' => '1',
            'exibir_upsell' => '1',
        ];

        // 1. Envia logo em PNG -> deve salvar em /storage/loja/... como .png
        $logoPng = UploadedFile::fake()->image('minha-logo.png', 700, 700);
        $this->actingAs($admin)
            ->put('/admin/operacao/loja', array_merge($payloadBase, ['logo_upload' => $logoPng]))
            ->assertRedirect();

        $logoUrl = $loja->fresh()->col_logo;
        $this->assertNotNull($logoUrl);
        $this->assertStringStartsWith('/storage/loja/', $logoUrl);
        $this->assertStringEndsWith('.png', $logoUrl);
        $logoPath = substr($logoUrl, strlen('/storage/'));
        Storage::disk('public')->assertExists($logoPath);

        // 2. Deve aparecer na vitrine pública e no topo da comanda térmica
        $this->get('/')->assertOk()->assertSee($logoUrl);
        $this->actingAs($admin)
            ->get("/admin/pedidos/{$pedido->id}/imprimir")
            ->assertOk()
            ->assertSee($logoUrl);

        // 3. Remover logo limpa arquivo do disco e zera col_logo
        $this->actingAs($admin)
            ->put('/admin/operacao/loja', array_merge($payloadBase, ['remover_logo' => '1']))
            ->assertRedirect();

        $this->assertNull($loja->fresh()->col_logo);
        Storage::disk('public')->assertMissing($logoPath);
    }

    public function test_operacao_bairros_permite_pausar_ativar_e_alterar_registro_sem_perder_estado(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $centro = Bairro::where('bai_nome', 'Centro')->firstOrFail();
        $this->assertTrue($centro->bai_ativo);

        // 1. Pausar bairro via toggle dedicado -> deve persistir bai_ativo=false e sair da vitrine
        $this->actingAs($admin)
            ->patch("/admin/operacao/bairros/{$centro->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($centro->fresh()->bai_ativo);
        $this->actingAs($admin)->get('/admin/operacao')->assertOk()->assertSee('Pausado');

        // 2. Alterar bairro via modal (nome, zona, taxa, tempo e reativar status)
        $this->actingAs($admin)
            ->put("/admin/operacao/bairros/{$centro->id}", [
                'nome' => 'Centro Histórico',
                'zona' => 'Sul',
                'taxa_entrega' => 6.50,
                'tempo_estimado_min' => 28,
                'ativo' => '1',
            ])
            ->assertRedirect();

        $atualizado = $centro->fresh();
        $this->assertEquals('Centro Histórico', $atualizado->bai_nome);
        $this->assertEquals('Sul', $atualizado->bai_zona);
        $this->assertEquals(6.50, (float) $atualizado->bai_taxa_entrega);
        $this->assertEquals(28, $atualizado->bai_tempo_estimado_min);
        $this->assertTrue($atualizado->bai_ativo);
    }

    public function test_operacao_cupons_permite_alterar_registro_preserva_usos_e_valida_percentual(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $cupom = Cupom::firstOrFail();
        $cupom->update(['cup_usos_atual' => 7, 'cup_ativo' => true]);

        // 1. Página /admin/operacao deve exibir botão de alteração e modal de cupom, sem lixeira de cupons
        $this->actingAs($admin)
            ->get('/admin/operacao')
            ->assertOk()
            ->assertSee('modalEditarCupom')
            ->assertDontSee('Remover cupom?');

        // 2. Bloqueia desconto percentual acima de 100%
        $this->actingAs($admin)
            ->put("/admin/operacao/cupons/{$cupom->id}", [
                'codigo' => 'vip150',
                'tipo' => 'percentual',
                'valor' => 150,
                'pedido_minimo' => 10,
                'ativo' => '1',
            ])
            ->assertSessionHasErrors('valor');

        // 3. Alteração válida atualiza campos operacionais, normaliza código e preserva cup_usos_atual
        $validade = now()->addDays(15)->format('Y-m-d\TH:i');
        $this->actingAs($admin)
            ->put("/admin/operacao/cupons/{$cupom->id}", [
                'codigo' => '  festa20  ',
                'tipo' => 'fixo',
                'valor' => 20.00,
                'pedido_minimo' => 60.00,
                'uso_maximo' => 50,
                'valido_ate' => $validade,
                'ativo' => '0',
            ])
            ->assertRedirect();

        $atualizado = $cupom->fresh();
        $this->assertEquals('FESTA20', $atualizado->cup_codigo);
        $this->assertEquals('fixo', $atualizado->cup_tipo);
        $this->assertEquals(20.00, (float) $atualizado->cup_valor);
        $this->assertEquals(60.00, (float) $atualizado->cup_pedido_minimo);
        $this->assertEquals(50, $atualizado->cup_uso_maximo);
        $this->assertEquals(7, $atualizado->cup_usos_atual);
        $this->assertNotNull($atualizado->cup_valido_ate);
        $this->assertFalse($atualizado->cup_ativo);
    }

    public function test_gestao_motoboys_com_foto_vinculo_delivery_comanda_e_rastreio_publico(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();

        // 1. Cadastrar motoboy com foto em /admin/operacao
        $foto = UploadedFile::fake()->image('entregador.png', 600, 600);
        $this->actingAs($admin)
            ->post('/admin/operacao/motoboys', [
                'nome' => 'Diego Alves',
                'telefone' => '(11) 99988-7766',
                'documento' => '123.456.789-00',
                'veiculo_tipo' => 'moto',
                'veiculo_modelo' => 'Honda Biz 125 Azul',
                'veiculo_placa' => 'def-4g56',
                'foto_upload' => $foto,
            ])
            ->assertRedirect();

        $motoboy = Motoboy::where('mot_nome', 'Diego Alves')->firstOrFail();
        $this->assertEquals('DEF-4G56', $motoboy->mot_veiculo_placa);
        $this->assertTrue($motoboy->mot_ativo);
        $this->assertNotNull($motoboy->mot_foto);
        $this->assertStringStartsWith('/storage/motoboys/', $motoboy->mot_foto);
        $fotoPath = substr($motoboy->mot_foto, strlen('/storage/'));
        Storage::disk('public')->assertExists($fotoPath);

        // 2. Tela /admin/operacao exibe grid Motoboys, modalEditarMotoboy e botão Criar em Bairros
        $this->actingAs($admin)
            ->get('/admin/operacao')
            ->assertOk()
            ->assertSee('Diego Alves')
            ->assertSee('modalEditarMotoboy')
            ->assertSee('Criar');

        // 3. Vincular motoboy a pedido Delivery via KDS (status + motoboy_id)
        $pedidoDelivery = Pedido::where('ped_tipo_entrega', 'delivery')->firstOrFail();
        $this->actingAs($admin)
            ->patchJson("/admin/api/pedidos/{$pedidoDelivery->id}/status", [
                'status' => 'entrega',
                'motoboy_id' => $motoboy->id,
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'entrega',
                'motoboy_id' => $motoboy->id,
                'motoboy_nome' => 'Diego Alves',
            ]);

        // 4. Bloqueia vincular motoboy em pedido Retirada
        $pedidoRetirada = Pedido::where('ped_tipo_entrega', 'retirada')->firstOrFail();
        $this->actingAs($admin)
            ->patchJson("/admin/api/pedidos/{$pedidoRetirada->id}/motoboy", [
                'motoboy_id' => $motoboy->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('motoboy_id');

        // 5. Comanda térmica exibe o entregador e placa
        $this->actingAs($admin)
            ->get("/admin/pedidos/{$pedidoDelivery->id}/imprimir")
            ->assertOk()
            ->assertSee('Diego Alves')
            ->assertSee('DEF-4G56');

        // 6. Tela de acompanhamento e API pública exibem foto/nome/veículo sem vazar telefone pessoal ou CPF
        $this->get("/pedido/{$pedidoDelivery->ped_token_rastreio}")
            ->assertOk()
            ->assertSee('Diego Alves')
            ->assertSee($motoboy->mot_foto)
            ->assertDontSee('(11) 99988-7766')
            ->assertDontSee('123.456.789-00');

        $this->getJson("/api/pedidos/{$pedidoDelivery->ped_token_rastreio}/status")
            ->assertOk()
            ->assertJsonPath('motoboy.nome', 'Diego Alves')
            ->assertJsonPath('motoboy.foto', $motoboy->mot_foto)
            ->assertJsonPath('motoboy.placa', 'DEF-4G56');

        // 7. Pausar motoboy impede atribuí-lo a outro pedido Delivery
        $this->actingAs($admin)
            ->patch("/admin/operacao/motoboys/{$motoboy->id}/toggle")
            ->assertRedirect();
        $this->assertFalse($motoboy->fresh()->mot_ativo);

        $this->actingAs($admin)
            ->patchJson("/admin/api/pedidos/{$pedidoDelivery->id}/motoboy", [
                'motoboy_id' => $motoboy->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('motoboy_id');

        // 8. Editar motoboy removendo foto atual apaga o arquivo antigo e reativa status
        $this->actingAs($admin)
            ->put("/admin/operacao/motoboys/{$motoboy->id}", [
                'nome' => 'Diego Alves Jr',
                'telefone' => '(11) 99988-0000',
                'veiculo_tipo' => 'moto',
                'veiculo_modelo' => 'Honda CG 160',
                'veiculo_placa' => 'GHI-7J89',
                'remover_foto' => '1',
                'ativo' => '1',
            ])
            ->assertRedirect();

        $atualizado = $motoboy->fresh();
        $this->assertEquals('Diego Alves Jr', $atualizado->mot_nome);
        $this->assertNull($atualizado->mot_foto);
        $this->assertTrue($atualizado->mot_ativo);
        Storage::disk('public')->assertMissing($fotoPath);
    }

    public function test_gestao_categorias_no_cardapio_permite_criar_editar_pausar_e_oculta_na_vitrine(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();

        // 1. Cadastrar nova categoria
        $this->actingAs($admin)
            ->post('/admin/cardapio/categorias', [
                'nome' => 'Vinhos Especiais',
                'icone' => 'bi-star-fill',
                'ordem' => 9,
            ])
            ->assertRedirect(route('admin.cardapio.index', ['aba' => 'categorias']));

        $categoria = Categoria::where('cat_nome', 'Vinhos Especiais')->firstOrFail();
        $this->assertTrue($categoria->cat_ativa);
        $this->assertEquals(9, $categoria->cat_ordem);
        $this->assertEquals('bi-star-fill', $categoria->cat_icone);

        // 2. Tela /admin/cardapio?aba=categorias exibe grid e modal único de alteração
        $this->actingAs($admin)
            ->get('/admin/cardapio?aba=categorias')
            ->assertOk()
            ->assertSee('Vinhos Especiais')
            ->assertSee('modalEditarCategoria')
            ->assertSee('buscaProduto');

        // 3. Alterar categoria via modal (nome, ícone, ordem e status)
        $this->actingAs($admin)
            ->put("/admin/cardapio/categorias/{$categoria->id}", [
                'nome' => 'Vinhos & Espumantes',
                'icone' => 'bi-cup-straw',
                'ordem' => 3,
                'ativo' => '1',
            ])
            ->assertRedirect(route('admin.cardapio.index', ['aba' => 'categorias']));

        $categoria->refresh();
        $this->assertEquals('Vinhos & Espumantes', $categoria->cat_nome);
        $this->assertEquals('bi-cup-straw', $categoria->cat_icone);
        $this->assertEquals(3, $categoria->cat_ordem);
        $this->assertTrue($categoria->cat_ativa);

        // 4. Pausar uma categoria com produtos ativos deve ocultá-la imediatamente da vitrine pública
        $catCervejas = Categoria::where('cat_nome', 'like', '%Cerveja%')->firstOrFail();
        $this->get('/')->assertOk()->assertSee($catCervejas->cat_nome);

        $this->actingAs($admin)
            ->patch("/admin/cardapio/categorias/{$catCervejas->id}/toggle")
            ->assertRedirect(route('admin.cardapio.index', ['aba' => 'categorias']));

        $this->assertFalse($catCervejas->fresh()->cat_ativa);
        $this->get('/')->assertOk()->assertDontSee($catCervejas->cat_nome);

        // 5. Reativar traz de volta à vitrine pública
        $this->actingAs($admin)
            ->patch("/admin/cardapio/categorias/{$catCervejas->id}/toggle")
            ->assertRedirect(route('admin.cardapio.index', ['aba' => 'categorias']));

        $this->assertTrue($catCervejas->fresh()->cat_ativa);
        $this->get('/')->assertOk()->assertSee($catCervejas->cat_nome);
    }

    public function test_som_kds_ativo_por_padrao_e_toggle_pedido_minimo_na_vitrine_e_checkout(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();

        // 1. KDS inicia com botão Som Ativo por padrão
        $this->actingAs($admin)
            ->get('/admin/kds')
            ->assertOk()
            ->assertSee('Som Ativo');

        // 2. Com col_exibir_pedido_minimo = true, vitrine exibe "Pedido mínimo:" e checkout bloqueia abaixo de R$ 20
        $loja = \App\Models\ConfiguracaoLoja::atual();
        $loja->update(['col_pedido_minimo' => 25.00, 'col_exibir_pedido_minimo' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Pedido mínimo: R$ 25,00');

        $agua = Produto::where('pro_slug', 'agua-mineral-sem-gas-500ml')->firstOrFail();
        $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Teste Mínimo',
            'cliente_whatsapp' => '11999990000',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                ['produto_id' => $agua->id, 'quantidade' => 1],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('subtotal');

        // 3. Pausar Pedido Mínimo via /admin/operacao/loja oculta mensagem e libera pedido, preservando R$ 25,00
        $this->actingAs($admin)
            ->put('/admin/operacao/loja', [
                'nome_loja' => $loja->col_nome_loja,
                'subtitulo' => $loja->col_subtitulo,
                'telefone_whatsapp' => $loja->col_telefone_whatsapp,
                'endereco_loja' => $loja->col_endereco_loja,
                'horario_funcionamento' => $loja->col_horario_funcionamento,
                'tempo_preparo_min' => $loja->col_tempo_preparo_min,
                'tempo_preparo_max' => $loja->col_tempo_preparo_max,
                'pedido_minimo' => 25.00,
                'pix_chave' => $loja->col_pix_chave,
                'pix_titular' => $loja->col_pix_titular,
                'pix_cidade' => $loja->col_pix_cidade,
                'aberta' => '1',
                'aceita_retirada' => '1',
                'exibir_upsell' => '1',
                // exibir_pedido_minimo omitido -> false
            ])
            ->assertRedirect();

        $lojaFresh = $loja->fresh();
        $this->assertFalse($lojaFresh->col_exibir_pedido_minimo);
        $this->assertEquals(25.00, (float) $lojaFresh->col_pedido_minimo);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Pedido mínimo:');

        $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Teste Sem Mínimo',
            'cliente_whatsapp' => '11999990000',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                ['produto_id' => $agua->id, 'quantidade' => 1],
            ],
        ])->assertCreated();
    }

    public function test_crud_usuarios_com_foto_bloqueio_inativo_e_rbac_atendente_vs_administrador(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();

        // 1. Admin cadastra novo Atendente com foto em /admin/operacao/usuarios
        $foto = UploadedFile::fake()->image('atendente.png', 500, 500);
        $this->actingAs($admin)
            ->post('/admin/operacao/usuarios', [
                'name' => 'Carla Balcão',
                'email' => 'carla@emporioexpress.com.br',
                'password' => 'segredo123',
                'use_tipo' => User::TIPO_ATENDENTE,
                'foto_upload' => $foto,
            ])
            ->assertRedirect();

        $carla = User::where('email', 'carla@emporioexpress.com.br')->firstOrFail();
        $this->assertEquals(User::TIPO_ATENDENTE, $carla->use_tipo);
        $this->assertEquals(User::STATUS_ATIVO, $carla->use_status);
        $this->assertNotNull($carla->use_foto);
        $this->assertStringStartsWith('/storage/usuarios/', $carla->use_foto);
        $fotoPath = substr($carla->use_foto, strlen('/storage/'));
        Storage::disk('public')->assertExists($fotoPath);

        // 2. RBAC: Atendente acessa KDS, Cardápio e toggle-aberta (regra atual), mas é bloqueada em Operação e Relatórios
        $this->actingAs($carla)
            ->get('/admin/kds')
            ->assertOk()
            ->assertSee('KDS Pedidos')
            ->assertSee('Cardápio &amp; Estoque', false)
            ->assertDontSee('Operação, Bairros &amp; Cupons', false)
            ->assertDontSee('Relatórios');

        $this->actingAs($carla)->get('/admin/cardapio')->assertOk();
        $this->actingAs($carla)->postJson('/admin/api/loja/toggle-aberta')->assertOk();

        $this->actingAs($carla)
            ->get('/admin/operacao')
            ->assertRedirect(route('admin.kds'));
        $this->actingAs($carla)
            ->get('/admin/relatorios')
            ->assertRedirect(route('admin.kds'));
        $this->actingAs($carla)
            ->getJson('/admin/operacao')
            ->assertStatus(403);

        // 3. Autoproteção: admin não pode inativar a si mesmo
        $this->actingAs($admin)
            ->patch("/admin/operacao/usuarios/{$admin->id}/toggle")
            ->assertRedirect();
        $this->assertTrue($admin->fresh()->isAtivo());

        // 4. Admin inativa Carla -> bloqueia login e derruba acesso ativo imediatamente
        $this->actingAs($admin)
            ->patch("/admin/operacao/usuarios/{$carla->id}/toggle")
            ->assertRedirect();
        $this->assertFalse($carla->fresh()->isAtivo());

        $this->actingAs($carla->fresh())
            ->get('/admin/kds')
            ->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'carla@emporioexpress.com.br',
            'password' => 'segredo123',
        ])->assertSessionHasErrors('email');

        // 5. Admin edita Carla removendo foto, promovendo para Administrador e reativando -> passa a acessar Operação e Relatórios
        $this->actingAs($admin)
            ->put("/admin/operacao/usuarios/{$carla->id}", [
                'name' => 'Carla Gerente',
                'email' => 'carla@emporioexpress.com.br',
                'use_tipo' => User::TIPO_ADMINISTRADOR,
                'use_status' => User::STATUS_ATIVO,
                'remover_foto' => '1',
            ])
            ->assertRedirect();

        $carlaAtualizada = $carla->fresh();
        $this->assertEquals('Carla Gerente', $carlaAtualizada->name);
        $this->assertTrue($carlaAtualizada->isAdministrador());
        $this->assertTrue($carlaAtualizada->isAtivo());
        $this->assertNull($carlaAtualizada->use_foto);
        Storage::disk('public')->assertMissing($fotoPath);

        $this->actingAs($carlaAtualizada)->get('/admin/operacao')->assertOk();
        $this->actingAs($carlaAtualizada)->get('/admin/relatorios')->assertOk();
    }

    public function test_gestao_multi_loja_admin_unico_isolamento_total_e_atendente_restrito_a_sua_loja(): void
    {
        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $loja1 = \App\Models\ConfiguracaoLoja::principal();
        $qtdBairrosLoja1 = Bairro::where('bai_loja_id', $loja1->id)->count();

        // 1. Mesmo login Administrador cria uma 2ª loja copiando bairros da loja atual
        $this->actingAs($admin)
            ->post('/admin/lojas', [
                'nome_loja' => 'Pizzaria Bella Massa',
                'slug' => 'pizzaria-bella-massa',
                'subtitulo' => 'Forno a lenha',
                'telefone_whatsapp' => '5592999998888',
                'endereco_loja' => 'Av. Constantino Nery, 500',
                'horario_funcionamento' => '18:00 às 23:30',
                'tempo_preparo_min' => 30,
                'tempo_preparo_max' => 50,
                'pedido_minimo' => 15.00,
                'exibir_pedido_minimo' => '1',
                'pix_chave' => 'pix@bellamassa.com.br',
                'pix_titular' => 'BELLA MASSA LTDA',
                'pix_cidade' => 'MANAUS',
                'aberta' => '1',
                'aceita_retirada' => '1',
                'exibir_upsell' => '1',
                'copiar_bairros' => '1',
            ])
            ->assertRedirect(route('admin.lojas.index'));

        $loja2 = \App\Models\ConfiguracaoLoja::where('col_slug', 'pizzaria-bella-massa')->firstOrFail();
        $this->assertTrue($loja2->col_ativa);
        $this->assertFalse($loja2->col_padrao);
        $this->assertEquals($qtdBairrosLoja1, Bairro::where('bai_loja_id', $loja2->id)->count());

        // 2. Administrador alterna contexto para Loja 2 (sem precisar criar outro login Admin!)
        $this->actingAs($admin)
            ->post('/admin/lojas/selecionar', [
                'loja_id' => $loja2->id,
                'destino' => 'cardapio',
            ])
            ->assertRedirect(route('admin.cardapio.index'));

        // Cardápio da Loja 2 começa isolado (não mostra Heineken da Loja 1)
        $this->actingAs($admin)
            ->get('/admin/cardapio')
            ->assertOk()
            ->assertDontSee('Heineken Long Neck 330ml');

        // 3. Admin cria categoria e produto exclusivos da Loja 2
        $this->actingAs($admin)
            ->post('/admin/cardapio/categorias', [
                'nome' => 'Pizzas Tradicionais',
                'icone' => 'bi-fire',
                'ordem' => 1,
            ])
            ->assertRedirect();

        $catPizza = Categoria::where('cat_loja_id', $loja2->id)->where('cat_nome', 'Pizzas Tradicionais')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/cardapio/produtos', [
                'categoria_id' => $catPizza->id,
                'nome' => 'Pizza Calabresa Grande',
                'preco' => 54.90,
                'ativo' => '1',
            ])
            ->assertRedirect();

        $pizza = Produto::where('pro_loja_id', $loja2->id)->where('pro_nome', 'Pizza Calabresa Grande')->firstOrFail();

        // 4. Vitrine "/" continua abrindo Loja Principal (Loja 1) e "/loja/pizzaria-bella-massa" abre Loja 2 isolada
        $this->get('/')
            ->assertOk()
            ->assertSee($loja1->col_nome_loja)
            ->assertDontSee('Pizza Calabresa Grande');

        $this->get('/loja/pizzaria-bella-massa')
            ->assertOk()
            ->assertSee('Pizzaria Bella Massa')
            ->assertSee('Pizza Calabresa Grande')
            ->assertDontSee('Heineken Long Neck 330ml');

        // 5. Checkout na Loja 2 rejeita produto da Loja 1 (isolamento rígido contra vazamento entre lojas)
        $produtoLoja1 = Produto::where('pro_loja_id', $loja1->id)->firstOrFail();
        $this->postJson('/api/pedidos', [
            'loja_id' => $loja2->id,
            'cliente_nome' => 'Cliente Teste',
            'cliente_whatsapp' => '92999991111',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                ['produto_id' => $produtoLoja1->id, 'quantidade' => 1],
            ],
        ])->assertStatus(422);

        // Checkout válido na Loja 2 cria pedido vinculado à ped_loja_id = loja2.id
        $respPedido2 = $this->postJson('/api/pedidos', [
            'loja_id' => $loja2->id,
            'cliente_nome' => 'Cliente Pizza',
            'cliente_whatsapp' => '92999992222',
            'tipo_entrega' => 'retirada',
            'forma_pagamento' => 'pix',
            'itens' => [
                ['produto_id' => $pizza->id, 'quantidade' => 1],
            ],
        ])->assertCreated();

        $pedidoLoja2 = Pedido::where('ped_codigo', $respPedido2->json('codigo'))->firstOrFail();
        $this->assertEquals($loja2->id, $pedidoLoja2->ped_loja_id);

        // 6. KDS da Loja 2 mostra apenas pedidos da Loja 2 (e KDS da Loja 1 não vê pedido da Loja 2)
        $this->actingAs($admin)
            ->getJson('/admin/api/pedidos/poll')
            ->assertOk()
            ->assertJsonPath('loja_id', $loja2->id)
            ->assertJsonFragment(['codigo' => $pedidoLoja2->ped_codigo]);

        // Atendente da Loja 1 fica travado na Loja 1 (não vê o pedido da Loja 2 nem acessa /admin/lojas)
        $atendenteLoja1 = User::where('email', 'atendente@emporioexpress.com.br')->firstOrFail();
        $this->actingAs($atendenteLoja1)
            ->get('/admin/lojas')
            ->assertRedirect(route('admin.kds'));

        $this->actingAs($atendenteLoja1)
            ->getJson('/admin/api/pedidos/poll')
            ->assertOk()
            ->assertJsonPath('loja_id', $loja1->id)
            ->assertJsonMissing(['codigo' => $pedidoLoja2->ped_codigo]);
    }

    public function test_whatsapp_observer_dispara_jobs_por_etapa_e_evita_duplicidade_na_entrega(): void
    {
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.url' => 'http://127.0.0.1:8080',
            'services.whatsapp.key' => 'chave-teste',
            'services.whatsapp.instance' => 'pedidos_dev',
        ]);

        Queue::fake();

        $heineken = Produto::where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $centro = Bairro::where('bai_nome', 'Centro')->firstOrFail();

        // 1. Criar pedido Pix -> dispara evento 'novo' na fila 'whatsapp'
        $resp = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Joana Silva',
            'cliente_whatsapp' => '(92) 98161-4980',
            'tipo_entrega' => 'delivery',
            'bairro_id' => $centro->id,
            'endereco_rua' => 'Rua Teste',
            'endereco_numero' => '100',
            'forma_pagamento' => 'pix',
            'confirmou_maioridade' => true,
            'itens' => [
                ['produto_id' => $heineken->id, 'quantidade' => 3],
            ],
        ])->assertCreated();

        $pedido = Pedido::where('ped_codigo', $resp->json('codigo'))->firstOrFail();

        Queue::assertPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $job) use ($pedido) {
            return $job->pedido->id === $pedido->id
                && $job->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_NOVO
                && $job->queue === 'whatsapp';
        });

        // 2. Confirmação de Pix via webhook -> dispara 'pagamento_aprovado'
        $orderService = app(OrderService::class);
        $orderService->confirmarPagamentoPixPorTxid($pedido->ped_pix_txid);

        Queue::assertPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $job) use ($pedido) {
            return $job->pedido->id === $pedido->id
                && $job->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_PAGAMENTO_APROVADO;
        });

        // 3. Mudança de status no KDS -> dispara 'preparo'
        $orderService->atualizarStatus($pedido->fresh(), Pedido::STATUS_PREPARO);

        Queue::assertPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $job) use ($pedido) {
            return $job->pedido->id === $pedido->id
                && $job->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_PREPARO;
        });

        // 4. Pedido pago na entrega concluído -> dispara APENAS 'concluido' (sem duplicar 'pagamento_aprovado')
        $pedidoDinheiro = Pedido::where('ped_status_pagamento', 'na_entrega')->firstOrFail();
        $orderService->atualizarStatus($pedidoDinheiro, Pedido::STATUS_CONCLUIDO);

        Queue::assertPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $job) use ($pedidoDinheiro) {
            return $job->pedido->id === $pedidoDinheiro->id
                && $job->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_CONCLUIDO;
        });

        Queue::assertNotPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $job) use ($pedidoDinheiro) {
            return $job->pedido->id === $pedidoDinheiro->id
                && $job->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_PAGAMENTO_APROVADO;
        });
    }

    public function test_whatsapp_service_apikey_circuit_breaker_jid_job_e_monitoramento(): void
    {
        Cache::flush();

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.url' => 'http://127.0.0.1:8080',
            'services.whatsapp.key' => 'segredo-evo',
            'services.whatsapp.instance' => 'pedidos_dev',
            'services.whatsapp.alert_webhook_url' => 'http://alerts.local/webhook',
        ]);

        Http::fake([
            'http://127.0.0.1:8080/instance/connectionState/pedidos_dev' => Http::sequence()
                ->push(['instance' => ['state' => 'open']], 200)
                ->push(['instance' => ['state' => 'close']], 200),
            'http://127.0.0.1:8080/chat/whatsappNumbers/pedidos_dev' => Http::response([
                ['exists' => true, 'jid' => '559281614980@s.whatsapp.net', 'number' => '559281614980'],
            ], 200),
            'http://127.0.0.1:8080/message/sendText/pedidos_dev' => Http::response([
                'key' => ['id' => 'MSG-001'],
            ], 201),
            'http://alerts.local/webhook' => Http::response(['ok' => true], 200),
        ]);

        $service = new WhatsAppService();

        // 1. Circuit breaker (cache 30s) + header 'apikey' (sem Bearer)
        $this->assertTrue($service->isConnected());
        $this->assertTrue($service->isConnected()); // vem do cache, não faz 2ª requisição HTTP

        // 2. Resolução do número brasileiro (9º dígito -> dígitos limpos) + cache de 30 dias
        $jid1 = $service->resolveBrazilianJid('(92) 98161-4980');
        $jid2 = $service->resolveBrazilianJid('(92) 98161-4980');
        $this->assertEquals('559281614980', $jid1);
        $this->assertEquals($jid1, $jid2);

        // 3. Execução direta do Job com pedido real:
        //    3a) Evento 'novo' (Pix pendente) inclui lista completa de produtos, valores, previsão e enfileira 2ª msg Pix Copia e Cola
        Queue::fake();
        $pedidoPixNovo = Pedido::where('ped_forma_pagamento', 'pix')
            ->where('ped_status_pagamento', 'pendente')
            ->with(['loja', 'bairro', 'itens'])
            ->firstOrFail();

        $jobNovo = new NotificarStatusPedidoWhatsAppJob($pedidoPixNovo, NotificarStatusPedidoWhatsAppJob::EVENTO_NOVO);
        $jobNovo->handle($service);

        $primeiroItem = $pedidoPixNovo->itens->firstOrFail();
        Http::assertSent(function ($request) use ($primeiroItem) {
            return str_contains($request->url(), '/message/sendText/pedidos_dev')
                && $request->hasHeader('apikey', 'segredo-evo')
                && ! $request->hasHeader('Authorization')
                && str_contains((string) $request['text'], 'Itens do pedido:')
                && str_contains((string) $request['text'], $primeiroItem->pei_produto_nome)
                && str_contains((string) $request['text'], 'Subtotal:')
                && str_contains((string) $request['text'], 'Pix Copia e Cola');
        });

        Queue::assertPushed(NotificarStatusPedidoWhatsAppJob::class, function (NotificarStatusPedidoWhatsAppJob $j) use ($pedidoPixNovo) {
            return $j->pedido->id === $pedidoPixNovo->id
                && $j->evento === NotificarStatusPedidoWhatsAppJob::EVENTO_PIX_COPIA_COLA
                && $j->delay !== null;
        });

        //    3b) Evento 'pix_copia_cola' envia exclusivamente o payload BR Code puro
        $jobPix = new NotificarStatusPedidoWhatsAppJob($pedidoPixNovo, NotificarStatusPedidoWhatsAppJob::EVENTO_PIX_COPIA_COLA);
        $jobPix->handle($service);

        Http::assertSent(function ($request) use ($pedidoPixNovo) {
            return str_contains($request->url(), '/message/sendText/pedidos_dev')
                && $request['text'] === trim((string) $pedidoPixNovo->ped_pix_payload);
        });

        //    3c) Evento 'entrega' mantém mensagem curta (sem repetir lista) e inclui motoboy
        $pedidoDelivery = Pedido::where('ped_tipo_entrega', 'delivery')->with(['loja', 'motoboy'])->firstOrFail();
        $job = new NotificarStatusPedidoWhatsAppJob($pedidoDelivery, NotificarStatusPedidoWhatsAppJob::EVENTO_ENTREGA);
        $job->handle($service);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/message/sendText/pedidos_dev')
                && $request->hasHeader('apikey', 'segredo-evo')
                && ! $request->hasHeader('Authorization')
                && $request['number'] === '559281614980'
                && str_contains((string) $request['text'], 'saiu para entrega')
                && ! str_contains((string) $request['text'], 'Itens do pedido:');
        });

        // 4. Suporte multi-instância via forInstance() e aceitação de hostname Docker com underscore (evolution_api)
        $serviceLoja2 = $service->forInstance('pizzaria_prod');
        $this->assertEquals('pizzaria_prod', $serviceLoja2->getInstance());
        $this->assertEquals('pedidos_dev', $service->getInstance());

        $serviceDockerUnderscore = new WhatsAppService('http://evolution_api:8080', 'segredo-evo', 'pedidos_prod');
        $this->assertTrue($serviceDockerUnderscore->isEnabled());

        $serviceUrlInvalida = new WhatsAppService('url-invalida-sem-http', 'segredo-evo', 'pedidos_prod');
        $this->assertFalse($serviceUrlInvalida->isEnabled());

        // 5. Monitoramento proativo (whatsapp:check-connection): detecta transição true -> false e dispara alerta
        Cache::forever('whatsapp_last_known_state:pedidos_dev', true);
        $this->artisan('whatsapp:check-connection')->assertExitCode(0);

        $this->assertFalse(Cache::get('whatsapp_last_known_state:pedidos_dev'));
        Http::assertSent(fn ($request) => $request->url() === 'http://alerts.local/webhook');
    }

    public function test_asaas_pix_gera_qrcode_estatico_sem_cpf_e_confirma_via_webhook(): void
    {
        config([
            'services.pix.driver' => 'asaas',
            'services.asaas.env' => 'sandbox',
            'services.asaas.api_key' => '$aact_chave_sandbox_teste',
            'services.asaas.pix_address_key' => 'evp-chave-pix-asaas-123',
            'services.asaas.webhook_token' => 'token-webhook-asaas-seguro',
            'services.asaas.expiration_seconds' => 1800,
        ]);

        Http::fake([
            'https://api-sandbox.asaas.com/v3/pix/qrCodes/static' => Http::response([
                'id' => 'ASAASQR000000999888777',
                'encodedImage' => 'iVBORw0KGgoAAAANSUhEUg==',
                'payload' => '00020101021226990014br.gov.bcb.pix0136evp-chave-pix-asaas-1235204000053039865802BR6304ABCD',
                'allowsMultiplePayments' => false,
                'expirationDate' => now()->addMinutes(30)->format('Y-m-d H:i:s'),
            ], 200),
        ]);

        $heineken = Produto::where('pro_slug', 'heineken-long-neck-330ml')->firstOrFail();
        $centro = Bairro::where('bai_nome', 'Centro')->firstOrFail();

        // 1. Finaliza pedido sem CPF -> gera QR Code Pix real no Asaas
        $resp = $this->postJson('/api/pedidos', [
            'cliente_nome' => 'Marcos Asaas',
            'cliente_whatsapp' => '92981614980',
            'tipo_entrega' => 'delivery',
            'bairro_id' => $centro->id,
            'endereco_rua' => 'Av. Djalma Batista',
            'endereco_numero' => '400',
            'forma_pagamento' => 'pix',
            'confirmou_maioridade' => true,
            'itens' => [
                ['produto_id' => $heineken->id, 'quantidade' => 3],
            ],
        ])->assertCreated();

        $pedido = Pedido::where('ped_codigo', $resp->json('codigo'))->firstOrFail();
        $this->assertEquals('ASAASQR000000999888777', $pedido->ped_pix_txid);
        $this->assertStringStartsWith('000201010212', (string) $pedido->ped_pix_payload);
        $this->assertEquals('pendente', $pedido->ped_status_pagamento);

        Http::assertSent(function ($request) use ($pedido) {
            return $request->url() === 'https://api-sandbox.asaas.com/v3/pix/qrCodes/static'
                && $request->hasHeader('access_token', '$aact_chave_sandbox_teste')
                && $request->hasHeader('User-Agent')
                && $request['addressKey'] === 'evp-chave-pix-asaas-123'
                && $request['allowsMultiplePayments'] === false
                && $request['externalReference'] === $pedido->ped_codigo;
        });

        // 2. Webhook rejeita token inválido (401)
        $this->postJson('/api/webhooks/asaas', [
            'event' => 'PAYMENT_RECEIVED',
            'payment' => ['pixQrCodeId' => 'ASAASQR000000999888777'],
        ], ['asaas-access-token' => 'token-errado'])->assertStatus(401);

        // 3. Eventos não-confirmação (PAYMENT_CREATED) retornam 200 OK ignorados
        $this->postJson('/api/webhooks/asaas', [
            'event' => 'PAYMENT_CREATED',
            'payment' => ['pixQrCodeId' => 'ASAASQR000000999888777'],
        ], ['asaas-access-token' => 'token-webhook-asaas-seguro'])
            ->assertOk()
            ->assertJson(['ok' => true, 'ignorado' => true]);
        $this->assertEquals('pendente', $pedido->fresh()->ped_status_pagamento);

        // 4. Evento PAYMENT_RECEIVED válido confirma pagamento automaticamente
        $this->postJson('/api/webhooks/asaas', [
            'event' => 'PAYMENT_RECEIVED',
            'payment' => [
                'id' => 'pay_123456',
                'pixQrCodeId' => 'ASAASQR000000999888777',
                'externalReference' => $pedido->ped_codigo,
            ],
        ], ['asaas-access-token' => 'token-webhook-asaas-seguro'])
            ->assertOk()
            ->assertJsonPath('pedido.status_pagamento', 'pago');

        $this->assertEquals('pago', $pedido->fresh()->ped_status_pagamento);
        $this->assertNotNull($pedido->fresh()->ped_pago_em);

        // 5. Em produção Asaas, tela de acompanhamento oculta botão demo de simulação Pix
        config(['services.asaas.env' => 'production']);
        $this->get("/pedido/{$pedido->ped_token_rastreio}")
            ->assertOk()
            ->assertDontSee('btnSimularWebhookPix');
    }

    public function test_reconciliacao_automatica_e_botao_verificar_pix_no_kds(): void
    {
        config([
            'services.pix.driver' => 'asaas',
            'services.asaas.env' => 'production',
            'services.asaas.api_key' => '$aact_prod_teste_reconciliacao',
            'services.asaas.pix_address_key' => 'evp-prod-123',
        ]);

        $admin = User::where('email', 'admin@emporioexpress.com.br')->firstOrFail();
        $pedidoKds = Pedido::where('ped_forma_pagamento', 'pix')
            ->where('ped_status_pagamento', 'pendente')
            ->firstOrFail();

        // Cria um 2º pedido Pix pendente para testar o comando agendado pix:reconciliar-asaas
        $pedidoCron = Pedido::create([
            'ped_loja_id' => $pedidoKds->ped_loja_id,
            'ped_codigo' => 'PED-RECON01',
            'ped_token_rastreio' => 'token-recon-01',
            'ped_cliente_nome' => 'Cliente Reconciliacao',
            'ped_cliente_whatsapp' => '92981614980',
            'ped_tipo_entrega' => 'retirada',
            'ped_forma_pagamento' => 'pix',
            'ped_status_pagamento' => 'pendente',
            'ped_status' => Pedido::STATUS_NOVO,
            'ped_subtotal' => 25.00,
            'ped_desconto' => 0,
            'ped_taxa_entrega' => 0,
            'ped_total' => 25.00,
            'ped_pix_txid' => 'ASAASQR_RECON_01',
            'ped_pix_payload' => '000201010212RECON',
        ]);

        // 1. KDS em produção Asaas habilita "Verificar Pix" e oculta "Simular Webhook Pix"
        $this->actingAs($admin)
            ->get('/admin/kds')
            ->assertOk()
            ->assertSee('"usa_asaas_pix":true', false)
            ->assertSee('"exibir_simular_pix":false', false);

        // 2. Botão "Verificar Pix no Asaas" -> 1ª consulta ainda pendente; 2ª consulta pago (RECEIVED)
        Http::fake([
            'https://api.asaas.com/v3/payments*' => Http::sequence()
                ->push(['data' => []], 200)
                ->push([
                    'data' => [
                        [
                            'id' => 'pay_kds_001',
                            'status' => 'RECEIVED',
                            'billingType' => 'PIX',
                            'pixQrCodeId' => $pedidoKds->ped_pix_txid,
                            'externalReference' => $pedidoKds->ped_codigo,
                        ],
                    ],
                ], 200)
                ->push([
                    'data' => [
                        [
                            'id' => 'pay_cron_002',
                            'status' => 'CONFIRMED',
                            'billingType' => 'PIX',
                            'pixQrCodeId' => $pedidoCron->ped_pix_txid,
                            'externalReference' => $pedidoCron->ped_codigo,
                        ],
                    ],
                ], 200),
        ]);

        // 2a. Ainda não pago no Asaas
        $this->actingAs($admin)
            ->postJson("/admin/api/pedidos/{$pedidoKds->id}/verificar-pix")
            ->assertOk()
            ->assertJson(['ok' => true, 'pago' => false, 'status_pagamento' => 'pendente']);
        $this->assertEquals('pendente', $pedidoKds->fresh()->ped_status_pagamento);

        // 2b. Pago no Asaas -> confirma imediatamente
        $this->actingAs($admin)
            ->postJson("/admin/api/pedidos/{$pedidoKds->id}/verificar-pix")
            ->assertOk()
            ->assertJson(['ok' => true, 'pago' => true, 'status_pagamento' => 'pago']);
        $this->assertEquals('pago', $pedidoKds->fresh()->ped_status_pagamento);
        $this->assertNotNull($pedidoKds->fresh()->ped_pago_em);

        // 3. Comando agendado pix:reconciliar-asaas confirma o pedido pendente restante
        $this->artisan('pix:reconciliar-asaas')
            ->assertExitCode(0);

        $this->assertEquals('pago', $pedidoCron->fresh()->ped_status_pagamento);
        $this->assertNotNull($pedidoCron->fresh()->ped_pago_em);
    }
}

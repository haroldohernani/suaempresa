<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('ped_codigo', 20)->unique();
            $table->uuid('ped_token_rastreio')->unique();
            $table->string('ped_cliente_nome', 120);
            $table->string('ped_cliente_whatsapp', 30);
            $table->string('ped_tipo_entrega', 20)->default('delivery'); // delivery | retirada
            $table->foreignId('ped_bairro_id')->nullable()->constrained('bairros')->nullOnDelete();
            $table->string('ped_bairro_nome_snapshot', 100)->nullable();
            $table->string('ped_endereco_rua', 160)->nullable();
            $table->string('ped_endereco_numero', 30)->nullable();
            $table->string('ped_endereco_complemento', 120)->nullable();
            $table->string('ped_endereco_referencia', 160)->nullable();
            $table->string('ped_forma_pagamento', 30); // pix | dinheiro | cartao_entrega
            $table->decimal('ped_troco_para', 10, 2)->nullable();
            $table->string('ped_status_pagamento', 30)->default('pendente'); // pendente | pago | na_entrega | estornado
            $table->string('ped_status', 30)->default('novo'); // novo | preparo | entrega | concluido | cancelado
            $table->foreignId('ped_cupom_id')->nullable()->constrained('cupons')->nullOnDelete();
            $table->string('ped_cupom_codigo', 40)->nullable();
            $table->decimal('ped_subtotal', 10, 2);
            $table->decimal('ped_desconto', 10, 2)->default(0);
            $table->decimal('ped_taxa_entrega', 10, 2)->default(0);
            $table->decimal('ped_total', 10, 2);
            $table->text('ped_pix_payload')->nullable();
            $table->string('ped_pix_txid', 60)->nullable()->index();
            $table->timestamp('ped_pago_em')->nullable();
            $table->text('ped_observacao')->nullable();
            $table->boolean('ped_confirmou_maioridade')->default(false);
            $table->boolean('ped_estoque_baixado')->default(false);
            $table->string('ped_motivo_cancelamento', 255)->nullable();
            $table->timestamps();

            $table->index(['ped_status', 'created_at']);
        });

        Schema::create('pedido_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pei_pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('pei_produto_id')->nullable()->constrained('produtos')->nullOnDelete();
            $table->foreignId('pei_variacao_id')->nullable()->constrained('produto_variacoes')->nullOnDelete();
            $table->string('pei_produto_nome', 140);
            $table->string('pei_variacao_nome', 100)->nullable();
            $table->string('pei_temperatura', 40)->nullable();
            $table->json('pei_adicionais_json')->nullable();
            $table->unsignedSmallInteger('pei_fator_estoque')->default(1);
            $table->unsignedInteger('pei_quantidade');
            $table->decimal('pei_preco_unitario', 10, 2);
            $table->decimal('pei_subtotal', 10, 2);
            $table->string('pei_observacao', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_itens');
        Schema::dropIfExists('pedidos');
    }
};

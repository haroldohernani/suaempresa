<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pro_categoria_id')->constrained('categorias')->cascadeOnDelete();
            $table->string('pro_nome', 140);
            $table->string('pro_slug', 160)->unique();
            $table->text('pro_descricao')->nullable();
            $table->decimal('pro_preco', 10, 2);
            $table->string('pro_imagem_url', 255)->nullable();
            $table->boolean('pro_ativo')->default(true);
            $table->boolean('pro_destaque_upsell')->default(false);
            $table->boolean('pro_controlar_estoque')->default(false);
            $table->integer('pro_est_quantidade')->default(0);
            $table->boolean('pro_exige_maioridade')->default(false);
            $table->boolean('pro_permite_temperatura')->default(false);
            $table->boolean('pro_permite_adicionais')->default(false);
            $table->unsignedSmallInteger('pro_ordem')->default(0);
            $table->timestamps();

            $table->index(['pro_categoria_id', 'pro_ativo']);
        });

        Schema::create('produto_variacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prv_produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('prv_nome', 100);
            $table->decimal('prv_preco', 10, 2);
            $table->unsignedSmallInteger('prv_fator_estoque')->default(1);
            $table->boolean('prv_ativo')->default(true);
            $table->unsignedSmallInteger('prv_ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('produto_adicionais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pra_produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('pra_nome', 100);
            $table->decimal('pra_preco', 10, 2);
            $table->boolean('pra_ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_adicionais');
        Schema::dropIfExists('produto_variacoes');
        Schema::dropIfExists('produtos');
    }
};

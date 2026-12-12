<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracoes_loja', function (Blueprint $table) {
            if (! Schema::hasColumn('configuracoes_loja', 'col_exibir_upsell')) {
                $table->boolean('col_exibir_upsell')->default(true)->after('col_aceita_retirada');
            }
        });

        Schema::create('produto_upsells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pru_produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->foreignId('pru_sugestao_produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->unsignedSmallInteger('pru_ordem')->default(0);
            $table->boolean('pru_ativo')->default(true);
            $table->timestamps();

            $table->unique(['pru_produto_id', 'pru_sugestao_produto_id'], 'produto_upsells_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_upsells');

        Schema::table('configuracoes_loja', function (Blueprint $table) {
            if (Schema::hasColumn('configuracoes_loja', 'col_exibir_upsell')) {
                $table->dropColumn('col_exibir_upsell');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracoes_loja', function (Blueprint $table) {
            $table->id();
            $table->string('col_nome_loja', 120);
            $table->string('col_subtitulo', 180)->nullable();
            $table->string('col_telefone_whatsapp', 30);
            $table->string('col_endereco_loja', 255)->nullable();
            $table->string('col_horario_funcionamento', 120)->default('Todos os dias • 11:00 às 23:30');
            $table->boolean('col_aberta')->default(true);
            $table->unsignedSmallInteger('col_tempo_preparo_min')->default(25);
            $table->unsignedSmallInteger('col_tempo_preparo_max')->default(45);
            $table->decimal('col_pedido_minimo', 10, 2)->default(20.00);
            $table->string('col_pix_chave', 140);
            $table->string('col_pix_titular', 60);
            $table->string('col_pix_cidade', 40)->default('SAO PAULO');
            $table->boolean('col_aceita_retirada')->default(true);
            $table->string('col_cor_primaria', 20)->default('#d9480f');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes_loja');
    }
};

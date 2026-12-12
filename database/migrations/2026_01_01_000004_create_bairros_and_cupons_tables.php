<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bairros', function (Blueprint $table) {
            $table->id();
            $table->string('bai_nome', 100)->unique();
            $table->decimal('bai_taxa_entrega', 10, 2)->default(0);
            $table->unsignedSmallInteger('bai_tempo_estimado_min')->default(30);
            $table->boolean('bai_ativo')->default(true);
            $table->string('bai_zona', 40)->nullable()->index();
            $table->decimal('bai_area', 10, 2)->nullable();
            $table->unsignedInteger('bai_populacao')->nullable();
            $table->decimal('bai_densidade', 10, 2)->nullable();
            $table->unsignedInteger('bai_domicilios')->nullable();
            $table->timestamps();
        });

        Schema::create('cupons', function (Blueprint $table) {
            $table->id();
            $table->string('cup_codigo', 40)->unique();
            $table->string('cup_tipo', 20)->default('percentual'); // percentual | fixo
            $table->decimal('cup_valor', 10, 2);
            $table->decimal('cup_pedido_minimo', 10, 2)->default(0);
            $table->unsignedInteger('cup_uso_maximo')->nullable();
            $table->unsignedInteger('cup_usos_atual')->default(0);
            $table->timestamp('cup_valido_ate')->nullable();
            $table->boolean('cup_ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cupons');
        Schema::dropIfExists('bairros');
    }
};

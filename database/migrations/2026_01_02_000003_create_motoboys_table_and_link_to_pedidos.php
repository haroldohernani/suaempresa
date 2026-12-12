<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motoboys', function (Blueprint $table) {
            $table->id();
            $table->string('mot_nome', 120);
            $table->string('mot_telefone', 30);
            $table->string('mot_documento', 30)->nullable();
            $table->string('mot_veiculo_tipo', 30)->default('moto');
            $table->string('mot_veiculo_modelo', 80)->nullable();
            $table->string('mot_veiculo_placa', 15)->nullable();
            $table->string('mot_foto', 255)->nullable();
            $table->string('mot_chave_pix', 140)->nullable();
            $table->boolean('mot_ativo')->default(true);
            $table->timestamps();

            $table->index(['mot_ativo', 'mot_nome']);
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('ped_motoboy_id')
                ->nullable()
                ->after('ped_bairro_nome_snapshot')
                ->constrained('motoboys')
                ->nullOnDelete();
            $table->string('ped_motoboy_nome_snapshot', 120)
                ->nullable()
                ->after('ped_motoboy_id');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ped_motoboy_id');
            $table->dropColumn('ped_motoboy_nome_snapshot');
        });

        Schema::dropIfExists('motoboys');
    }
};

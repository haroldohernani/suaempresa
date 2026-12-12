<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracoes_loja', function (Blueprint $table) {
            $table->boolean('col_exibir_pedido_minimo')
                ->default(true)
                ->after('col_pedido_minimo');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('use_foto', 255)
                ->nullable()
                ->after('password');
            $table->enum('use_status', ['Ativo', 'Inativo'])
                ->default('Ativo')
                ->after('use_foto');
            $table->enum('use_tipo', ['Administrador', 'Atendente'])
                ->default('Administrador')
                ->after('use_status');

            $table->index(['use_status', 'use_tipo']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['use_status', 'use_tipo']);
            $table->dropColumn(['use_foto', 'use_status', 'use_tipo']);
        });

        Schema::table('configuracoes_loja', function (Blueprint $table) {
            $table->dropColumn('col_exibir_pedido_minimo');
        });
    }
};

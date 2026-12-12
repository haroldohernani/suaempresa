<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracoes_loja', function (Blueprint $table) {
            if (! Schema::hasColumn('configuracoes_loja', 'col_logo')) {
                $table->string('col_logo', 255)->nullable()->after('col_nome_loja');
            }
        });
    }

    public function down(): void
    {
        Schema::table('configuracoes_loja', function (Blueprint $table) {
            if (Schema::hasColumn('configuracoes_loja', 'col_logo')) {
                $table->dropColumn('col_logo');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Campos Multi-Loja em configuracoes_loja
        Schema::table('configuracoes_loja', function (Blueprint $table) {
            $table->string('col_slug', 100)->nullable()->after('col_nome_loja');
            $table->boolean('col_ativa')->default(true)->after('col_aberta');
            $table->boolean('col_padrao')->default(false)->after('col_ativa');
        });

        // Backfill de slug e loja principal para registros já existentes (ex.: MariaDB pedidosonline)
        $lojasExistentes = DB::table('configuracoes_loja')->orderBy('id')->get();
        $lojaPadraoId = null;
        $slugsUsados = [];
        foreach ($lojasExistentes as $idx => $loja) {
            if ($idx === 0) {
                $lojaPadraoId = (int) $loja->id;
            }
            $baseSlug = Str::slug((string) $loja->col_nome_loja) ?: 'loja';
            $slug = $baseSlug;
            $n = 2;
            while (in_array($slug, $slugsUsados, true)) {
                $slug = "{$baseSlug}-{$n}";
                $n++;
            }
            $slugsUsados[] = $slug;

            DB::table('configuracoes_loja')
                ->where('id', $loja->id)
                ->update([
                    'col_slug' => $slug,
                    'col_ativa' => true,
                    'col_padrao' => $idx === 0,
                ]);
        }

        Schema::table('configuracoes_loja', function (Blueprint $table) {
            $table->unique('col_slug');
            $table->index(['col_ativa', 'col_padrao']);
        });

        // 2. Categorias: adicionar cat_loja_id e trocar unique(cat_slug) por unique(cat_loja_id, cat_slug)
        Schema::table('categorias', function (Blueprint $table) {
            $table->foreignId('cat_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
        });
        if ($lojaPadraoId !== null) {
            DB::table('categorias')->whereNull('cat_loja_id')->update(['cat_loja_id' => $lojaPadraoId]);
        }
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropUnique('categorias_cat_slug_unique');
            $table->unique(['cat_loja_id', 'cat_slug'], 'categorias_loja_slug_unique');
        });

        // 3. Produtos: adicionar pro_loja_id e trocar unique(pro_slug) por unique(pro_loja_id, pro_slug)
        Schema::table('produtos', function (Blueprint $table) {
            $table->foreignId('pro_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
        });
        if ($lojaPadraoId !== null) {
            DB::table('produtos')->whereNull('pro_loja_id')->update(['pro_loja_id' => $lojaPadraoId]);
        }
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropUnique('produtos_pro_slug_unique');
            $table->unique(['pro_loja_id', 'pro_slug'], 'produtos_loja_slug_unique');
            $table->index(['pro_loja_id', 'pro_ativo']);
        });

        // 4. Bairros: adicionar bai_loja_id e trocar unique(bai_nome) por unique(bai_loja_id, bai_nome)
        Schema::table('bairros', function (Blueprint $table) {
            $table->foreignId('bai_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
        });
        if ($lojaPadraoId !== null) {
            DB::table('bairros')->whereNull('bai_loja_id')->update(['bai_loja_id' => $lojaPadraoId]);
        }
        Schema::table('bairros', function (Blueprint $table) {
            $table->dropUnique('bairros_bai_nome_unique');
            $table->unique(['bai_loja_id', 'bai_nome'], 'bairros_loja_nome_unique');
        });

        // 5. Cupons: adicionar cup_loja_id e trocar unique(cup_codigo) por unique(cup_loja_id, cup_codigo)
        Schema::table('cupons', function (Blueprint $table) {
            $table->foreignId('cup_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
        });
        if ($lojaPadraoId !== null) {
            DB::table('cupons')->whereNull('cup_loja_id')->update(['cup_loja_id' => $lojaPadraoId]);
        }
        Schema::table('cupons', function (Blueprint $table) {
            $table->dropUnique('cupons_cup_codigo_unique');
            $table->unique(['cup_loja_id', 'cup_codigo'], 'cupons_loja_codigo_unique');
        });

        // 6. Motoboys: adicionar mot_loja_id
        Schema::table('motoboys', function (Blueprint $table) {
            $table->foreignId('mot_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
            $table->index(['mot_loja_id', 'mot_ativo']);
        });
        if ($lojaPadraoId !== null) {
            DB::table('motoboys')->whereNull('mot_loja_id')->update(['mot_loja_id' => $lojaPadraoId]);
        }

        // 7. Pedidos: adicionar ped_loja_id
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('ped_loja_id')
                ->nullable()
                ->after('id')
                ->constrained('configuracoes_loja')
                ->cascadeOnDelete();
            $table->index(['ped_loja_id', 'ped_status', 'created_at'], 'pedidos_loja_status_created_idx');
        });
        if ($lojaPadraoId !== null) {
            DB::table('pedidos')->whereNull('ped_loja_id')->update(['ped_loja_id' => $lojaPadraoId]);
        }

        // 8. Usuários: use_loja_id (NULL para Administrador global; ID da loja para Atendente)
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('use_loja_id')
                ->nullable()
                ->after('use_tipo')
                ->constrained('configuracoes_loja')
                ->nullOnDelete();
        });
        if ($lojaPadraoId !== null) {
            DB::table('users')
                ->where('use_tipo', 'Atendente')
                ->whereNull('use_loja_id')
                ->update(['use_loja_id' => $lojaPadraoId]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('use_loja_id');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex('pedidos_loja_status_created_idx');
            $table->dropConstrainedForeignId('ped_loja_id');
        });

        Schema::table('motoboys', function (Blueprint $table) {
            $table->dropIndex(['mot_loja_id', 'mot_ativo']);
            $table->dropConstrainedForeignId('mot_loja_id');
        });

        Schema::table('cupons', function (Blueprint $table) {
            $table->dropUnique('cupons_loja_codigo_unique');
            $table->dropConstrainedForeignId('cup_loja_id');
            $table->unique('cup_codigo');
        });

        Schema::table('bairros', function (Blueprint $table) {
            $table->dropUnique('bairros_loja_nome_unique');
            $table->dropConstrainedForeignId('bai_loja_id');
            $table->unique('bai_nome');
        });

        Schema::table('produtos', function (Blueprint $table) {
            $table->dropIndex(['pro_loja_id', 'pro_ativo']);
            $table->dropUnique('produtos_loja_slug_unique');
            $table->dropConstrainedForeignId('pro_loja_id');
            $table->unique('pro_slug');
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropUnique('categorias_loja_slug_unique');
            $table->dropConstrainedForeignId('cat_loja_id');
            $table->unique('cat_slug');
        });

        Schema::table('configuracoes_loja', function (Blueprint $table) {
            $table->dropIndex(['col_ativa', 'col_padrao']);
            $table->dropUnique(['col_slug']);
            $table->dropColumn(['col_slug', 'col_ativa', 'col_padrao']);
        });
    }
};

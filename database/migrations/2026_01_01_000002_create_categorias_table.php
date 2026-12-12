<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('cat_nome', 80);
            $table->string('cat_slug', 100)->unique();
            $table->string('cat_icone', 60)->default('bi-bag-heart');
            $table->unsignedSmallInteger('cat_ordem')->default(0);
            $table->boolean('cat_ativa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};

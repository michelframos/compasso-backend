<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_perfis')) {
            Schema::create('platform_perfis', function (Blueprint $table): void {
                $table->id();
                $table->string('nome')->unique();
                $table->string('descricao')->nullable();
                $table->json('permissoes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('usuarios', 'id_platform_perfil')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_platform_perfil')->nullable()->after('is_super_admin');
                $table->foreign('id_platform_perfil')->references('id')->on('platform_perfis')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('usuarios', 'platform_ativo')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->boolean('platform_ativo')->default(true)->after('id_platform_perfil');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuarios', 'platform_ativo')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->dropColumn('platform_ativo');
            });
        }

        if (Schema::hasColumn('usuarios', 'id_platform_perfil')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->dropForeign(['id_platform_perfil']);
                $table->dropColumn('id_platform_perfil');
            });
        }

        Schema::dropIfExists('platform_perfis');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracoes_whatsapp', function (Blueprint $table): void {
            $table->string('provedor', 30)->default('evolution')->after('id_instituicao');
        });
    }

    public function down(): void
    {
        Schema::table('configuracoes_whatsapp', function (Blueprint $table): void {
            $table->dropColumn('provedor');
        });
    }
};

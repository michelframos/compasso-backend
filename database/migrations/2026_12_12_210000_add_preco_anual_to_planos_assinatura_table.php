<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planos_assinatura', function (Blueprint $table): void {
            $table->decimal('preco_anual', 10, 2)->nullable()->after('preco_mensal');
        });
    }

    public function down(): void
    {
        Schema::table('planos_assinatura', function (Blueprint $table): void {
            $table->dropColumn('preco_anual');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingressos', function (Blueprint $table): void {
            $table->string('comprador_telefone', 20)->nullable()->after('comprador_documento');
        });
    }

    public function down(): void
    {
        Schema::table('ingressos', function (Blueprint $table): void {
            $table->dropColumn('comprador_telefone');
        });
    }
};
